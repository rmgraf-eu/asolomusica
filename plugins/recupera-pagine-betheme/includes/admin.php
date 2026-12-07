<?php
/**
 * Strumenti → Recupera pagine BeTheme.
 *
 * Con BeTheme (Muffin Builder / BeBuilder) il contenuto delle pagine non sta nel
 * normale editor ma nel campo nascosto "mfn-page-items". Cambiando tema quel
 * contenuto non viene più mostrato, ma è ancora nel database.
 * Questo strumento lo legge, lo trasforma in HTML semplice e, su richiesta,
 * lo scrive nel contenuto della pagina. Il contenuto precedente viene salvato
 * e si può ripristinare con "Annulla". Il campo originale non viene mai toccato.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'RP_MFN_KEY', 'mfn-page-items' );

add_action( 'admin_menu', function () {
	add_management_page( 'Recupera pagine BeTheme', 'Recupera pagine BeTheme', 'manage_options', 'rp-mfn', 'rp_mfn_page' );
} );

/* =========================================================
 * Lettura dei dati del builder
 * ========================================================= */

/** Restituisce la struttura del builder come array (o array vuoto). */
function rp_mfn_data( $post_id ) {
	$raw = get_post_meta( $post_id, RP_MFN_KEY, true );
	if ( is_array( $raw ) ) return $raw;
	if ( ! is_string( $raw ) || '' === trim( $raw ) ) return array();
	$raw = trim( $raw );
	// Formato "codificato" (base64 di un array serializzato), predefinito nelle versioni recenti.
	if ( preg_match( '/^[A-Za-z0-9+\/=\r\n]+$/', $raw ) ) {
		$dec = base64_decode( $raw, true );
		if ( false !== $dec ) {
			$un = @unserialize( $dec, array( 'allowed_classes' => false ) ); // phpcs:ignore
			if ( is_array( $un ) ) return $un;
		}
	}
	if ( is_serialized( $raw ) ) {
		$un = @unserialize( $raw, array( 'allowed_classes' => false ) ); // phpcs:ignore
		if ( is_array( $un ) ) return $un;
	}
	$js = json_decode( $raw, true );
	return is_array( $js ) ? $js : array();
}

/** ID di tutti i contenuti che hanno dati del builder. */
function rp_mfn_post_ids() {
	global $wpdb;
	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare(
		"SELECT DISTINCT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
		 WHERE m.meta_key = %s AND m.meta_value <> '' AND p.post_type NOT IN ('revision','nav_menu_item')
		 AND p.post_status IN ('publish','draft','future','pending','private')
		 ORDER BY p.post_type, p.post_title",
		RP_MFN_KEY
	) ) );
}

/** Campi di un elemento (le versioni vecchie usano "fields", BeBuilder a volte "attr"). */
function rp_mfn_fields( $item ) {
	if ( isset( $item['fields'] ) && is_array( $item['fields'] ) ) return $item['fields'];
	if ( isset( $item['attr'] ) && is_array( $item['attr'] ) ) return $item['attr'];
	return array();
}

function rp_mfn_f( $f, $keys ) {
	foreach ( (array) $keys as $k ) {
		if ( isset( $f[ $k ] ) && is_string( $f[ $k ] ) && '' !== trim( $f[ $k ] ) ) return trim( $f[ $k ] );
	}
	return '';
}

/** Testo libero dell'editor: aggiunge i paragrafi solo se mancano. */
function rp_mfn_text( $html ) {
	$html = trim( (string) $html );
	if ( '' === $html ) return '';
	if ( ! preg_match( '/<(p|div|h[1-6]|ul|ol|table|figure|blockquote|iframe)\b/i', $html ) ) $html = wpautop( $html );
	return $html . "\n";
}

/* =========================================================
 * Conversione in HTML
 * ========================================================= */

/** Larghezza di una colonna ("1/3", "one-third"…) in percentuale. */
function rp_mfn_width( $size ) {
	$size = is_string( $size ) ? strtolower( trim( $size ) ) : '';
	if ( preg_match( '#^(\d+)\s*/\s*(\d+)$#', $size, $m ) && (int) $m[2] > 0 ) return min( 100, round( 100 * $m[1] / $m[2], 2 ) );
	$map = array( 'one' => 100, 'one-second' => 50, 'one-third' => 33.33, 'two-third' => 66.66, 'one-fourth' => 25, 'three-fourth' => 75, 'one-fifth' => 20, 'two-fifth' => 40, 'three-fifth' => 60, 'four-fifth' => 80, 'one-sixth' => 16.66, 'five-sixth' => 83.33 );
	return isset( $map[ $size ] ) ? $map[ $size ] : 100;
}

/** Converte l'intera struttura. $log raccoglie gli elementi non convertiti. */
function rp_mfn_convert( $data, &$log = array() ) {
	$out = '';
	foreach ( (array) $data as $section ) {
		if ( ! is_array( $section ) ) continue;
		$sattr = isset( $section['attr'] ) && is_array( $section['attr'] ) ? $section['attr'] : array();
		if ( ! empty( $sattr['hide'] ) || ( isset( $sattr['visibility'] ) && 'hide' === $sattr['visibility'] ) ) continue;
		$html = '';
		if ( ! empty( $section['wraps'] ) && is_array( $section['wraps'] ) ) {
			$html = rp_mfn_wraps( $section['wraps'], $log );
		} elseif ( ! empty( $section['items'] ) && is_array( $section['items'] ) ) {
			$html = rp_mfn_items( $section['items'], $log );
		}
		if ( '' !== trim( $html ) ) $out .= "<div class=\"am-mfn-section\">\n" . $html . "</div>\n\n";
	}
	return $out;
}

/** Gruppo di "wrap" (colonne): affiancati se più stretti dell'intera riga. */
function rp_mfn_wraps( $wraps, &$log ) {
	$cols = array();
	foreach ( $wraps as $w ) {
		if ( ! is_array( $w ) ) continue;
		$inner = '';
		if ( ! empty( $w['items'] ) && is_array( $w['items'] ) ) $inner .= rp_mfn_items( $w['items'], $log );
		if ( ! empty( $w['wraps'] ) && is_array( $w['wraps'] ) ) $inner .= rp_mfn_wraps( $w['wraps'], $log );
		if ( '' === trim( $inner ) ) continue;
		$cols[] = array( 'w' => rp_mfn_width( isset( $w['size'] ) ? $w['size'] : '' ), 'html' => $inner );
	}
	return rp_mfn_row( $cols );
}

function rp_mfn_row( $cols ) {
	if ( ! $cols ) return '';
	if ( 1 === count( $cols ) ) return $cols[0]['html'];
	$all_full = ! array_filter( $cols, function ( $c ) { return $c['w'] < 100; } );
	if ( $all_full ) return implode( '', wp_list_pluck( $cols, 'html' ) );
	$o = "<div class=\"am-mfn-row\" style=\"display:flex;flex-wrap:wrap;gap:2rem;\">\n";
	foreach ( $cols as $c ) {
		$basis = max( 0, $c['w'] - 4 );
		$o .= '<div class="am-mfn-col" style="flex:1 1 ' . esc_attr( $basis ) . '%;min-width:260px;">' . "\n" . $c['html'] . "</div>\n";
	}
	return $o . "</div>\n";
}

/** Elementi in sequenza; nelle versioni vecchie ogni elemento ha la sua larghezza. */
function rp_mfn_items( $items, &$log ) {
	$cols = array();
	foreach ( $items as $it ) {
		if ( ! is_array( $it ) ) continue;
		if ( ! empty( $it['wraps'] ) && is_array( $it['wraps'] ) ) { $h = rp_mfn_wraps( $it['wraps'], $log ); }
		elseif ( isset( $it['type'] ) && 'wrap' === $it['type'] && ! empty( $it['items'] ) ) { $h = rp_mfn_items( $it['items'], $log ); }
		else { $h = rp_mfn_item( $it, $log ); }
		if ( '' === trim( $h ) ) continue;
		$cols[] = array( 'w' => rp_mfn_width( isset( $it['size'] ) ? $it['size'] : '' ), 'html' => $h );
	}
	// Raggruppa in righe le colonne affiancate (somma fino al 100%).
	$out = ''; $row = array(); $sum = 0;
	foreach ( $cols as $c ) {
		if ( $c['w'] >= 100 ) { $out .= rp_mfn_row( $row ) . $c['html']; $row = array(); $sum = 0; continue; }
		if ( $sum + $c['w'] > 100.5 ) { $out .= rp_mfn_row( $row ); $row = array(); $sum = 0; }
		$row[] = $c; $sum += $c['w'];
	}
	return $out . rp_mfn_row( $row );
}

function rp_mfn_link( $f ) {
	return esc_url( rp_mfn_f( $f, array( 'link', 'url', 'href', 'button_link' ) ) );
}

function rp_mfn_img( $f ) {
	$src = rp_mfn_f( $f, array( 'src', 'image', 'img', 'background', 'photo' ) );
	if ( '' === $src || ! preg_match( '#^(https?:)?//|^/#', $src ) ) return '';
	$alt = rp_mfn_f( $f, array( 'alt', 'title' ) );
	return '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( wp_strip_all_tags( $alt ) ) . '" loading="lazy" />';
}

function rp_mfn_heading( $title, $tag = 'h3' ) {
	if ( '' === $title ) return '';
	$tag = preg_match( '/^h[1-6]$/', $tag ) ? $tag : 'h3';
	return "<{$tag}>" . wp_kses_post( $title ) . "</{$tag}>\n";
}

/** Un singolo elemento del builder. */
function rp_mfn_item( $it, &$log ) {
	$type = isset( $it['type'] ) ? sanitize_key( $it['type'] ) : '';
	$f    = rp_mfn_fields( $it );
	$title   = rp_mfn_f( $f, array( 'title', 'heading' ) );
	$content = rp_mfn_f( $f, array( 'content', 'text', 'desc', 'description' ) );
	$link    = rp_mfn_link( $f );
	$tag     = rp_mfn_f( $f, array( 'header_tag', 'title_tag', 'tag' ) );

	switch ( $type ) {
		case 'placeholder':
		case 'spacer':
			return '';

		case 'column':
		case 'visual':
		case 'content':
		case 'code':
			return rp_mfn_heading( $title, $tag ? $tag : 'h3' ) . rp_mfn_text( $content );

		case 'heading':
		case 'fancy_heading':
			return rp_mfn_heading( $title, $tag ? $tag : 'h2' ) . rp_mfn_text( $content );

		case 'image':
			$img = rp_mfn_img( $f );
			if ( ! $img ) return '';
			if ( $link ) $img = '<a href="' . $link . '">' . $img . '</a>';
			$cap = rp_mfn_f( $f, array( 'caption' ) );
			return '<figure class="am-mfn-image">' . $img . ( $cap ? '<figcaption>' . wp_kses_post( $cap ) . '</figcaption>' : '' ) . "</figure>\n";

		case 'button':
			$label = $title ? $title : 'Scopri di più';
			if ( ! $link ) return '<p>' . esc_html( $label ) . "</p>\n";
			$tgt = rp_mfn_f( $f, array( 'target' ) );
			return '<p><a class="button am-btn" href="' . $link . '"' . ( $tgt && '0' !== $tgt ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( wp_strip_all_tags( $label ) ) . "</a></p>\n";

		case 'divider':
			return "<hr />\n";

		case 'blockquote':
		case 'quote':
			$author = rp_mfn_f( $f, array( 'author' ) );
			return '<blockquote>' . rp_mfn_text( $content ) . ( $author ? '<cite>' . esc_html( $author ) . '</cite>' : '' ) . "</blockquote>\n";

		case 'accordion':
		case 'faq':
		case 'tabs':
			$o = rp_mfn_heading( $title, 'h2' );
			$tabs = isset( $f['tabs'] ) && is_array( $f['tabs'] ) ? $f['tabs'] : array();
			foreach ( $tabs as $t ) {
				if ( ! is_array( $t ) ) continue;
				$o .= rp_mfn_heading( isset( $t['title'] ) ? (string) $t['title'] : '', 'h3' ) . rp_mfn_text( isset( $t['content'] ) ? $t['content'] : '' );
			}
			return $o;

		case 'list':
		case 'feature_list':
			if ( isset( $f['tabs'] ) && is_array( $f['tabs'] ) ) {
				$o = rp_mfn_heading( $title ) . "<ul>\n";
				foreach ( $f['tabs'] as $t ) if ( is_array( $t ) && ! empty( $t['title'] ) ) $o .= '<li>' . wp_kses_post( $t['title'] ) . "</li>\n";
				return $o . "</ul>\n";
			}
			break;

		case 'video':
			$v = rp_mfn_f( $f, array( 'video', 'vimeo', 'mp4' ) );
			if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $v ) ) $v = 'https://www.youtube.com/watch?v=' . $v;
			elseif ( preg_match( '/^\d+$/', $v ) ) $v = 'https://vimeo.com/' . $v;
			return $v ? "\n" . esc_url( $v ) . "\n\n" : '';

		case 'slider':
		case 'slider_plugin':
		case 'blog':
		case 'blog_slider':
		case 'blog_news':
		case 'portfolio':
		case 'portfolio_grid':
		case 'portfolio_slider':
		case 'map':
		case 'map_basic':
		case 'shop':
		case 'shop_slider':
		case 'clients':
		case 'clients_slider':
		case 'testimonials':
		case 'testimonials_list':
		case 'sidebar_widget':
		case 'countdown':
		case 'gallery':
			$log[] = $type . ( $title ? ' («' . wp_strip_all_tags( $title ) . '»)' : '' );
			$extra = rp_mfn_f( $f, array( 'slider', 'ids', 'category' ) );
			return '<!-- Elemento BeTheme non convertito: ' . esc_html( $type ) . ( $extra ? ' ' . esc_html( $extra ) : '' ) . " -->\n";
	}

	// Elementi "a riquadro" (icon box, call to action, photo box…) e tutti gli altri: immagine, titolo, testo, link.
	$o = '';
	$img = rp_mfn_img( $f );
	if ( $img ) $o .= '<figure class="am-mfn-image">' . ( $link ? '<a href="' . $link . '">' . $img . '</a>' : $img ) . "</figure>\n";
	$o .= rp_mfn_heading( $title );
	$o .= rp_mfn_text( $content );
	if ( $link ) {
		$label = rp_mfn_f( $f, array( 'button_title', 'link_title', 'button' ) );
		$o .= '<p><a class="am-link" href="' . $link . '">' . esc_html( $label ? wp_strip_all_tags( $label ) : 'Scopri di più' ) . "</a></p>\n";
	}
	if ( '' === trim( $o ) ) {
		$log[] = $type ? $type : 'elemento senza tipo';
		return '';
	}
	if ( $type && ! in_array( $type, array( 'icon_box', 'call_to_action', 'photo_box', 'feature_box', 'info_box', 'story_box', 'article_box', 'promo_box', 'zoom_box', 'flat_box', 'hover_box', 'trailer_box', 'offer', 'offer_thumb', 'chart', 'counter', 'how_it_works', 'pricing_item', 'contact_box', 'opening_hours', 'our_team', 'our_team_list', 'quick_fact', 'list' ), true ) ) {
		$log[] = $type . ' (convertito in forma semplice)';
	}
	return $o;
}

/** Shortcode presenti nel testo convertito che il sito attuale non sa mostrare. */
function rp_mfn_unknown_shortcodes( $html ) {
	if ( ! preg_match_all( '/\[([a-zA-Z0-9_-]+)[\s\]\/]/', $html, $m ) ) return array();
	$tags = array_unique( $m[1] );
	return array_values( array_filter( $tags, function ( $t ) { return ! shortcode_exists( $t ); } ) );
}

/* =========================================================
 * Azioni
 * ========================================================= */
function rp_mfn_recover( $post_id ) {
	$data = rp_mfn_data( $post_id );
	if ( ! $data ) return false;
	$log  = array();
	$html = trim( rp_mfn_convert( $data, $log ) );
	if ( '' === $html ) return false;
	$p = get_post( $post_id );
	if ( ! metadata_exists( 'post', $post_id, '_rp_mfn_backup' ) ) {
		update_post_meta( $post_id, '_rp_mfn_backup', wp_slash( $p->post_content ) );
	}
	$r = wp_update_post( wp_slash( array( 'ID' => $post_id, 'post_content' => $html ) ), true );
	if ( is_wp_error( $r ) ) return false;
	update_post_meta( $post_id, '_rp_mfn_recovered', current_time( 'mysql' ) );
	return true;
}

function rp_mfn_undo( $post_id ) {
	if ( ! metadata_exists( 'post', $post_id, '_rp_mfn_backup' ) ) return false;
	$old = get_post_meta( $post_id, '_rp_mfn_backup', true );
	wp_update_post( wp_slash( array( 'ID' => $post_id, 'post_content' => $old ) ) );
	delete_post_meta( $post_id, '_rp_mfn_backup' );
	delete_post_meta( $post_id, '_rp_mfn_recovered' );
	return true;
}

add_action( 'admin_post_rp_mfn', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Permesso negato.' );
	check_admin_referer( 'rp_mfn' );
	$do  = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
	$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$n   = 0;
	@set_time_limit( 300 ); // phpcs:ignore
	if ( 'recover' === $do && $id ) {
		$n = rp_mfn_recover( $id ) ? 1 : 0;
	} elseif ( 'undo' === $do && $id ) {
		$n = rp_mfn_undo( $id ) ? 1 : 0;
	} elseif ( 'recover_empty' === $do ) {
		foreach ( rp_mfn_post_ids() as $pid ) {
			if ( get_post_meta( $pid, '_rp_mfn_recovered', true ) ) continue;
			if ( '' !== trim( wp_strip_all_tags( get_post_field( 'post_content', $pid ) ) ) ) continue;
			if ( rp_mfn_recover( $pid ) ) $n++;
		}
	}
	wp_safe_redirect( admin_url( 'tools.php?page=rp-mfn&done=' . $n . '&what=' . $do ) );
	exit;
} );

/* Esporta la struttura grezza (per controllare una pagina che non si converte bene). */
add_action( 'admin_post_rp_mfn_export', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Permesso negato.' );
	check_admin_referer( 'rp_mfn_export' );
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="betheme-pagina-' . $id . '.json"' );
	echo wp_json_encode( array( 'id' => $id, 'title' => get_the_title( $id ), 'items' => rp_mfn_data( $id ) ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	exit;
} );

/* =========================================================
 * Pagina
 * ========================================================= */
function rp_mfn_button( $do, $label, $id = 0, $primary = false, $confirm = '' ) {
	$o  = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
	$o .= wp_nonce_field( 'rp_mfn', '_wpnonce', true, false );
	$o .= '<input type="hidden" name="action" value="rp_mfn"><input type="hidden" name="do" value="' . esc_attr( $do ) . '"><input type="hidden" name="id" value="' . (int) $id . '">';
	$o .= '<button class="button' . ( $primary ? ' button-primary' : '' ) . '"' . ( $confirm ? ' onclick="return confirm(\'' . esc_js( $confirm ) . '\');"' : '' ) . '>' . esc_html( $label ) . '</button></form> ';
	return $o;
}

function rp_mfn_page() {
	$preview = isset( $_GET['preview'] ) ? absint( $_GET['preview'] ) : 0; // phpcs:ignore
	echo '<div class="wrap"><h1>Recupera pagine BeTheme</h1>';

	if ( isset( $_GET['done'] ) ) { // phpcs:ignore
		$what = isset( $_GET['what'] ) ? sanitize_key( $_GET['what'] ) : ''; // phpcs:ignore
		$msg  = 'undo' === $what ? 'Contenuto precedente ripristinato.' : 'Pagine recuperate: ' . (int) $_GET['done'] . '.'; // phpcs:ignore
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
	}

	if ( $preview ) {
		$log  = array();
		$html = rp_mfn_convert( rp_mfn_data( $preview ), $log );
		$sc   = rp_mfn_unknown_shortcodes( $html );
		echo '<p><a href="' . esc_url( admin_url( 'tools.php?page=rp-mfn' ) ) . '">← Torna all\'elenco</a></p>';
		echo '<h2>Anteprima: ' . esc_html( get_the_title( $preview ) ) . '</h2>';
		echo '<p>' . rp_mfn_button( 'recover', 'Recupera questa pagina', $preview, true, 'Scrivere questo contenuto nella pagina? Il contenuto attuale viene salvato e si può ripristinare.' ); // phpcs:ignore
		echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rp_mfn_export&id=' . $preview ), 'rp_mfn_export' ) ) . '">Scarica la struttura (JSON)</a></p>';
		if ( $log ) echo '<div class="notice notice-warning inline"><p><strong>Da rifare a mano o da controllare:</strong> ' . esc_html( implode( ', ', array_unique( $log ) ) ) . '</p></div>';
		if ( $sc ) echo '<div class="notice notice-warning inline"><p><strong>Shortcode che il sito attuale non mostra:</strong> [' . esc_html( implode( '], [', $sc ) ) . ']</p></div>';
		echo '<div style="background:#fff;border:1px solid #ccd0d4;padding:24px;max-width:1100px;margin-top:12px">' . do_shortcode( wp_kses_post( $html ) ) . '</div>';
		echo '<h3>HTML che verrà scritto</h3><textarea readonly style="width:100%;max-width:1100px;height:260px;font-family:monospace">' . esc_textarea( $html ) . '</textarea>';
		echo '</div>';
		return;
	}

	$ids = rp_mfn_post_ids();
	echo '<p>Con BeTheme il contenuto delle pagine era salvato nel campo del builder, che il nuovo tema non legge. Il contenuto <strong>non è perso</strong>: qui puoi vederlo in anteprima e copiarlo nel contenuto normale della pagina. Il contenuto precedente viene conservato e ogni pagina ha il suo "Annulla". I dati originali di BeTheme non vengono modificati.</p>';
	if ( ! $ids ) {
		echo '<p><em>Nessuna pagina con contenuto BeTheme trovata.</em></p></div>';
		return;
	}
	echo '<p>' . rp_mfn_button( 'recover_empty', 'Recupera tutte le pagine rimaste vuote', 0, true, 'Recuperare tutte le pagine che oggi non hanno contenuto?' ) . '</p>'; // phpcs:ignore
	echo '<table class="widefat striped"><thead><tr><th>Titolo</th><th>Tipo</th><th>Contenuto attuale</th><th>Stato</th><th>Azioni</th></tr></thead><tbody>';
	foreach ( $ids as $id ) {
		$p     = get_post( $id );
		$len   = strlen( trim( wp_strip_all_tags( $p->post_content ) ) );
		$rec   = get_post_meta( $id, '_rp_mfn_recovered', true );
		$pt    = get_post_type_object( $p->post_type );
		echo '<tr><td><strong>' . esc_html( $p->post_title ? $p->post_title : '(senza titolo)' ) . '</strong><br><a href="' . esc_url( get_permalink( $id ) ) . '" target="_blank">Vedi</a> · <a href="' . esc_url( get_edit_post_link( $id ) ) . '">Modifica</a></td>';
		echo '<td>' . esc_html( $pt ? $pt->labels->singular_name : $p->post_type ) . '</td>';
		echo '<td>' . ( $len ? (int) $len . ' caratteri' : '<span style="color:#b32d2e">vuoto</span>' ) . '</td>';
		echo '<td>' . ( $rec ? 'Recuperata il ' . esc_html( mysql2date( 'j/n/Y H:i', $rec ) ) : '—' ) . '</td><td>';
		echo '<a class="button" href="' . esc_url( admin_url( 'tools.php?page=rp-mfn&preview=' . $id ) ) . '">Anteprima</a> ';
		echo $rec ? rp_mfn_button( 'undo', 'Annulla', $id, false, 'Ripristinare il contenuto che la pagina aveva prima del recupero?' ) : rp_mfn_button( 'recover', 'Recupera', $id, false, 'Scrivere il contenuto BeTheme in questa pagina?' ); // phpcs:ignore
		echo '</td></tr>';
	}
	echo '</tbody></table></div>';
}
