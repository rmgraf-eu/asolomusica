<?php
/**
 * Funzioni di supporto
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Mappa chiave => default (con {uploads} risolto). */
function am_defaults() {
	static $d = null;
	if ( null !== $d ) return $d;
	$d       = array();
	$uploads = trailingslashit( content_url( 'uploads' ) );
	foreach ( am_config() as $section ) {
		foreach ( $section['fields'] as $key => $f ) {
			$def = isset( $f['default'] ) ? $f['default'] : '';
			if ( is_string( $def ) ) $def = str_replace( '{uploads}', $uploads, $def );
			$d[ $key ] = $def;
		}
	}
	return $d;
}

/** Legge un'opzione del tema. */
function am_mod( $key ) {
	$d   = am_defaults();
	$def = array_key_exists( $key, $d ) ? $d[ $key ] : '';
	$val = get_theme_mod( 'am_' . $key, $def );
	if ( is_string( $val ) ) $val = str_replace( '{uploads}', trailingslashit( content_url( 'uploads' ) ), $val );
	return $val;
}

/** HTML ammesso nei campi "richtext". */
function am_kses( $s ) {
	return wp_kses( (string) $s, array(
		'em'     => array(),
		'i'      => array(),
		'strong' => array(),
		'b'      => array(),
		'br'     => array(),
		'span'   => array( 'class' => array() ),
		'a'      => array( 'href' => array(), 'target' => array(), 'rel' => array() ),
	) );
}

/** Risolve un link: "#ancora" punta alla home quando non siamo in home. */
function am_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) return '';
	if ( 0 === strpos( $url, '#' ) && ! is_front_page() ) return home_url( '/' ) . $url;
	return $url;
}

/** Stampa un pulsante solo se ha testo. */
function am_button( $text, $url, $class = 'btn btn-gold', $extra = '' ) {
	if ( '' === trim( (string) $text ) ) return;
	$href = am_url( $url );
	if ( '' === $href ) $href = '#';
	$target = ( 0 === strpos( $href, 'http' ) && false === strpos( $href, home_url() ) ) ? ' target="_blank" rel="noopener"' : '';
	printf( '<a href="%s" class="%s"%s%s>%s</a>', esc_url( $href ), esc_attr( $class ), $target, $extra, esc_html( $text ) );
}

/** URL del logo. */
function am_logo_url() {
	$id = get_theme_mod( 'custom_logo' );
	if ( $id ) {
		$src = wp_get_attachment_image_url( $id, 'full' );
		if ( $src ) return $src;
	}
	return am_mod( 'logo_url' );
}

/** Icone SVG (stessa serie del mockup). */
function am_icon( $n ) {
	$p = array(
		'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'pin'   => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'note'  => '<path d="M9 18V5l11-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="17" cy="16" r="3"/>',
		'cal'   => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M12 13v5M9.5 15.5h5"/>',
		'grid'  => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
		'list'  => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
		'fb'    => '<path d="M14 9h3V5h-3a4 4 0 0 0-4 4v2H8v4h2v6h4v-6h3l1-4h-4V9z"/>',
		'ig'    => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".5"/>',
		'yt'    => '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="M10 9l5 3-5 3z"/>',
		'sp'    => '<circle cx="12" cy="12" r="9"/><path d="M7.5 9.5c3-1 6.5-.7 9 .8M8 12.6c2.5-.7 5.2-.4 7.3.8M8.6 15.5c2-.5 3.9-.3 5.6.6"/>',
		'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
		'search'=> '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
		'ticket'=> '<path d="M3 8a2 2 0 0 0 2-2h14a2 2 0 0 0 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 0-2 2H5a2 2 0 0 0-2-2v-2a2 2 0 0 0 0-4z"/><path d="M14 6v12" stroke-dasharray="2 2"/>',
	);
	return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( isset( $p[ $n ] ) ? $p[ $n ] : '' ) . '</svg>';
}

/** Nomi italiani di mesi e giorni (indipendenti dalla lingua del sito). */
function am_months( $short = false ) {
	return $short
		? array( '', 'Gen', 'Feb', 'Mar', 'Apr', 'Mag', 'Giu', 'Lug', 'Ago', 'Set', 'Ott', 'Nov', 'Dic' )
		: array( '', 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre' );
}
function am_days() {
	return array( 'domenica', 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato' );
}

/** Colore leggibile (bianco/nero) sopra un colore di sfondo. */
function am_contrast( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	if ( 6 !== strlen( $hex ) ) return '#ffffff';
	$r = hexdec( substr( $hex, 0, 2 ) );
	$g = hexdec( substr( $hex, 2, 2 ) );
	$b = hexdec( substr( $hex, 4, 2 ) );
	return ( ( $r * 299 + $g * 587 + $b * 114 ) / 1000 ) > 150 ? '#15171d' : '#ffffff';
}

/** Hex -> "r,g,b" per usarlo in rgba(). */
function am_rgb( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	if ( 6 !== strlen( $hex ) ) return '0,0,0';
	return hexdec( substr( $hex, 0, 2 ) ) . ',' . hexdec( substr( $hex, 2, 2 ) ) . ',' . hexdec( substr( $hex, 4, 2 ) );
}

/** Testata scura delle pagine interne. */
function am_page_hero( $title, $eyebrow = '', $sub = '', $image = '', $accent = '' ) {
	if ( '' === $image ) $image = am_mod( 'inner_bg' );
	$style = $accent ? ' style="--accent:' . esc_attr( $accent ) . '"' : '';
	echo '<section class="page-hero"' . $style . '>';
	if ( $image ) echo '<div class="page-hero-bg" style="background-image:url(\'' . esc_url( $image ) . '\')"></div>';
	echo '<div class="page-hero-veil"></div><div class="wrap page-hero-inner">';
	if ( $eyebrow ) echo '<p class="eyebrow">' . wp_kses_post( $eyebrow ) . '</p>';
	echo '<h1>' . am_kses( $title ) . '</h1>';
	if ( $sub ) echo '<p class="page-hero-sub">' . wp_kses_post( $sub ) . '</p>';
	echo '</div></section>';
}

/** Categoria principale di un articolo. */
function am_news_tag( $p ) {
	$c = get_the_category( $p->ID );
	return $c ? $c[0]->name : 'News';
}

/** Data "Mese AAAA" in italiano. */
function am_news_date( $p ) {
	$m = am_months();
	return ucfirst( $m[ (int) get_the_date( 'n', $p ) ] ) . ' ' . get_the_date( 'Y', $p );
}

/** Immagine della testata: in evidenza (se attivo) o predefinita. */
function am_hero_image_for( $post_id = 0 ) {
	if ( $post_id && am_mod( 'inner_featured' ) && has_post_thumbnail( $post_id ) ) {
		return get_the_post_thumbnail_url( $post_id, 'full' );
	}
	return am_mod( 'inner_bg' );
}
