<?php
/**
 * Artisti: "Importa dal sito".
 * Legge il sito web dell'artista (e la sua pagina "biografia", se la trova),
 * propone biografia, riassunto e foto. Nulla viene salvato senza conferma:
 * i testi vanno nell'editor, la foto viene caricata nei Media solo se si sceglie "Usa questa foto".
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Scarica una pagina HTML. */
function ac_imp_get( $url ) {
	$r = wp_remote_get( $url, array(
		'timeout'     => 20,
		'redirection' => 5,
		'user-agent'  => 'Mozilla/5.0 (compatible; AsoloConcerti/' . AC_VERSION . '; +' . home_url( '/' ) . ')',
		'headers'     => array( 'Accept-Language' => 'it,en;q=0.8' ),
	) );
	if ( is_wp_error( $r ) ) return $r;
	$code = (int) wp_remote_retrieve_response_code( $r );
	if ( 200 !== $code ) return new WP_Error( 'http', 'Il sito ha risposto con errore ' . $code . '.' );
	$type = (string) wp_remote_retrieve_header( $r, 'content-type' );
	if ( $type && false === stripos( $type, 'html' ) ) return new WP_Error( 'type', 'L\'indirizzo non è una pagina web.' );
	return (string) wp_remote_retrieve_body( $r );
}

function ac_imp_dom( $html ) {
	$dom = new DOMDocument();
	libxml_use_internal_errors( true );
	if ( ! preg_match( '/<meta[^>]+charset/i', $html ) ) $html = '<?xml encoding="UTF-8">' . $html;
	$dom->loadHTML( $html );
	libxml_clear_errors();
	return $dom;
}

/** Indirizzo assoluto. */
function ac_imp_abs( $href, $base ) {
	$href = trim( html_entity_decode( (string) $href ) );
	if ( '' === $href || preg_match( '#^(data|javascript|mailto|tel):#i', $href ) ) return '';
	if ( preg_match( '#^https?://#i', $href ) ) return $href;
	$p = wp_parse_url( $base );
	if ( empty( $p['host'] ) ) return '';
	$root = ( $p['scheme'] ?? 'https' ) . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
	if ( 0 === strpos( $href, '//' ) ) return ( $p['scheme'] ?? 'https' ) . ':' . $href;
	if ( '/' === $href[0] ) return $root . $href;
	$dir = isset( $p['path'] ) ? preg_replace( '#/[^/]*$#', '/', $p['path'] ) : '/';
	return $root . $dir . $href;
}

/** Testo leggibile di una pagina (senza menu, script, piè di pagina). */
function ac_imp_text( DOMDocument $dom ) {
	$xp = new DOMXPath( $dom );
	foreach ( $xp->query( '//script|//style|//noscript|//nav|//header|//footer|//form|//svg|//iframe' ) as $n ) $n->parentNode->removeChild( $n );
	$main = $xp->query( '//main|//article|//*[@role="main"]' )->item( 0 );
	$root = $main ? $main : $dom->getElementsByTagName( 'body' )->item( 0 );
	if ( ! $root ) return '';
	$out = array();
	foreach ( $xp->query( './/p|.//h1|.//h2|.//h3|.//li', $root ) as $n ) {
		$t = trim( preg_replace( '/\s+/u', ' ', $n->textContent ) );
		if ( mb_strlen( $t ) > 2 ) $out[] = $t;
	}
	$text = implode( "\n", array_unique( $out ) );
	if ( mb_strlen( $text ) < 200 ) $text = trim( preg_replace( '/\s+/u', ' ', $root->textContent ) );
	return mb_substr( $text, 0, 15000 );
}

function ac_imp_meta( DOMDocument $dom, $names ) {
	foreach ( $dom->getElementsByTagName( 'meta' ) as $m ) {
		$k = strtolower( $m->getAttribute( 'property' ) . $m->getAttribute( 'name' ) );
		if ( in_array( $k, $names, true ) && trim( $m->getAttribute( 'content' ) ) ) return trim( $m->getAttribute( 'content' ) );
	}
	return '';
}

/** Immagini candidate: og:image, poi le immagini grandi della pagina. */
function ac_imp_images( DOMDocument $dom, $base ) {
	$imgs = array();
	$og   = ac_imp_meta( $dom, array( 'og:image', 'twitter:image', 'og:image:url' ) );
	if ( $og ) $imgs[] = ac_imp_abs( $og, $base );
	foreach ( $dom->getElementsByTagName( 'img' ) as $i ) {
		$src = $i->getAttribute( 'data-src' ) ? $i->getAttribute( 'data-src' ) : $i->getAttribute( 'src' );
		if ( $i->getAttribute( 'srcset' ) ) {
			$set = array_map( 'trim', explode( ',', $i->getAttribute( 'srcset' ) ) );
			$src = preg_replace( '/\s.*$/', '', end( $set ) );
		}
		$w = (int) $i->getAttribute( 'width' );
		if ( $w && $w < 250 ) continue;
		if ( preg_match( '/logo|icon|sprite|flag|bandier|\.svg|\.gif/i', $src . ' ' . $i->getAttribute( 'class' ) . ' ' . $i->getAttribute( 'alt' ) ) ) continue;
		$u = ac_imp_abs( $src, $base );
		if ( $u ) $imgs[] = $u;
	}
	return array_slice( array_values( array_unique( array_filter( $imgs ) ) ), 0, 6 );
}

/** Link alla pagina biografia, se c'è. */
function ac_imp_bio_link( DOMDocument $dom, $base ) {
	$host = wp_parse_url( $base, PHP_URL_HOST );
	foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
		$u = ac_imp_abs( $a->getAttribute( 'href' ), $base );
		if ( ! $u || strcasecmp( (string) wp_parse_url( $u, PHP_URL_HOST ), (string) $host ) ) continue;
		$hay = strtolower( $a->textContent . ' ' . wp_parse_url( $u, PHP_URL_PATH ) );
		if ( preg_match( '/\b(bio|biografia|biography|about|chi sono|chi-sono|chi siamo|chi-siamo)\b/u', $hay ) && rtrim( $u, '/' ) !== rtrim( $base, '/' ) ) return $u;
	}
	return '';
}

/** Biografia e riassunto riscritti da Gemini (in italiano, terza persona). */
function ac_imp_ai( $name, $role, $text ) {
	$words = max( 80, (int) ac_opt( 'ai_words' ) );
	$prompt = "Sei il redattore del sito di un'associazione concertistica. Dal testo seguente, preso dal sito ufficiale dell'artista \"$name\"" . ( $role ? " ($role)" : '' ) . ", scrivi in italiano:\n"
		. "- \"bio\": una biografia di circa $words parole, in terza persona, tono sobrio, divisa in 2-3 paragrafi separati da una riga vuota. Usa solo fatti presenti nel testo, senza inventare nulla e senza copiare frasi intere.\n"
		. "- \"riassunto\": una frase di massimo 30 parole che presenti l'artista.\n"
		. "Se il testo non parla dell'artista, restituisci campi vuoti. Rispondi solo con JSON {\"bio\":\"…\",\"riassunto\":\"…\"}.\n\nTESTO:\n" . $text;
	$res = ac_ai_request( array( array( 'text' => $prompt ) ), true );
	if ( is_wp_error( $res ) ) return $res;
	$j = json_decode( preg_replace( '/^```(json)?|```$/m', '', trim( $res ) ), true );
	if ( ! is_array( $j ) ) return new WP_Error( 'json', 'Risposta di Gemini non leggibile.' );
	return array( 'bio' => trim( (string) ( $j['bio'] ?? '' ) ), 'riassunto' => trim( (string) ( $j['riassunto'] ?? '' ) ) );
}

add_action( 'wp_ajax_ac_artist_import', function () {
	check_ajax_referer( 'ac_artist_import' );
	$post_id = absint( $_POST['post_id'] ?? 0 );
	if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) wp_send_json_error( 'Permesso negato.' );
	$url = esc_url_raw( wp_unslash( $_POST['url'] ?? '' ) );
	if ( ! $url || ! wp_http_validate_url( $url ) ) wp_send_json_error( 'Indirizzo del sito non valido.' );

	$html = ac_imp_get( $url );
	if ( is_wp_error( $html ) ) wp_send_json_error( 'Non riesco a leggere il sito: ' . $html->get_error_message() );
	$dom    = ac_imp_dom( $html );
	$images = ac_imp_images( $dom, $url );
	$desc   = ac_imp_meta( $dom, array( 'og:description', 'description' ) );
	$bio_url = ac_imp_bio_link( $dom, $url );
	$text    = ac_imp_text( $dom );
	if ( $bio_url ) {
		$h2 = ac_imp_get( $bio_url );
		if ( ! is_wp_error( $h2 ) ) {
			$d2     = ac_imp_dom( $h2 );
			$images = array_values( array_unique( array_merge( ac_imp_images( $d2, $bio_url ), $images ) ) );
			$text   = ac_imp_text( $d2 ) . "\n" . $text;
		}
	}
	$text = mb_substr( $text, 0, 15000 );
	if ( mb_strlen( $text ) < 80 && ! $desc ) wp_send_json_error( 'Sul sito non ho trovato testo leggibile (forse è fatto solo di immagini o si carica con JavaScript).' );

	$name = get_the_title( $post_id );
	$role = (string) get_post_meta( $post_id, '_ac_role', true );
	$out  = array( 'bio' => '', 'riassunto' => $desc, 'images' => array_slice( $images, 0, 6 ), 'fonte' => $bio_url ? $bio_url : $url, 'ai' => false, 'nota' => '' );
	if ( function_exists( 'ac_ai_enabled' ) && ac_ai_enabled() ) {
		$ai = ac_imp_ai( $name, $role, $text );
		if ( is_wp_error( $ai ) ) {
			$out['nota'] = 'Gemini non disponibile (' . $ai->get_error_message() . '): mostro il testo del sito.';
		} else {
			$out['bio'] = $ai['bio'];
			if ( $ai['riassunto'] ) $out['riassunto'] = $ai['riassunto'];
			$out['ai'] = true;
		}
	}
	if ( '' === $out['bio'] ) {
		// Senza Gemini: i primi paragrafi lunghi del sito.
		$paras = array_filter( explode( "\n", $text ), function ( $p ) { return mb_strlen( $p ) > 120; } );
		$out['bio'] = implode( "\n\n", array_slice( $paras, 0, 4 ) );
	}
	if ( '' === $out['bio'] && '' === $out['riassunto'] && ! $out['images'] ) wp_send_json_error( 'Non ho trovato né biografia né foto su questo sito.' );
	$out['bio_html'] = implode( '', array_map( function ( $p ) { return '<!-- wp:paragraph --><p>' . esc_html( trim( $p ) ) . '</p><!-- /wp:paragraph -->'; }, array_filter( preg_split( '/\n\s*\n/', $out['bio'] ) ) ) );
	wp_send_json_success( $out );
} );

/** Carica nei Media la foto scelta e la imposta come immagine in evidenza. */
add_action( 'wp_ajax_ac_artist_image', function () {
	check_ajax_referer( 'ac_artist_import' );
	$post_id = absint( $_POST['post_id'] ?? 0 );
	if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( 'upload_files' ) ) wp_send_json_error( 'Permesso negato.' );
	$url = esc_url_raw( wp_unslash( $_POST['img'] ?? '' ) );
	if ( ! $url || ! wp_http_validate_url( $url ) ) wp_send_json_error( 'Indirizzo dell\'immagine non valido.' );
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = download_url( $url, 30 );
	if ( is_wp_error( $tmp ) ) wp_send_json_error( 'Download non riuscito: ' . $tmp->get_error_message() );
	$name = sanitize_file_name( get_the_title( $post_id ) );
	$ext  = strtolower( pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
	if ( ! in_array( $ext, array( 'jpg', 'jpeg', 'png', 'webp' ), true ) ) {
		$info = @getimagesize( $tmp ); // phpcs:ignore
		$ext  = $info && ! empty( $info['mime'] ) ? str_replace( array( 'image/', 'jpeg' ), array( '', 'jpg' ), $info['mime'] ) : 'jpg';
	}
	$id = media_handle_sideload( array( 'name' => ( $name ? $name : 'artista' ) . '.' . $ext, 'tmp_name' => $tmp ), $post_id, get_the_title( $post_id ) );
	if ( is_wp_error( $id ) ) { @unlink( $tmp ); wp_send_json_error( 'Caricamento non riuscito: ' . $id->get_error_message() ); } // phpcs:ignore
	update_post_meta( $id, '_ac_source', $url ); // da dove viene la foto
	wp_send_json_success( array( 'id' => $id, 'thumb' => wp_get_attachment_image_url( $id, 'medium' ) ) );
} );

/** Pulsante e anteprima nel box "Dettagli artista". */
function ac_artist_import_ui( $post ) {
	?>
	<p><button type="button" class="button" id="ac-imp-go"><?php echo esc_html( 'Importa dal sito' ); ?></button> <span class="spinner" id="ac-imp-spin" style="float:none"></span></p>
	<div id="ac-imp-out" hidden style="border-top:1px solid #dcdcde;padding-top:8px">
		<p class="description" id="ac-imp-src"></p>
		<p><strong>Riassunto</strong></p><p id="ac-imp-sum" style="font-style:italic"></p>
		<p><button type="button" class="button button-small" id="ac-imp-sum-use">Usa come riassunto</button></p>
		<p><strong>Biografia</strong></p><div id="ac-imp-bio" style="max-height:220px;overflow:auto;font-size:12px;background:#f6f7f7;padding:6px"></div>
		<p><button type="button" class="button button-small" id="ac-imp-bio-use">Inserisci nel testo</button></p>
		<div id="ac-imp-imgs"></div>
		<p class="description">Usa una foto solo se l'artista ne permette l'uso (di solito le foto della cartella stampa). Indicare il fotografo nella didascalia, se noto.</p>
	</div>
	<script>
	(function(){
		var $ = function(id){ return document.getElementById(id); }, data = null;
		var nonce = <?php echo wp_json_encode( wp_create_nonce( 'ac_artist_import' ) ); ?>, pid = <?php echo (int) $post->ID; ?>;
		function post(action, extra){ var fd = new FormData(); fd.append('action', action); fd.append('_ajax_nonce', nonce); fd.append('post_id', pid); for (var k in extra) fd.append(k, extra[k]); return fetch(ajaxurl, {method:'POST', body:fd, credentials:'same-origin'}).then(function(r){ return r.json(); }); }
		function ed(){ return window.wp && wp.data && wp.data.select('core/editor') ? wp.data : null; }
		$('ac-imp-go').addEventListener('click', function(){
			var url = (document.querySelector('[name="ac_website"]') || {}).value || '';
			if (!url) { alert('Inserisci prima il sito web.'); return; }
			$('ac-imp-spin').classList.add('is-active'); this.disabled = true; var btn = this;
			post('ac_artist_import', {url:url}).then(function(r){
				$('ac-imp-spin').classList.remove('is-active'); btn.disabled = false;
				if (!r.success) { alert(r.data || 'Errore'); return; }
				data = r.data; $('ac-imp-out').hidden = false;
				$('ac-imp-src').textContent = 'Da: ' + data.fonte + (data.ai ? ' · testo riscritto da Gemini, da controllare' : ' · testo copiato dal sito, da rivedere') + (data.nota ? ' · ' + data.nota : '');
				$('ac-imp-sum').textContent = data.riassunto || '—';
				$('ac-imp-bio').innerText = data.bio || '—';
				var box = $('ac-imp-imgs'); box.innerHTML = '';
				(data.images || []).forEach(function(src){
					var d = document.createElement('div'); d.style.margin = '8px 0';
					d.innerHTML = '<img style="max-width:100%;max-height:140px;display:block;margin-bottom:4px"><button type="button" class="button button-small">Usa questa foto</button>';
					d.querySelector('img').src = src;
					d.querySelector('button').addEventListener('click', function(){
						var b = this; b.disabled = true; b.textContent = 'Carico…';
						post('ac_artist_image', {img:src}).then(function(r){
							if (!r.success) { b.disabled = false; b.textContent = 'Usa questa foto'; alert(r.data || 'Errore'); return; }
							b.textContent = 'Foto impostata ✓';
							if (ed()) wp.data.dispatch('core/editor').editPost({featured_media: r.data.id});
						});
					});
					box.appendChild(d);
				});
			}).catch(function(){ $('ac-imp-spin').classList.remove('is-active'); btn.disabled = false; alert('Errore di connessione'); });
		});
		$('ac-imp-sum-use').addEventListener('click', function(){
			if (!data || !data.riassunto) return;
			if (ed()) wp.data.dispatch('core/editor').editPost({excerpt: data.riassunto});
			else { var ex = document.getElementById('excerpt'); if (ex) ex.value = data.riassunto; }
			this.textContent = 'Riassunto inserito ✓';
		});
		$('ac-imp-bio-use').addEventListener('click', function(){
			if (!data || !data.bio_html) return;
			if (ed()) {
				var cur = wp.data.select('core/editor').getEditedPostContent();
				if (cur && cur.trim() && !confirm('Il testo attuale verrà sostituito dalla biografia. Continuare?')) return;
				wp.data.dispatch('core/block-editor').resetBlocks(wp.blocks.parse(data.bio_html));
				wp.data.dispatch('core/editor').editPost({content: data.bio_html});
			} else { var c = document.getElementById('content'); if (c) c.value = data.bio_html; }
			this.textContent = 'Biografia inserita ✓ (salva per confermare)';
		});
	})();
	</script>
	<?php
}
