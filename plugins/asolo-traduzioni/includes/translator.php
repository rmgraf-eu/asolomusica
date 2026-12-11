<?php
/**
 * DeepL e archivio delle traduzioni.
 * Ogni testo tradotto viene salvato (tabella at_strings): DeepL viene chiamato
 * una sola volta per testo, e le correzioni a mano non vengono mai sovrascritte.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function at_opt( $k, $def = '' ) {
	$o = get_option( 'at_settings', array() );
	return isset( $o[ $k ] ) && '' !== $o[ $k ] ? $o[ $k ] : $def;
}

function at_key() {
	return trim( (string) at_opt( 'key' ) );
}

function at_endpoint( $path ) {
	$free = ':fx' === substr( at_key(), -3 );
	return ( $free ? 'https://api-free.deepl.com' : 'https://api.deepl.com' ) . $path;
}

/** Termini da non tradurre (uno per riga nelle impostazioni). */
function at_terms() {
	$def  = "Asolo Musica\nVeneto Musica\nLo Squero\nIncontri Asolani\nArt Bonus\nCantantibus Organis\nTeatro Duse\nFondazione Giorgio Cini";
	$list = array_filter( array_map( 'trim', explode( "\n", (string) at_opt( 'terms', $def ) ) ) );
	usort( $list, function ( $a, $b ) { return strlen( $b ) - strlen( $a ); } );
	return $list;
}

function at_protect( $html ) {
	$terms = at_terms();
	if ( ! $terms ) return $html;
	$re = '/(?<!\p{L})(' . implode( '|', array_map( function ( $t ) { return preg_quote( $t, '/' ); }, $terms ) ) . ')(?!\p{L})/u';
	// Solo nel testo, non dentro i tag HTML.
	$parts = preg_split( '/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( $parts as $i => $part ) {
		if ( '' === $part || '<' === $part[0] ) continue;
		$parts[ $i ] = preg_replace( $re, '<span translate="no">$1</span>', $part );
	}
	return implode( '', $parts );
}

function at_unprotect( $html ) {
	return preg_replace( '#<span translate="no">(.*?)</span>#su', '$1', $html );
}

/* ---------- Limite mensile di caratteri ---------- */
function at_month_used() {
	$u = get_option( 'at_usage', array() );
	return ( isset( $u['ym'] ) && gmdate( 'Y-m' ) === $u['ym'] ) ? (int) $u['n'] : 0;
}
function at_month_add( $n ) {
	update_option( 'at_usage', array( 'ym' => gmdate( 'Y-m' ), 'n' => at_month_used() + (int) $n ), false );
}
function at_month_limit() {
	return (int) at_opt( 'limit', 450000 );
}

/**
 * Traduce un elenco di testi HTML con DeepL.
 * Restituisce un array con le stesse chiavi; i testi non tradotti restano assenti.
 */
function at_deepl( array $texts, &$error = '' ) {
	$key = at_key();
	if ( ! $key ) { $error = 'Chiave DeepL mancante.'; return array(); }
	$out   = array();
	$batch = array();
	$size  = 0;
	$flush = function () use ( &$batch, &$size, &$out, &$error, $key ) {
		if ( ! $batch ) return;
		$chars = array_sum( array_map( 'mb_strlen', $batch ) );
		if ( at_month_used() + $chars > at_month_limit() ) { $error = 'Raggiunto il limite mensile di caratteri.'; $batch = array(); $size = 0; return; }
		$res = wp_remote_post( at_endpoint( '/v2/translate' ), array(
			'timeout' => 30,
			'headers' => array( 'Authorization' => 'DeepL-Auth-Key ' . $key, 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( array(
				'text'                => array_values( array_map( 'at_protect', $batch ) ),
				'source_lang'         => 'IT',
				'target_lang'         => AT_TARGET,
				'tag_handling'        => 'html',
				'preserve_formatting' => true,
				'formality'           => 'prefer_more',
			) ),
		) );
		$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
		if ( 200 !== $code ) {
			$error = is_wp_error( $res ) ? $res->get_error_message() : ( 456 === $code ? 'Quota DeepL esaurita per questo mese.' : ( 403 === $code ? 'Chiave DeepL non valida.' : 'Errore DeepL ' . $code . '.' ) );
		} else {
			$body = json_decode( wp_remote_retrieve_body( $res ), true );
			$keys = array_keys( $batch );
			foreach ( (array) ( $body['translations'] ?? array() ) as $i => $t ) {
				if ( isset( $keys[ $i ] ) ) $out[ $keys[ $i ] ] = at_unprotect( (string) $t['text'] );
			}
			at_month_add( $chars );
		}
		$batch = array();
		$size  = 0;
	};
	foreach ( $texts as $k => $t ) {
		$len = strlen( $t );
		if ( count( $batch ) >= 45 || $size + $len > 60000 ) $flush();
		$batch[ $k ] = $t;
		$size       += $len;
	}
	$flush();
	return $out;
}

/** Hash con cui ogni testo è salvato. */
function at_hash( $src ) {
	return md5( AT_TARGET . '|' . $src );
}

/**
 * Traduzioni per un elenco di testi: prima dall'archivio, poi (se consentito) da DeepL.
 * $texts: array hash => testo. Restituisce hash => traduzione.
 */
function at_translate_many( array $texts, $allow_api = true ) {
	global $wpdb;
	if ( ! $texts ) return array();
	$t     = $wpdb->prefix . 'at_strings';
	$found = array();
	foreach ( array_chunk( array_keys( $texts ), 400 ) as $chunk ) {
		$in   = implode( ',', array_fill( 0, count( $chunk ), '%s' ) );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT hash, tr FROM {$t} WHERE hash IN ({$in})", $chunk ) ); // phpcs:ignore
		foreach ( $rows as $r ) $found[ $r->hash ] = $r->tr;
	}
	$missing = array_diff_key( $texts, $found );
	if ( $missing && $allow_api && at_key() ) {
		$err = '';
		$new = at_deepl( $missing, $err );
		$now = current_time( 'mysql' );
		foreach ( $new as $h => $tr ) {
			$wpdb->replace( $t, array( 'hash' => $h, 'lang' => AT_TARGET, 'src' => $missing[ $h ], 'tr' => $tr, 'edited' => 0, 'hits' => 0, 'updated' => $now ) );
			$found[ $h ] = $tr;
		}
		if ( $err ) update_option( 'at_last_error', array( 'time' => $now, 'msg' => $err ), false );
	}
	return $found;
}
