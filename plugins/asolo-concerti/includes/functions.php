<?php
/**
 * Funzioni di base e API dei dati.
 *
 * Gli orari sono salvati in "ora locale" (fuso del sito):
 *   _ac_date (Y-m-d), _ac_time (H:i), _ac_end_date, _ac_end_time
 *   _ac_start_ts / _ac_end_ts = ora locale espressa come timestamp (si legge con gmdate()).
 * Le funzioni restituiscono array con la stessa forma usata dal tema Asolo Musica.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* =========================================================
 * Impostazioni
 * ========================================================= */

function ac_default_settings() {
	return array(
		'default_status'   => 'disponibile',
		'default_duration' => 2,
		'lbl_disponibile'  => 'Biglietti disponibili',
		'lbl_pochi'        => 'Ultimi posti',
		'lbl_soldout'      => 'Sold out',
		'lbl_gratuito'     => 'Ingresso libero',
		'lbl_annullato'    => 'Annullato',
		'lbl_rinviato'     => 'Rinviato',
		'btn_tickets'      => 'Biglietti',
		'btn_buy'          => 'Acquista i biglietti',
		'btn_info'         => 'Dettagli',
		'btn_waitlist'     => "Lista d'attesa",
		'ics_label'        => 'Aggiungi al calendario',
		'fallback_name'    => 'Concerto',
		'fallback_color'   => '#7a1f2d',
		'wl_enabled'       => 1,
		'wl_auto_soldout'  => 1,
		'wl_max_seats'     => 4,
		'wl_notify'        => get_option( 'admin_email' ),
		'wl_title'         => "Lista d'attesa",
		'wl_intro'         => 'Il concerto è al completo. Lascia i tuoi dati: ti contatteremo se si liberano dei posti.',
		'wl_privacy'       => 'Acconsento al trattamento dei dati per essere ricontattato riguardo a questo concerto.',
		'wl_ok'            => "Grazie! Sei in lista d'attesa: ti scriveremo se si liberano dei posti.",
		'wl_mail_subject'  => "Lista d'attesa: {concerto}",
		'wl_mail_body'     => "Ciao {nome},\n\nabbiamo ricevuto la tua richiesta di {posti} posto/i per «{concerto}» del {data}.\nTi contatteremo se si liberano dei posti.\n\nGrazie,\n{sito}",
		'organizer'        => 'Asolo Musica · Veneto Musica',
		'legacy_slug'      => 'events',
		'btn_poster'       => 'Scarica la locandina',
		'btn_program'      => 'Scarica il programma',
		// Intelligenza artificiale (Gemini)
		'ai_key'           => '',
		'ai_model'         => 'gemini-flash-latest',
		'ai_model_fallback'=> 'gemini-flash-lite-latest',
		'ai_words'         => 180,
		'ai_style'         => "Tono editoriale, elegante ma accessibile, adatto al pubblico della musica da camera. Niente superlativi vuoti, niente punti esclamativi. Non inventare fatti che non sono nel programma.",
		'ai_delay'         => 6,
	);
}

function ac_settings() {
	static $s = null;
	if ( null === $s ) {
		$saved = get_option( 'ac_settings', array() );
		$s     = wp_parse_args( is_array( $saved ) ? $saved : array(), ac_default_settings() );
	}
	return $s;
}

function ac_opt( $key ) {
	$s = ac_settings();
	return isset( $s[ $key ] ) ? $s[ $key ] : '';
}

/** Stati disponibili (chiave => etichetta). */
function ac_statuses() {
	return array(
		'disponibile' => ac_opt( 'lbl_disponibile' ),
		'pochi'       => ac_opt( 'lbl_pochi' ),
		'soldout'     => ac_opt( 'lbl_soldout' ),
		'gratuito'    => ac_opt( 'lbl_gratuito' ),
		'rinviato'    => ac_opt( 'lbl_rinviato' ),
		'annullato'   => ac_opt( 'lbl_annullato' ),
	);
}

/** Alias usato dal tema. */
function ac_labels() {
	return ac_statuses();
}

/* =========================================================
 * Utilità
 * ========================================================= */

function ac_months( $short = false ) {
	return $short
		? array( '', 'Gen', 'Feb', 'Mar', 'Apr', 'Mag', 'Giu', 'Lug', 'Ago', 'Set', 'Ott', 'Nov', 'Dic' )
		: array( '', 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre' );
}

function ac_days() {
	return array( 'domenica', 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato' );
}

/** "Adesso" in ora locale, come timestamp (si legge con gmdate). */
function ac_now() {
	$tz = wp_timezone();
	return time() + $tz->getOffset( new DateTime( 'now', $tz ) );
}

/** Data/ora locale "Y-m-d H:i" -> timestamp locale. */
function ac_local_ts( $date, $time = '00:00' ) {
	if ( ! $date ) return 0;
	$time = $time ? $time : '00:00';
	$ts   = strtotime( $date . ' ' . $time . ' UTC' );
	return $ts ? (int) $ts : 0;
}

/** Timestamp locale -> ISO 8601 con il fuso reale. */
function ac_iso( $local_ts ) {
	try {
		$dt = new DateTime( gmdate( 'Y-m-d H:i:s', (int) $local_ts ), wp_timezone() );
		return $dt->format( 'c' );
	} catch ( Exception $e ) {
		return gmdate( 'c', (int) $local_ts );
	}
}

/** Data leggibile in italiano: "sabato 5 dicembre 2026". */
function ac_human_date( $local_ts, $with_day = true ) {
	$m = ac_months();
	$d = ac_days();
	$s = (int) gmdate( 'j', $local_ts ) . ' ' . $m[ (int) gmdate( 'n', $local_ts ) ] . ' ' . gmdate( 'Y', $local_ts );
	return $with_day ? $d[ (int) gmdate( 'w', $local_ts ) ] . ' ' . $s : $s;
}

function ac_icon( $n ) {
	$p = array(
		'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'pin'    => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'note'   => '<path d="M9 18V5l11-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="17" cy="16" r="3"/>',
		'cal'    => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M12 13v5M9.5 15.5h5"/>',
		'grid'   => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
		'list'   => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
		'euro'   => '<path d="M17 6.5A7 7 0 1 0 17 17.5M4 10h9M4 14h9"/>',
		'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
		'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'map'    => '<path d="M9 4l-6 2v14l6-2 6 2 6-2V4l-6 2-6-2zM9 4v14M15 6v14"/>',
		'down'   => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
	);
	return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( isset( $p[ $n ] ) ? $p[ $n ] : '' ) . '</svg>';
}

/** Pulsante (solo se ha testo). */
function ac_button( $text, $url, $class = 'btn btn-gold', $echo = true ) {
	if ( '' === trim( (string) $text ) ) return '';
	$url = $url ? $url : '#';
	$ext = ( 0 === strpos( $url, 'http' ) && false === strpos( $url, home_url() ) ) ? ' target="_blank" rel="noopener"' : '';
	$out = sprintf( '<a href="%s" class="%s"%s>%s</a>', esc_url( $url, array( 'http', 'https', 'mailto', 'tel' ) ), esc_attr( $class ), $ext, esc_html( $text ) );
	if ( $echo ) echo $out; // phpcs:ignore
	return $out;
}

/* =========================================================
 * Rassegne, luoghi, artisti
 * ========================================================= */

function ac_rassegna_data( $term ) {
	if ( is_numeric( $term ) ) $term = get_term( (int) $term, AC_TAX_RASSEGNA );
	if ( ! $term || is_wp_error( $term ) ) return null;
	$id     = $term->term_id;
	$img_id = (int) get_term_meta( $id, 'ac_img', true );
	$testo  = get_term_meta( $id, 'ac_testo', true );
	$url    = get_term_meta( $id, 'ac_url', true );
	$link   = get_term_link( $term );
	$col    = sanitize_hex_color( get_term_meta( $id, 'ac_colore', true ) );
	$breve  = get_term_meta( $id, 'ac_breve', true );
	return array(
		'id'     => $id,
		'key'    => $term->slug,
		'nome'   => $term->name,
		'breve'  => $breve ? $breve : $term->name,
		'colore' => $col ? $col : '',
		'img'    => $img_id ? wp_get_attachment_image_url( $img_id, 'large' ) : '',
		'img_id' => $img_id,
		'testo'  => $testo ? $testo : wp_strip_all_tags( $term->description ),
		'meta'   => get_term_meta( $id, 'ac_meta', true ),
		'url'    => $url ? $url : ( is_wp_error( $link ) ? '' : $link ),
		'home'   => '1' === (string) get_term_meta( $id, 'ac_home', true ),
		'order'  => (int) get_term_meta( $id, 'ac_order', true ),
		'count'  => (int) $term->count,
	);
}

function ac_get_rassegne( $home_only = false, $max = 0 ) {
	$terms = get_terms( array( 'taxonomy' => AC_TAX_RASSEGNA, 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) || ! $terms ) return array();
	$all = array_map( 'ac_rassegna_data', $terms );
	usort( $all, function ( $a, $b ) {
		if ( $a['order'] === $b['order'] ) return strcasecmp( $a['nome'], $b['nome'] );
		return $a['order'] <=> $b['order'];
	} );
	if ( $home_only ) {
		$flag = array_values( array_filter( $all, function ( $r ) { return $r['home']; } ) );
		if ( $flag ) $all = $flag;
	}
	if ( $max > 0 ) $all = array_slice( $all, 0, $max );
	return $all;
}

function ac_luogo_data( $term ) {
	if ( is_numeric( $term ) ) $term = get_term( (int) $term, AC_TAX_LUOGO );
	if ( ! $term || is_wp_error( $term ) ) return null;
	$id   = $term->term_id;
	$ind  = (string) get_term_meta( $id, 'ac_indirizzo', true );
	$city = (string) get_term_meta( $id, 'ac_citta', true );
	$maps = (string) get_term_meta( $id, 'ac_maps', true );
	$full = trim( $ind . ( $city ? ', ' . $city : '' ), ', ' );
	// Senza indirizzo si usa il nome del luogo (di solito contiene già chiesa e paese).
	if ( ! $maps ) $maps = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $full ? $term->name . ', ' . $full : $term->name );
	$img  = (int) get_term_meta( $id, 'ac_img', true );
	$link = get_term_link( $term );
	return array(
		'id'        => $id,
		'nome'      => $term->name,
		'indirizzo' => $ind,
		'citta'     => $city,
		'completo'  => $full,
		'maps'      => $maps,
		'arrivo'    => (string) get_term_meta( $id, 'ac_arrivo', true ),
		'img'       => $img ? wp_get_attachment_image_url( $img, 'large' ) : '',
		'testo'     => wp_strip_all_tags( $term->description ),
		'url'       => is_wp_error( $link ) ? '' : $link,
	);
}

function ac_artist_data( $post, $ruolo = '' ) {
	$post = get_post( $post );
	if ( ! $post || AC_PT_ARTIST !== $post->post_type ) return null;
	return array(
		'id'    => $post->ID,
		'nome'  => get_the_title( $post ),
		'ruolo' => $ruolo ? $ruolo : (string) get_post_meta( $post->ID, '_ac_role', true ),
		'img'   => get_the_post_thumbnail_url( $post, 'medium_large' ),
		'url'   => get_permalink( $post ),
		'sito'  => (string) get_post_meta( $post->ID, '_ac_website', true ),
		'bio'   => has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( $post->post_content ), 30 ),
	);
}

/* =========================================================
 * Concerti
 * ========================================================= */

/** Dati normalizzati di un concerto. */
function ac_build( $post ) {
	$post = get_post( $post );
	if ( ! $post ) return null;
	$id    = $post->ID;
	$start = (int) get_post_meta( $id, '_ac_start_ts', true );
	$end   = (int) get_post_meta( $id, '_ac_end_ts', true );
	if ( ! $end ) $end = $start;
	$allday = '1' === (string) get_post_meta( $id, '_ac_allday', true );
	$days   = ac_days();

	$rassegna = null;
	$terms    = get_the_terms( $id, AC_TAX_RASSEGNA );
	if ( $terms && ! is_wp_error( $terms ) ) {
		usort( $terms, function ( $a, $b ) { return $a->parent <=> $b->parent; } );
		$rassegna = ac_rassegna_data( $terms[0] );
	}
	$colore = (string) get_post_meta( $id, '_ac_color', true );
	if ( ! $colore && $rassegna && $rassegna['colore'] ) $colore = $rassegna['colore'];
	if ( ! $colore ) $colore = ac_opt( 'fallback_color' );

	$luogo = null;
	$lt    = get_the_terms( $id, AC_TAX_LUOGO );
	if ( $lt && ! is_wp_error( $lt ) ) $luogo = ac_luogo_data( $lt[0] );

	$stagione = '';
	$st       = get_the_terms( $id, AC_TAX_STAGIONE );
	if ( $st && ! is_wp_error( $st ) ) $stagione = $st[0]->name;

	$stato = (string) get_post_meta( $id, '_ac_status', true );
	if ( '' === $stato ) $stato = ac_opt( 'default_status' );

	$artisti = array();
	$rel     = get_post_meta( $id, '_ac_artists', true );
	if ( is_array( $rel ) ) {
		foreach ( $rel as $r ) {
			$a = ac_artist_data( isset( $r['id'] ) ? $r['id'] : 0, isset( $r['ruolo'] ) ? $r['ruolo'] : '' );
			if ( $a ) $artisti[] = $a;
		}
	}
	$programma = get_post_meta( $id, '_ac_program', true );

	return array(
		'id'         => $id,
		'ri'         => 0,
		'titolo'     => get_the_title( $post ),
		'sotto'      => (string) get_post_meta( $id, '_ac_subtitle', true ),
		'start'      => $start,
		'end'        => $end,
		'allday'     => $allday,
		'ora'        => $allday || ! $start ? '' : gmdate( 'H:i', $start ),
		'g'          => (int) gmdate( 'j', $start ),
		'm'          => (int) gmdate( 'n', $start ),
		'y'          => (int) gmdate( 'Y', $start ),
		'dow'        => $days[ (int) gmdate( 'w', $start ) ],
		'mkey'       => gmdate( 'Y-m', $start ),
		'rassegna'   => $rassegna,
		'rkey'       => $rassegna ? $rassegna['key'] : '_none',
		'rnome'      => $rassegna ? $rassegna['nome'] : ac_opt( 'fallback_name' ),
		'colore'     => $colore,
		'luogo'      => $luogo ? $luogo['nome'] : '',
		'indirizzo'  => $luogo ? $luogo['completo'] : '',
		'luogo_data' => $luogo,
		'stagione'   => $stagione,
		'stato'      => $stato,
		'ticket'     => (string) get_post_meta( $id, '_ac_ticket_url', true ),
		'ticket_l'   => (string) get_post_meta( $id, '_ac_ticket_label', true ),
		'prezzo'     => (string) get_post_meta( $id, '_ac_price', true ),
		'nota'       => (string) get_post_meta( $id, '_ac_ticket_note', true ),
		'waitlist'   => ac_waitlist_open_for( $id, $stato ),
		'artisti'    => $artisti,
		'programma'  => is_array( $programma ) ? $programma : array(),
		'url'        => get_permalink( $post ),
		'img'        => has_post_thumbnail( $id ) ? get_the_post_thumbnail_url( $id, 'large' ) : ( $rassegna && $rassegna['img'] ? $rassegna['img'] : '' ),
		'poster'     => has_post_thumbnail( $id ) ? get_the_post_thumbnail_url( $id, 'large' ) : '',
		'poster_thumb'=> has_post_thumbnail( $id ) ? get_the_post_thumbnail_url( $id, 'medium' ) : '',
		'poster_full'=> has_post_thumbnail( $id ) ? get_the_post_thumbnail_url( $id, 'full' ) : '',
		'poster_pdf' => (string) get_post_meta( $id, '_ac_poster_pdf', true ),
		'program_pdf'=> (string) get_post_meta( $id, '_ac_program_pdf', true ),
		'evidenza'   => '1' === (string) get_post_meta( $id, '_ac_featured', true ),
	);
}

/**
 * Elenco concerti.
 * $args: limit, rassegna (slug o elenco separato da virgole), stagione, luogo (slug/id), artista (id),
 *        exclude (id), past ('no' | 'si' | 'solo'), order ('asc'|'desc'), status (stati separati da virgola)
 */
function ac_get_concerts( $args = array() ) {
	$a = wp_parse_args( $args, array(
		'limit'    => 0,
		'rassegna' => '',
		'stagione' => '',
		'luogo'    => '',
		'anno'     => '',
		'artista'  => 0,
		'exclude'  => 0,
		'past'     => 'no',
		'order'    => '',
		'status'   => '',
		'include_past' => false, // compatibilità con il tema
	) );
	if ( $a['include_past'] ) $a['past'] = 'si';

	static $cache = array();
	$key = md5( wp_json_encode( $a ) );
	if ( isset( $cache[ $key ] ) ) return $cache[ $key ];

	$now   = ac_now();
	$order = $a['order'] ? strtoupper( $a['order'] ) : ( 'solo' === $a['past'] ? 'DESC' : 'ASC' );
	$q     = array(
		'post_type'      => AC_PT,
		'post_status'    => 'publish',
		'posts_per_page' => $a['limit'] > 0 ? (int) $a['limit'] : 500,
		'no_found_rows'  => true,
		'meta_key'       => '_ac_start_ts',
		'orderby'        => 'meta_value_num',
		'order'          => 'DESC' === $order ? 'DESC' : 'ASC',
		'meta_query'     => array(),
		'tax_query'      => array(),
	);
	if ( preg_match( '/^\d{4}$/', trim( (string) $a['anno'] ) ) ) {
		$y = (int) $a['anno'];
		$q['meta_query'][] = array( 'key' => '_ac_start_ts', 'value' => array( gmmktime( 0, 0, 0, 1, 1, $y ), gmmktime( 0, 0, 0, 1, 1, $y + 1 ) - 1 ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' );
	}
	if ( 'no' === $a['past'] ) {
		$q['meta_query'][] = array( 'key' => '_ac_end_ts', 'value' => $now, 'compare' => '>=', 'type' => 'NUMERIC' );
	} elseif ( 'solo' === $a['past'] ) {
		$q['meta_query'][] = array( 'key' => '_ac_end_ts', 'value' => $now, 'compare' => '<', 'type' => 'NUMERIC' );
	}
	foreach ( array( 'rassegna' => AC_TAX_RASSEGNA, 'stagione' => AC_TAX_STAGIONE, 'luogo' => AC_TAX_LUOGO ) as $arg => $tax ) {
		if ( '' === (string) $a[ $arg ] ) continue;
		$vals  = array_filter( array_map( 'trim', preg_split( '/[,;|]/', (string) $a[ $arg ] ) ) );
		$field = ctype_digit( implode( '', $vals ) ) ? 'term_id' : 'slug';
		$q['tax_query'][] = array( 'taxonomy' => $tax, 'field' => $field, 'terms' => $vals );
	}
	if ( $a['artista'] ) {
		$q['meta_query'][] = array( 'key' => '_ac_artist_ids', 'value' => '|' . (int) $a['artista'] . '|', 'compare' => 'LIKE' );
	}
	if ( $a['exclude'] ) $q['post__not_in'] = array_map( 'intval', (array) $a['exclude'] );
	if ( $a['status'] ) {
		$q['meta_query'][] = array( 'key' => '_ac_status', 'value' => array_map( 'trim', explode( ',', $a['status'] ) ), 'compare' => 'IN' );
	}

	$out = array();
	foreach ( get_posts( $q ) as $p ) {
		$ev = ac_build( $p );
		if ( $ev && $ev['start'] ) $out[] = $ev;
	}
	$cache[ $key ] = $out;
	return $out;
}

/** Prossimo concerto non ancora iniziato (escluso annullati/rinviati). */
function ac_next_concert( $rassegna = '' ) {
	$now = ac_now();
	foreach ( ac_get_concerts( array( 'rassegna' => $rassegna ) ) as $ev ) {
		if ( $ev['start'] >= $now && ! in_array( $ev['stato'], array( 'annullato', 'rinviato' ), true ) ) return $ev;
	}
	return null;
}

/** Link all'archivio concerti. */
function ac_archive_url() {
	$u = get_post_type_archive_link( AC_PT );
	return $u ? $u : home_url( '/' );
}

/** Ricalcola i campi derivati (timestamp, indice artisti). */
function ac_refresh_derived( $post_id ) {
	$date  = get_post_meta( $post_id, '_ac_date', true );
	$time  = get_post_meta( $post_id, '_ac_time', true );
	$edate = get_post_meta( $post_id, '_ac_end_date', true );
	$etime = get_post_meta( $post_id, '_ac_end_time', true );
	$allday = '1' === (string) get_post_meta( $post_id, '_ac_allday', true );
	$start = ac_local_ts( $date, $allday ? '00:00' : $time );
	if ( $edate || $etime ) {
		$end = ac_local_ts( $edate ? $edate : $date, $etime ? $etime : ( $allday ? '23:59' : $time ) );
	} else {
		$end = $allday ? ac_local_ts( $date, '23:59' ) : $start + max( 1, (int) ac_opt( 'default_duration' ) ) * 3600;
	}
	if ( $end < $start ) $end = $start;
	update_post_meta( $post_id, '_ac_start_ts', $start );
	update_post_meta( $post_id, '_ac_end_ts', $end );

	$ids = array();
	$rel = get_post_meta( $post_id, '_ac_artists', true );
	if ( is_array( $rel ) ) foreach ( $rel as $r ) if ( ! empty( $r['id'] ) ) $ids[] = (int) $r['id'];
	update_post_meta( $post_id, '_ac_artist_ids', $ids ? '|' . implode( '|', $ids ) . '|' : '' );
}

/* =========================================================
 * PDF nei testi (locandina / programma)
 * ========================================================= */

/**
 * Cerca nel testo i link a PDF con "locandina" o "programma" nel testo del link.
 * Restituisce array( 'poster' => url, 'program' => url, 'content' => testo ripulito ).
 */
function ac_extract_pdf_links( $content ) {
	$out = array( 'poster' => '', 'program' => '', 'content' => $content );
	if ( ! preg_match_all( '#<a\s[^>]*href=["\']([^"\']+\.pdf)(?:\?[^"\']*)?["\'][^>]*>(.*?)</a>#is', $content, $m, PREG_SET_ORDER ) ) return $out;
	foreach ( $m as $hit ) {
		$label = strtolower( wp_strip_all_tags( $hit[2] ) );
		$key   = '';
		if ( false !== strpos( $label, 'locandina' ) || false !== strpos( $label, 'manifesto' ) ) $key = 'poster';
		elseif ( false !== strpos( $label, 'programma' ) || false !== strpos( $label, 'programme' ) ) $key = 'program';
		if ( ! $key || $out[ $key ] ) continue;
		$out[ $key ] = $hit[1];
		// rimuove il link e il paragrafo/riga che lo contiene se resta vuoto
		$quoted = preg_quote( $hit[0], '#' );
		$out['content'] = preg_replace( '#<p[^>]*>\s*(?:<(?:strong|b|em|span)[^>]*>\s*)*' . $quoted . '\s*(?:</(?:strong|b|em|span)>\s*)*</p>#is', '', $out['content'], 1, $n );
		if ( ! $n ) $out['content'] = str_replace( $hit[0], '', $out['content'] );
	}
	$out['content'] = trim( preg_replace( "#(<p>\s*(&nbsp;)?\s*</p>\s*)+#i", '', $out['content'] ) );
	return $out;
}

/** Applica l'estrazione a un concerto. Ritorna true se ha trovato qualcosa. */
function ac_apply_pdf_extraction( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) return false;
	$r = ac_extract_pdf_links( $post->post_content );
	if ( ! $r['poster'] && ! $r['program'] ) return false;
	if ( $r['poster'] && ! get_post_meta( $post_id, '_ac_poster_pdf', true ) ) update_post_meta( $post_id, '_ac_poster_pdf', esc_url_raw( $r['poster'] ) );
	if ( $r['program'] && ! get_post_meta( $post_id, '_ac_program_pdf', true ) ) update_post_meta( $post_id, '_ac_program_pdf', esc_url_raw( $r['program'] ) );
	if ( $r['content'] !== $post->post_content ) {
		wp_update_post( array( 'ID' => $post_id, 'post_content' => $r['content'] ) );
	}
	return true;
}

/** Testo pulito da entità HTML (&#039; &quot; …). */
function ac_clean_text( $s ) {
	return trim( html_entity_decode( (string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
}
