<?php
/**
 * Indirizzi /en/: il prefisso viene tolto prima che WordPress legga la richiesta,
 * così ogni pagina esistente risponde anche in inglese.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$GLOBALS['at_is_en']   = false;
$GLOBALS['at_orig_uri'] = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/'; // phpcs:ignore

( function () {
	if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) return;
	$uri  = $GLOBALS['at_orig_uri'];
	$base = rtrim( (string) wp_parse_url( get_option( 'home' ), PHP_URL_PATH ), '/' ); // sito in sottocartella
	$rest = substr( $uri, strlen( $base ) );
	if ( preg_match( '#^/' . AT_LANG . '(/|\?|$)#', $rest ) ) {
		$GLOBALS['at_is_en'] = true;
		$new = $base . substr( $rest, strlen( '/' . AT_LANG ) );
		if ( '' === $new || '?' === $new[0] ) $new = $base . '/' . ltrim( $new, '/' );
		$_SERVER['REQUEST_URI'] = $new;
	}
} )();

function at_is_en() {
	return ! empty( $GLOBALS['at_is_en'] );
}

/** Indirizzo nella lingua indicata ('it' o 'en'). */
function at_url( $url, $lang ) {
	$home = untrailingslashit( get_option( 'home' ) );
	if ( 0 !== strpos( $url, $home ) ) return $url;
	$path = substr( $url, strlen( $home ) );
	$path = preg_replace( '#^/' . AT_LANG . '(?=/|\?|$)#', '', $path );
	if ( '' === $path ) $path = '/';
	return 'en' === $lang ? $home . '/' . AT_LANG . ( '/' === $path[0] ? $path : '/' . $path ) : $home . $path;
}

/** Indirizzo completo della pagina attuale in italiano. */
function at_current_it_url() {
	$home = untrailingslashit( get_option( 'home' ) );
	$base = (string) wp_parse_url( $home, PHP_URL_PATH );
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/'; // phpcs:ignore
	$scheme_host = preg_replace( '#(https?://[^/]+).*#', '$1', $home );
	return $scheme_host . $uri;
}

if ( at_is_en() ) {
	// Tutti i link generati da WordPress restano in inglese.
	add_filter( 'home_url', function ( $url, $path ) {
		if ( is_admin() ) return $url;
		if ( preg_match( '#^/?(wp-json|wp-admin|wp-login|wp-content|wp-includes|xmlrpc|feed)#', (string) $path ) ) return $url;
		return at_url( $url, 'en' );
	}, 20, 2 );
	add_filter( 'redirect_canonical', '__return_false' );
	add_filter( 'locale', function () { return 'en_GB'; } );
	add_filter( 'language_attributes', function ( $out ) { return preg_replace( '/lang="[^"]*"/', 'lang="en-GB"', $out ); } );
}

/* Collegamenti hreflang nell'intestazione */
add_action( 'wp_head', function () {
	if ( is_404() || is_search() ) return;
	$it = at_current_it_url();
	printf( "<link rel=\"alternate\" hreflang=\"it\" href=\"%s\" />\n", esc_url( $it ) );
	printf( "<link rel=\"alternate\" hreflang=\"en\" href=\"%s\" />\n", esc_url( at_url( $it, 'en' ) ) );
	printf( "<link rel=\"alternate\" hreflang=\"x-default\" href=\"%s\" />\n", esc_url( $it ) );
}, 2 );

/** Selettore IT / EN (usato dal tema). */
function at_switcher( $class = 'lang' ) {
	$it = at_current_it_url();
	$en = at_url( $it, 'en' );
	$is = at_is_en();
	return sprintf(
		'<span class="%1$s notranslate" translate="no" data-at-keep="1"><a href="%2$s" hreflang="it" lang="it"%3$s>IT</a> / <a href="%4$s" hreflang="en" lang="en"%5$s>EN</a></span>',
		esc_attr( $class ),
		esc_url( $it ),
		$is ? '' : ' aria-current="true" class="is-active"',
		esc_url( $en ),
		$is ? ' aria-current="true" class="is-active"' : ''
	);
}
add_shortcode( 'selettore_lingua', function () { return at_switcher(); } );
