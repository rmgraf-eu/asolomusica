<?php
/**
 * SEO dei concerti.
 * - Titolo e meta descrizione automatici (data, luogo, interpreti) quando non sono stati scritti a mano in Yoast.
 * - Funziona anche senza Yoast (stampa la meta descrizione da solo).
 * - Le proposte di Gemini (titolo SEO, descrizione, frase chiave) vengono salvate nei campi di Yoast.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function ac_seo_has_yoast() {
	return defined( 'WPSEO_VERSION' );
}

function ac_seo_trim( $s, $max ) {
	$s = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $s ) ) );
	if ( mb_strlen( $s ) <= $max ) return $s;
	$cut = mb_substr( $s, 0, $max - 1 );
	$sp  = mb_strrpos( $cut, ' ' );
	return rtrim( $sp > $max * 0.6 ? mb_substr( $cut, 0, $sp ) : $cut, ' ,.;:–-' ) . '…';
}

/** Nome di luogo leggibile (niente MAIUSCOLO). */
function ac_seo_place( $ev, $short = false ) {
	$l = ac_clean_text( $ev['luogo'] );
	if ( $short && ! empty( $ev['luogo_data']['citta'] ) ) $l = ac_clean_text( $ev['luogo_data']['citta'] );
	$letters = preg_replace( '/[^\p{L}]/u', '', $l );
	$upper   = preg_replace( '/[^\p{Lu}]/u', '', $l );
	if ( $letters && mb_strlen( $upper ) / mb_strlen( $letters ) > 0.7 ) {
		$l = mb_convert_case( mb_strtolower( $l ), MB_CASE_TITLE );
		$l = preg_replace_callback( "/['’](\\p{Ll})/u", function ( $m ) { return mb_substr( $m[0], 0, 1 ) . mb_strtoupper( $m[1] ); }, $l );
		$l = preg_replace_callback( '/\(([a-z]{2})\)/i', function ( $m ) { return '(' . strtoupper( $m[1] ) . ')'; }, $l ); // sigle provincia
		$l = preg_replace_callback( "/\b(Di|Del|Della|Dei|Degli|Delle|Dell'|De|E|Lo|La|Il)\b/u", function ( $m ) { return mb_strtolower( $m[1] ); }, $l );
		$l = ucfirst( $l );
	}
	return $l;
}

/** Breve data: "6 dicembre 2026". */
function ac_seo_date( $ev ) {
	return $ev['start'] ? ac_human_date( $ev['start'], false ) : '';
}

/** Descrizione automatica (max ~155 caratteri). */
function ac_seo_description( $ev ) {
	$ex = get_post_field( 'post_excerpt', $ev['id'] );
	if ( $ex ) return ac_seo_trim( $ex, 155 );
	$when  = $ev['start'] ? ucfirst( ac_human_date( $ev['start'] ) ) . ( $ev['ora'] ? ', ore ' . $ev['ora'] : '' ) : '';
	$where = ac_seo_place( $ev );
	$who   = array();
	foreach ( array_slice( $ev['artisti'], 0, 3 ) as $a ) {
		if ( false !== mb_stripos( $ev['titolo'], $a['nome'] ) ) continue;
		$who[] = $a['nome'] . ( $a['ruolo'] ? ' (' . $a['ruolo'] . ')' : '' );
	}
	$aut   = array();
	foreach ( $ev['programma'] as $r ) if ( ! empty( $r['titolo'] ) && ! empty( $r['autore'] ) ) $aut[ $r['autore'] ] = true;
	$parts = array( $ev['titolo'] . ( $ev['sotto'] ? ' — ' . $ev['sotto'] : '' ) . '.' );
	if ( $when || $where ) $parts[] = trim( $when . ( $where ? ', ' . $where : '' ), ', ' ) . '.';
	if ( $who ) $parts[] = implode( ', ', $who ) . '.';
	elseif ( $aut ) $parts[] = 'Musiche di ' . implode( ', ', array_slice( array_keys( $aut ), 0, 3 ) ) . '.';
	$parts[] = 'soldout' === $ev['stato'] ? 'Sold out: lista d\'attesa.' : 'Programma e biglietti.';
	return ac_seo_trim( ac_clean_text( implode( ' ', $parts ) ), 155 );
}

/** Titolo automatico: "Titolo – 6 dicembre 2026, Luogo | Sito". */
function ac_seo_title( $ev ) {
	$bits = array_filter( array( ac_seo_date( $ev ), ac_seo_place( $ev, true ) ) );
	$t    = ac_clean_text( $ev['titolo'] ) . ( $bits ? ' – ' . implode( ', ', $bits ) : '' );
	return ac_seo_trim( $t, 70 ) . ' | ' . get_bloginfo( 'name' );
}

/** Concerto corrente (solo pagine singole). */
function ac_seo_current() {
	static $ev = false;
	if ( false === $ev ) $ev = is_singular( AC_PT ) ? ac_build( get_queried_object_id() ) : null;
	return $ev;
}

/* ---------- Con Yoast: riempie solo ciò che non è stato scritto a mano ---------- */
add_filter( 'wpseo_metadesc', function ( $d ) {
	$ev = ac_seo_current();
	return ( $ev && '' === trim( (string) $d ) ) ? ac_seo_description( $ev ) : $d;
}, 20 );
foreach ( array( 'wpseo_opengraph_desc', 'wpseo_twitter_description' ) as $hook ) {
	add_filter( $hook, function ( $d ) {
		$ev = ac_seo_current();
		return ( $ev && '' === trim( (string) $d ) ) ? ac_seo_description( $ev ) : $d;
	}, 20 );
}
add_filter( 'wpseo_title', function ( $t ) {
	$ev = ac_seo_current();
	if ( ! $ev || get_post_meta( $ev['id'], '_yoast_wpseo_title', true ) ) return $t;
	return ac_seo_title( $ev );
}, 20 );

/* ---------- Senza Yoast ---------- */
add_filter( 'pre_get_document_title', function ( $t ) {
	if ( ac_seo_has_yoast() ) return $t;
	$ev = ac_seo_current();
	return $ev ? ac_seo_title( $ev ) : $t;
}, 20 );
add_action( 'wp_head', function () {
	if ( ac_seo_has_yoast() ) return;
	$ev = ac_seo_current();
	if ( ! $ev ) return;
	$d = ac_seo_description( $ev );
	echo '<meta name="description" content="' . esc_attr( $d ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $ev['titolo'] ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $d ) . '">' . "\n";
	echo '<meta property="og:type" content="website"><meta property="og:url" content="' . esc_url( $ev['url'] ) . '">' . "\n";
	if ( $ev['img'] ) echo '<meta property="og:image" content="' . esc_url( $ev['img'] ) . '">' . "\n";
}, 2 );

/** Scrive i campi SEO (Yoast) di un concerto; con $only_empty non sovrascrive. */
function ac_seo_save( $post_id, $title, $desc, $kw, $only_empty = true ) {
	$title = trim( (string) $title );
	if ( $title && false === strpos( $title, '%%' ) ) $title .= ' %%sep%% %%sitename%%';
	$map = array( '_yoast_wpseo_title' => $title, '_yoast_wpseo_metadesc' => $desc, '_yoast_wpseo_focuskw' => $kw );
	$done = array();
	foreach ( $map as $k => $v ) {
		$v = sanitize_text_field( (string) $v );
		if ( '' === $v ) continue;
		if ( $only_empty && get_post_meta( $post_id, $k, true ) ) continue;
		update_post_meta( $post_id, $k, $v );
		$done[] = $k;
	}
	return $done;
}

/* Campi SEO proposti da Gemini dentro la pagina di modifica (salvati dopo Yoast) */
add_action( 'wp_insert_post', function ( $post_id, $post ) {
	if ( AC_PT !== $post->post_type || ! isset( $_POST['ac_nonce'] ) ) return; // phpcs:ignore
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ac_nonce'] ) ), 'ac_save_concert' ) ) return;
	$p = wp_unslash( $_POST );
	if ( empty( $p['ac_seo_title'] ) && empty( $p['ac_seo_desc'] ) && empty( $p['ac_seo_kw'] ) ) return;
	ac_seo_save( $post_id, $p['ac_seo_title'] ?? '', $p['ac_seo_desc'] ?? '', $p['ac_seo_kw'] ?? '', false );
}, 99, 2 );
