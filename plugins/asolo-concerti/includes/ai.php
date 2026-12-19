<?php
/**
 * Assistente AI (Google Gemini): legge il PDF del programma di sala e propone
 * testo, sottotitolo, riassunto, brani e interpreti. Nulla viene pubblicato senza revisione,
 * tranne nella generazione a lotti con "solo campi vuoti".
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Chiave in uso: costante in wp-config.php (AC_GEMINI_KEY) oppure quella delle impostazioni. */
function ac_ai_key() {
	if ( defined( 'AC_GEMINI_KEY' ) && AC_GEMINI_KEY ) return AC_GEMINI_KEY;
	return trim( (string) ac_opt( 'ai_key' ) );
}

function ac_ai_enabled() {
	return '' !== ac_ai_key();
}

/** Chiave mascherata per mostrarla: AIza…k3Fq */
function ac_ai_key_masked() {
	$k = ac_ai_key();
	return $k ? substr( $k, 0, 4 ) . str_repeat( '•', 8 ) . substr( $k, -4 ) : '';
}

/** Contenuto binario di un file PDF: prima dal disco del server, poi via web. */
function ac_ai_fetch_pdf( $url, &$why = '' ) {
	$path_url = rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	$up       = wp_get_upload_dir();
	$up_path  = (string) wp_parse_url( $up['baseurl'], PHP_URL_PATH ); // es. /wp-content/uploads
	$tries    = array();
	// 1) cartella uploads (qualunque sia il dominio o http/https del link)
	if ( $up_path && 0 === strpos( $path_url, $up_path ) ) $tries[] = $up['basedir'] . substr( $path_url, strlen( $up_path ) );
	// 2) percorso a partire dalla radice del sito
	$tries[] = ABSPATH . ltrim( $path_url, '/' );
	foreach ( $tries as $file ) {
		$file = wp_normalize_path( $file );
		if ( false === strpos( $file, '..' ) && is_readable( $file ) ) return file_get_contents( $file ); // phpcs:ignore
	}
	// 3) via web (e, per lo staging, anche dal sito principale)
	$urls = array( $url );
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );
	if ( preg_match( '/^staging\d*\.(.+)$/', $host, $m ) ) $urls[] = str_replace( '//' . $host, '//' . $m[1], $url );
	foreach ( $urls as $u ) {
		$r = wp_remote_get( $u, array( 'timeout' => 30 ) );
		if ( ! is_wp_error( $r ) && 200 === wp_remote_retrieve_response_code( $r ) ) return wp_remote_retrieve_body( $r );
	}
	$why = 'il file non è sul server (cercato in ' . wp_normalize_path( $tries[0] ) . ') e non si scarica dal web';
	return '';
}

/** Chiamata a Gemini. $parts = elenco di parti (testo o file). Ritorna testo o WP_Error. */
function ac_ai_request( $parts, $json = true ) {
	$key = ac_ai_key();
	if ( ! $key ) return new WP_Error( 'nokey', 'Manca la chiave API di Gemini (Concerti → Impostazioni).' );
	$model = preg_replace( '/[^a-z0-9.\-]/i', '', (string) ac_opt( 'ai_model' ) );
	if ( ! $model ) $model = 'gemini-flash-latest';
	$body = array(
		'contents'         => array( array( 'role' => 'user', 'parts' => $parts ) ),
		'generationConfig' => array( 'temperature' => 0.5 ),
	);
	if ( $json ) $body['generationConfig']['responseMimeType'] = 'application/json';

	// Modello principale e, se sovraccarico, quello di riserva; fino a 3 tentativi
	$models = array_values( array_unique( array_filter( array( $model, preg_replace( '/[^a-z0-9.\-]/i', '', (string) ac_opt( 'ai_model_fallback' ) ) ) ) ) );
	$code   = 0;
	$data   = array();
	$try    = 0;
	foreach ( array( 0, 1, 2 ) as $attempt ) {
		$use = $models[ min( $attempt, count( $models ) - 1 ) ];
		$r   = wp_remote_post( 'https://generativelanguage.googleapis.com/v1beta/models/' . $use . ':generateContent', array(
			'timeout' => 120,
			'headers' => array( 'Content-Type' => 'application/json', 'x-goog-api-key' => $key ),
			'body'    => wp_json_encode( $body ),
		) );
		if ( is_wp_error( $r ) ) return new WP_Error( 'net', 'Connessione a Gemini non riuscita: ' . $r->get_error_message() );
		$code  = (int) wp_remote_retrieve_response_code( $r );
		$data  = json_decode( wp_remote_retrieve_body( $r ), true );
		$model = $use;
		if ( ! in_array( $code, array( 500, 503 ), true ) ) break;
		sleep( 3 + 3 * $attempt );
	}
	if ( 200 !== $code ) {
		if ( in_array( $code, array( 500, 503 ), true ) ) return new WP_Error( 'busy', 'Gemini è momentaneamente sovraccarico (modello ' . $model . '). Riprova tra qualche minuto, oppure imposta un modello di riserva in Concerti → Impostazioni.' );
		$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : 'errore ' . $code;
		if ( 429 === $code ) return new WP_Error( 'quota', 'Limite di richieste di Gemini raggiunto: riprova tra un minuto (o domani, se è il limite giornaliero). ' . $msg );
		if ( in_array( $code, array( 400, 401, 403 ), true ) && false !== stripos( $msg, 'key' ) ) return new WP_Error( 'key', 'Chiave API non valida o non autorizzata. ' . $msg );
		if ( 404 === $code ) return new WP_Error( 'model', 'Modello "' . $model . '" non trovato: controlla il nome del modello nelle impostazioni. ' . $msg );
		return new WP_Error( 'api', 'Gemini: ' . $msg );
	}
	$text = '';
	if ( ! empty( $data['candidates'][0]['content']['parts'] ) ) {
		foreach ( $data['candidates'][0]['content']['parts'] as $p ) if ( isset( $p['text'] ) ) $text .= $p['text'];
	}
	if ( '' === $text ) return new WP_Error( 'empty', 'Gemini non ha restituito testo (contenuto bloccato o PDF illeggibile).' );
	return $text;
}

/** Prompt per il programma di sala. */
function ac_ai_prompt( $ev ) {
	$words = max( 60, (int) ac_opt( 'ai_words' ) );
	$ctx   = array(
		'titolo attuale'  => $ev['titolo'],
		'data'            => $ev['start'] ? ac_human_date( $ev['start'] ) . ( $ev['ora'] ? ', ore ' . $ev['ora'] : '' ) : '',
		'luogo'           => trim( $ev['luogo'] . ( $ev['indirizzo'] ? ' (' . $ev['indirizzo'] . ')' : '' ) ),
		'rassegna'        => $ev['rassegna'] ? $ev['rnome'] : '',
		'organizzatore'   => ac_opt( 'organizer' ),
	);
	$c = '';
	foreach ( $ctx as $k => $v ) if ( $v ) $c .= "- $k: $v\n";

	return "Sei il redattore del sito web di un'associazione che organizza concerti di musica classica e da camera.\n"
		. "Nel PDF allegato c'è il programma di sala (o la locandina) di questo concerto:\n$c\n"
		. "Leggi il PDF e rispondi SOLO con un oggetto JSON con questa struttura esatta:\n"
		. '{"titolo":"","data":"","ora":"","ora_fine":"","luogo":"","sottotitolo":"","riassunto":"","testo":"","programma":[{"autore":"","titolo":"","note":""}],"interpreti":[{"nome":"","ruolo":""}],"seo_titolo":"","seo_descrizione":"","frase_chiave":""}' . "\n\n"
		. "Regole:\n"
		. "- titolo: titolo del concerto per il sito, breve (al massimo 90 caratteri): il titolo indicato nel PDF oppure gli interpreti principali con lo strumento (es. \"Elena Fabris – organo\").\n"
		. "- data: giorno del concerto nel formato AAAA-MM-GG. Se nel PDF manca l'anno, usa l'anno più probabile a partire da oggi (" . wp_date( 'Y-m-d' ) . ").\n"
		. "- ora e ora_fine: orario di inizio (e di fine, se indicato) nel formato HH:MM a 24 ore.\n"
		. "- luogo: dove si svolge il concerto. Se corrisponde a uno di questi luoghi già registrati, scrivi il nome ESATTAMENTE come in elenco; altrimenti scrivi il nome come nel PDF, seguito da \" - \" e la città (es. \"Chiesa di San Martino - Loreo\"). Luoghi registrati: " . ac_ai_luoghi_list() . "\n"
		. "- testo: presentazione del concerto in italiano, circa $words parole, da 2 a 4 paragrafi separati da una riga vuota. Testo semplice, senza titoli, elenchi o markdown. Parla del programma, degli interpreti e del contesto usando SOLO informazioni presenti nel PDF; riscrivi con parole tue, non copiare frasi intere. Non ripetere data, ora e luogo (sono già mostrati nella pagina).\n"
		. "- sottotitolo: al massimo 80 caratteri, per esempio l'organico o i compositori principali (\"Violoncello solo\", \"Musiche di Mozart e Brahms\").\n"
		. "- riassunto: una o due frasi, al massimo 220 caratteri, per le anteprime.\n"
		. "- programma: i brani nell'ordine del concerto. autore = nome e cognome del compositore come nel PDF; titolo = titolo completo con tonalità e numero di catalogo; note = movimenti o informazioni utili (anche vuoto). Dove c'è l'intervallo aggiungi {\"autore\":\"Intervallo\",\"titolo\":\"\",\"note\":\"\"}.\n"
		. "- interpreti: musicisti ed ensemble con strumento o ruolo (\"violoncello\", \"soprano\", \"direttore\", \"quartetto d'archi\").\n"
		. "- seo_titolo: titolo per Google, al massimo 60 caratteri, con il nome dell'interprete o del concerto e la località (es. \"Elena Fabris, organo – Loreo\"). Senza il nome del sito.\n"
		. "- seo_descrizione: meta descrizione per Google, tra 120 e 155 caratteri, naturale e invitante, con cosa si ascolta, chi suona, dove e quando. Niente virgolette.\n"
		. "- frase_chiave: 2-4 parole che una persona cercherebbe su Google per trovare questo concerto (es. \"concerto organo Loreo\"). Deve comparire nel testo e nella meta descrizione.\n"
		. "- Se un'informazione non c'è, usa una stringa vuota o un elenco vuoto. Non inventare nulla.\n"
		. '- Stile: ' . ac_opt( 'ai_style' );
}

/** Pulisce e normalizza la risposta. */
function ac_ai_normalize( $raw ) {
	$raw = trim( $raw );
	$raw = preg_replace( '/^```(?:json)?\s*|\s*```$/i', '', $raw );
	$d   = json_decode( $raw, true );
	if ( ! is_array( $d ) ) return new WP_Error( 'json', 'Risposta di Gemini non leggibile. Riprova.' );
	$s   = function ( $v ) { return is_string( $v ) ? trim( wp_strip_all_tags( $v ) ) : ''; };
	$date = $s( $d['data'] ?? '' );
	$time = $s( $d['ora'] ?? '' );
	$tend = $s( $d['ora_fine'] ?? '' );
	$out = array(
		'titolo'      => mb_substr( $s( $d['titolo'] ?? '' ), 0, 120 ),
		'data_conc'   => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '',
		'ora'         => preg_match( '/^\d{1,2}[:.]\d{2}$/', $time ) ? sprintf( '%02d:%s', (int) $time, substr( $time, -2 ) ) : '',
		'ora_fine'    => preg_match( '/^\d{1,2}[:.]\d{2}$/', $tend ) ? sprintf( '%02d:%s', (int) $tend, substr( $tend, -2 ) ) : '',
		'luogo'       => mb_substr( $s( $d['luogo'] ?? '' ), 0, 150 ),
		'luogo_id'    => 0,
		'sottotitolo' => $s( $d['sottotitolo'] ?? '' ),
		'riassunto'   => $s( $d['riassunto'] ?? '' ),
		'testo'       => trim( preg_replace( "/\n{3,}/", "\n\n", str_replace( "\r", '', $s( $d['testo'] ?? '' ) ) ) ),
		'programma'   => array(),
		'interpreti'  => array(),
		'seo_titolo'      => mb_substr( $s( $d['seo_titolo'] ?? '' ), 0, 70 ),
		'seo_descrizione' => mb_substr( $s( $d['seo_descrizione'] ?? '' ), 0, 170 ),
		'frase_chiave'    => mb_substr( $s( $d['frase_chiave'] ?? '' ), 0, 60 ),
	);
	foreach ( (array) ( $d['programma'] ?? array() ) as $r ) {
		if ( ! is_array( $r ) ) continue;
		$row = array( 'autore' => $s( $r['autore'] ?? '' ), 'titolo' => $s( $r['titolo'] ?? '' ), 'note' => $s( $r['note'] ?? '' ) );
		if ( $row['autore'] || $row['titolo'] ) $out['programma'][] = $row;
	}
	foreach ( (array) ( $d['interpreti'] ?? array() ) as $r ) {
		if ( ! is_array( $r ) ) continue;
		$row = array( 'nome' => $s( $r['nome'] ?? '' ), 'ruolo' => $s( $r['ruolo'] ?? '' ) );
		if ( $row['nome'] ) $out['interpreti'][] = $row;
	}
	if ( $out['luogo'] ) $out['luogo_id'] = ac_ai_match_luogo( $out['luogo'] );
	return $out;
}

/** Elenco dei luoghi registrati, per il prompt. */
function ac_ai_luoghi_list() {
	$t = get_terms( array( 'taxonomy' => AC_TAX_LUOGO, 'hide_empty' => false, 'fields' => 'names' ) );
	if ( is_wp_error( $t ) || ! $t ) return '(nessuno)';
	return implode( '; ', array_map( 'html_entity_decode', $t ) );
}

/** Forma semplificata di un nome per i confronti (minuscole, senza accenti e punteggiatura). */
function ac_ai_norm( $s ) {
	$s = strtolower( remove_accents( html_entity_decode( (string) $s, ENT_QUOTES ) ) );
	return trim( preg_replace( '/[^a-z0-9]+/', ' ', $s ) );
}

/** Trova il luogo registrato che corrisponde al nome (0 se nessuno). */
function ac_ai_match_luogo( $name ) {
	$n = ac_ai_norm( $name );
	if ( '' === $n ) return 0;
	$terms = get_terms( array( 'taxonomy' => AC_TAX_LUOGO, 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) return 0;
	$best = 0; $score = 0;
	foreach ( $terms as $t ) {
		$tn = ac_ai_norm( $t->name );
		if ( $tn === $n ) return (int) $t->term_id;
		similar_text( $tn, $n, $pct );
		if ( $pct > $score ) { $score = $pct; $best = (int) $t->term_id; }
	}
	return $score >= 88 ? $best : 0;
}

/** Genera la proposta per un concerto e la salva in _ac_ai_suggestion. */
function ac_ai_generate( $post_id ) {
	$ev = ac_build( $post_id );
	if ( ! $ev ) return new WP_Error( 'nopost', 'Concerto non trovato.' );
	$url = $ev['program_pdf'] ? $ev['program_pdf'] : $ev['poster_pdf'];
	if ( ! $url ) return new WP_Error( 'nopdf', 'Questo concerto non ha il PDF del programma (né della locandina). Aggiungilo nel riquadro "Documenti".' );
	$why = '';
	$bin = ac_ai_fetch_pdf( $url, $why );
	if ( ! $bin ) return new WP_Error( 'pdf', 'Non riesco a leggere il PDF: ' . $why . '. Controlla che il file esista, oppure caricalo nella libreria media e selezionalo nel riquadro "Documenti".' );
	if ( 0 !== strpos( $bin, '%PDF' ) ) return new WP_Error( 'pdf', 'Il file scaricato non è un PDF valido: ' . $url );
	if ( strlen( $bin ) > 40 * MB_IN_BYTES ) return new WP_Error( 'big', 'Il PDF è troppo grande (oltre 40 MB).' );

	$raw = ac_ai_request( array(
		array( 'inline_data' => array( 'mime_type' => 'application/pdf', 'data' => base64_encode( $bin ) ) ), // phpcs:ignore
		array( 'text' => ac_ai_prompt( $ev ) ),
	) );
	if ( is_wp_error( $raw ) ) return $raw;
	$out = ac_ai_normalize( $raw );
	if ( is_wp_error( $out ) ) return $out;
	$out['fonte'] = basename( wp_parse_url( $url, PHP_URL_PATH ) );
	$out['data']  = current_time( 'mysql' );
	update_post_meta( $post_id, '_ac_ai_suggestion', $out );
	return $out;
}

/** Testo semplice -> paragrafi HTML. */
function ac_ai_paragraphs( $text ) {
	$ps = array_filter( array_map( 'trim', preg_split( "/\n\s*\n/", (string) $text ) ) );
	return implode( "\n\n", array_map( function ( $p ) { return '<p>' . esc_html( $p ) . '</p>'; }, $ps ) );
}

/** Applica una proposta lato server (usato dalla generazione a lotti). */
function ac_ai_apply( $post_id, $s, $only_empty = true ) {
	$post    = get_post( $post_id );
	$changed = array();
	$plain   = trim( wp_strip_all_tags( $post->post_content ) );
	$upd     = array( 'ID' => $post_id );
	if ( $s['testo'] && ( ! $only_empty || mb_strlen( $plain ) < 200 ) ) {
		$upd['post_content'] = ac_ai_paragraphs( $s['testo'] ) . ( $plain ? "\n\n" . $post->post_content : '' );
		$changed[] = 'testo';
	}
	if ( $s['riassunto'] && ( ! $only_empty || ! $post->post_excerpt ) ) { $upd['post_excerpt'] = $s['riassunto']; $changed[] = 'riassunto'; }
	if ( ! empty( $s['titolo'] ) && '' === trim( $post->post_title ) ) { $upd['post_title'] = $s['titolo']; $changed[] = 'titolo'; }
	if ( count( $upd ) > 1 ) wp_update_post( $upd );
	if ( ! empty( $s['data_conc'] ) && ! get_post_meta( $post_id, '_ac_date', true ) ) {
		update_post_meta( $post_id, '_ac_date', $s['data_conc'] );
		if ( ! empty( $s['ora'] ) ) update_post_meta( $post_id, '_ac_time', $s['ora'] );
		if ( ! empty( $s['ora_fine'] ) ) update_post_meta( $post_id, '_ac_end_time', $s['ora_fine'] );
		$changed[] = 'data';
	}
	if ( ! empty( $s['luogo'] ) && ! wp_get_object_terms( $post_id, AC_TAX_LUOGO, array( 'fields' => 'ids' ) ) ) {
		$lid = ! empty( $s['luogo_id'] ) ? (int) $s['luogo_id'] : 0;
		if ( ! $lid ) { $t = wp_insert_term( $s['luogo'], AC_TAX_LUOGO ); $lid = is_wp_error( $t ) ? 0 : (int) $t['term_id']; }
		if ( $lid ) { wp_set_object_terms( $post_id, array( $lid ), AC_TAX_LUOGO ); $changed[] = 'luogo'; }
	}
	if ( $s['sottotitolo'] && ( ! $only_empty || ! get_post_meta( $post_id, '_ac_subtitle', true ) ) ) { update_post_meta( $post_id, '_ac_subtitle', $s['sottotitolo'] ); $changed[] = 'sottotitolo'; }
	$prog = get_post_meta( $post_id, '_ac_program', true );
	if ( $s['programma'] && ( ! $only_empty || empty( $prog ) ) ) { update_post_meta( $post_id, '_ac_program', $s['programma'] ); $changed[] = 'programma'; }
	$arts = get_post_meta( $post_id, '_ac_artists', true );
	if ( $s['interpreti'] && ( ! $only_empty || empty( $arts ) ) ) {
		$list = array();
		foreach ( $s['interpreti'] as $i ) {
			$found = get_posts( array( 'post_type' => AC_PT_ARTIST, 'title' => $i['nome'], 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
			$aid   = $found ? (int) $found[0] : wp_insert_post( array( 'post_type' => AC_PT_ARTIST, 'post_title' => $i['nome'], 'post_status' => 'publish' ) );
			if ( $aid && ! is_wp_error( $aid ) ) {
				if ( $i['ruolo'] && ! get_post_meta( $aid, '_ac_role', true ) ) update_post_meta( $aid, '_ac_role', $i['ruolo'] );
				$list[] = array( 'id' => (int) $aid, 'ruolo' => $i['ruolo'] );
			}
		}
		update_post_meta( $post_id, '_ac_artists', $list );
		$changed[] = 'interpreti';
	}
	$st = isset( $s['seo_titolo'] ) ? $s['seo_titolo'] : '';
	$sd = isset( $s['seo_descrizione'] ) ? $s['seo_descrizione'] : '';
	$sk = isset( $s['frase_chiave'] ) ? $s['frase_chiave'] : '';
	if ( function_exists( 'ac_seo_save' ) && ( $st || $sd || $sk ) ) {
		if ( ac_seo_save( $post_id, $st, $sd, $sk, $only_empty ) ) $changed[] = 'SEO';
	}
	ac_refresh_derived( $post_id );
	return $changed;
}

/* =========================================================
 * AJAX
 * ========================================================= */
add_action( 'wp_ajax_ac_ai_generate', function () {
	check_ajax_referer( 'ac_admin', 'nonce' );
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	if ( ! $id || ! current_user_can( 'edit_post', $id ) ) wp_send_json_error( 'Permesso negato.' );
	@set_time_limit( 180 ); // phpcs:ignore
	$out = ac_ai_generate( $id );
	if ( is_wp_error( $out ) ) wp_send_json_error( array( 'msg' => $out->get_error_message(), 'code' => $out->get_error_code() ) );
	$applied = array();
	if ( ! empty( $_POST['apply'] ) ) $applied = ac_ai_apply( $id, $out, true );
	wp_send_json_success( array( 'sugg' => $out, 'applied' => $applied, 'title' => get_the_title( $id ) ) );
} );

add_action( 'wp_ajax_ac_ai_test', function () {
	check_ajax_referer( 'ac_admin', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permesso negato.' );
	$r = ac_ai_request( array( array( 'text' => 'Rispondi solo con la parola OK.' ) ), false );
	if ( is_wp_error( $r ) ) wp_send_json_error( $r->get_error_message() );
	wp_send_json_success( 'Collegamento riuscito (modello ' . ac_opt( 'ai_model' ) . '): ' . trim( wp_strip_all_tags( $r ) ) );
} );

/** Elenco dei concerti da elaborare a lotti. */
add_action( 'wp_ajax_ac_ai_queue', function () {
	check_ajax_referer( 'ac_admin', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( 'Permesso negato.' );
	$scope = isset( $_POST['scope'] ) ? sanitize_key( $_POST['scope'] ) : 'prossimi';
	$redo  = ! empty( $_POST['redo'] );
	$args  = array( 'past' => 'prossimi' === $scope ? 'no' : 'si' );
	$ids   = array();
	foreach ( ac_get_concerts( $args ) as $ev ) {
		if ( ! $ev['program_pdf'] && ! $ev['poster_pdf'] ) continue;
		if ( ! $redo && get_post_meta( $ev['id'], '_ac_ai_suggestion', true ) ) continue;
		$ids[] = $ev['id'];
	}
	wp_send_json_success( array( 'ids' => $ids ) );
} );

/* =========================================================
 * Riquadro nella pagina del concerto
 * ========================================================= */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'ac_ai', 'Assistente AI (Gemini)', 'ac_box_ai', AC_PT, 'side', 'default' );
} );

function ac_box_ai( $post ) {
	if ( ! ac_ai_enabled() ) {
		echo '<p>Per usare l\'assistente inserisci la chiave API di Gemini in <a href="' . esc_url( admin_url( AC_MENU . '&page=ac-settings#ai' ) ) . '">Concerti → Impostazioni</a>.</p>';
		return;
	}
	$pdf  = get_post_meta( $post->ID, '_ac_program_pdf', true );
	$pdf  = $pdf ? $pdf : get_post_meta( $post->ID, '_ac_poster_pdf', true );
	$sugg = get_post_meta( $post->ID, '_ac_ai_suggestion', true );
	echo '<div class="ac-ai" data-id="' . (int) $post->ID . '">';
	if ( $pdf ) {
		echo '<p class="description">Legge <a href="' . esc_url( $pdf ) . '" target="_blank">' . esc_html( basename( wp_parse_url( $pdf, PHP_URL_PATH ) ) ) . '</a> e propone testo, sottotitolo, riassunto, brani e interpreti. Controlla la proposta prima di inserirla.</p>';
		echo '<p><button type="button" class="button button-primary ac-ai-go">' . ( $sugg ? 'Rigenera dal programma' : 'Genera dal programma' ) . '</button> <span class="spinner"></span></p>';
	} else {
		echo '<p class="description">Aggiungi il PDF del programma nel riquadro "Documenti" e salva: poi potrai generare i testi.</p>';
	}
	echo '<div class="ac-ai-out"' . ( $sugg ? ' data-sugg="' . esc_attr( wp_json_encode( $sugg ) ) . '"' : '' ) . '></div>';
	echo '<input type="hidden" name="ac_seo_title" value=""><input type="hidden" name="ac_seo_desc" value=""><input type="hidden" name="ac_seo_kw" value="">';
	echo '</div>';
}
