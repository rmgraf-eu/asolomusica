<?php
/**
 * Sito pubblico: stili e script, calendario .ics, dati strutturati per Google,
 * reindirizzamento dei vecchi link EventON, template di riserva.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* =========================================================
 * Asset
 * ========================================================= */
function ac_enqueue_front() {
	if ( wp_style_is( 'ac-front', 'enqueued' ) ) return;
	wp_enqueue_style( 'ac-front', AC_URL . 'assets/front.css', array(), AC_VERSION );
	if ( 'asolomusica' !== get_template() ) {
		// Senza il tema Asolo Musica servono anche gli stili base delle schede
		wp_enqueue_style( 'ac-standalone', AC_URL . 'assets/standalone.css', array( 'ac-front' ), AC_VERSION );
	}
	wp_enqueue_script( 'ac-front', AC_URL . 'assets/front.js', array(), AC_VERSION, true );
	wp_localize_script( 'ac-front', 'ACF', array(
		'tz'    => wp_timezone_string(),
		'host'  => wp_parse_url( home_url(), PHP_URL_HOST ),
		'toast' => 'Evento scaricato: apri il file per salvarlo nel tuo calendario',
	) );
}
add_action( 'wp_enqueue_scripts', 'ac_enqueue_front', 20 );

/* =========================================================
 * Calendario .ics  (?ac_ics=ID  oppure  ?ac_ics=all[&rassegna=slug])
 * ========================================================= */
function ac_ics_escape( $s ) {
	$s = wp_strip_all_tags( (string) $s );
	return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\;', '\,', '\n', '\n' ), $s );
}

function ac_ics_event( $ev ) {
	$tz    = wp_timezone_string();
	$dur   = max( 1, (int) ac_opt( 'default_duration' ) ) * 3600;
	$end   = $ev['end'] > $ev['start'] ? $ev['end'] : $ev['start'] + $dur;
	$lines = array( 'BEGIN:VEVENT', 'UID:concerto-' . $ev['id'] . '@' . wp_parse_url( home_url(), PHP_URL_HOST ), 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ) );
	if ( $ev['allday'] ) {
		$lines[] = 'DTSTART;VALUE=DATE:' . gmdate( 'Ymd', $ev['start'] );
		$lines[] = 'DTEND;VALUE=DATE:' . gmdate( 'Ymd', $end + DAY_IN_SECONDS );
	} else {
		$lines[] = 'DTSTART;TZID=' . $tz . ':' . gmdate( 'Ymd\THis', $ev['start'] );
		$lines[] = 'DTEND;TZID=' . $tz . ':' . gmdate( 'Ymd\THis', $end );
	}
	$lines[] = 'SUMMARY:' . ac_ics_escape( $ev['titolo'] . ( $ev['sotto'] ? ' — ' . $ev['sotto'] : '' ) );
	if ( $ev['luogo'] ) $lines[] = 'LOCATION:' . ac_ics_escape( $ev['luogo'] . ( $ev['indirizzo'] ? ', ' . $ev['indirizzo'] : '' ) );
	$lines[] = 'DESCRIPTION:' . ac_ics_escape( $ev['rnome'] . "\n" . $ev['url'] );
	$lines[] = 'URL:' . $ev['url'];
	if ( 'annullato' === $ev['stato'] ) $lines[] = 'STATUS:CANCELLED';
	$lines[] = 'END:VEVENT';
	return implode( "\r\n", $lines );
}

add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['ac_ics'] ) ) return; // phpcs:ignore
	$what = sanitize_key( wp_unslash( $_GET['ac_ics'] ) ); // phpcs:ignore
	if ( 'all' === $what ) {
		$events = ac_get_concerts( array( 'rassegna' => isset( $_GET['rassegna'] ) ? sanitize_title( wp_unslash( $_GET['rassegna'] ) ) : '' ) ); // phpcs:ignore
		$name   = 'concerti';
	} else {
		$ev = ac_build( absint( $what ) );
		if ( ! $ev || 'publish' !== get_post_status( $ev['id'] ) ) return;
		$events = array( $ev );
		$name   = sanitize_title( $ev['titolo'] );
	}
	$out = array( 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//' . ac_ics_escape( get_bloginfo( 'name' ) ) . '//Asolo Concerti//IT', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:' . ac_ics_escape( get_bloginfo( 'name' ) . ' — Concerti' ), 'X-WR-TIMEZONE:' . wp_timezone_string() );
	foreach ( $events as $ev ) $out[] = ac_ics_event( $ev );
	$out[] = 'END:VCALENDAR';
	nocache_headers();
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: inline; filename=' . $name . '.ics' );
	echo implode( "\r\n", $out ); // phpcs:ignore
	exit;
}, 1 );

/* =========================================================
 * Dati strutturati (Google: eventi nei risultati di ricerca)
 * ========================================================= */
add_action( 'wp_head', function () {
	if ( ! is_singular( AC_PT ) ) return;
	$ev = ac_build( get_queried_object_id() );
	if ( ! $ev || ! $ev['start'] ) return;
	$status = array( 'annullato' => 'EventCancelled', 'rinviato' => 'EventPostponed' );
	$data   = array(
		'@context'            => 'https://schema.org',
		'@type'               => 'MusicEvent',
		'name'                => $ev['titolo'] . ( $ev['sotto'] ? ' — ' . $ev['sotto'] : '' ),
		'startDate'           => ac_iso( $ev['start'] ),
		'endDate'             => ac_iso( max( $ev['end'], $ev['start'] ) ),
		'eventStatus'         => 'https://schema.org/' . ( $status[ $ev['stato'] ] ?? 'EventScheduled' ),
		'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
		'url'                 => $ev['url'],
		'organizer'           => array( '@type' => 'Organization', 'name' => ac_opt( 'organizer' ), 'url' => home_url( '/' ) ),
	);
	if ( $ev['img'] ) $data['image'] = array( $ev['img'] );
	$desc = get_the_excerpt( $ev['id'] );
	if ( $desc ) $data['description'] = wp_strip_all_tags( $desc );
	if ( $ev['luogo'] ) {
		$data['location'] = array( '@type' => 'Place', 'name' => $ev['luogo'], 'address' => $ev['indirizzo'] ? $ev['indirizzo'] : $ev['luogo'] );
	}
	if ( $ev['artisti'] ) {
		$data['performer'] = array_map( function ( $a ) { return array( '@type' => 'Person', 'name' => $a['nome'] ); }, $ev['artisti'] );
	}
	if ( $ev['ticket'] ) {
		$avail = array( 'soldout' => 'SoldOut', 'pochi' => 'LimitedAvailability' );
		$data['offers'] = array( '@type' => 'Offer', 'url' => $ev['ticket'], 'availability' => 'https://schema.org/' . ( $avail[ $ev['stato'] ] ?? 'InStock' ) );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
} );

/* =========================================================
 * Vecchi link EventON -> nuovi concerti
 * ========================================================= */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) return;
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore
	$legacy = trim( (string) ac_opt( 'legacy_slug' ), '/' );
	$parts  = explode( '/', $path );
	if ( count( $parts ) < 2 ) return;
	global $wpdb;
	$slug = sanitize_title( $parts[1] );
	if ( $legacy && $parts[0] === $legacy ) {
		$id = $wpdb->get_var( $wpdb->prepare( "SELECT pm.post_id FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_ac_evo_slug' AND pm.meta_value = %s AND p.post_status = 'publish' ORDER BY pm.post_id LIMIT 1", $slug ) );
		if ( $id ) { wp_safe_redirect( get_permalink( $id ), 301 ); exit; }
	} elseif ( 'event-type' === $parts[0] ) {
		$t = get_term_by( 'slug', $slug, AC_TAX_RASSEGNA );
		if ( $t ) { wp_safe_redirect( get_term_link( $t ), 301 ); exit; }
	} elseif ( 'event-location' === $parts[0] ) {
		$t = get_term_by( 'slug', $slug, AC_TAX_LUOGO );
		if ( $t ) { wp_safe_redirect( get_term_link( $t ), 301 ); exit; }
	}
} );

/* =========================================================
 * Template di riserva (se il tema non ha i suoi)
 * ========================================================= */
add_filter( 'template_include', function ( $tpl ) {
	$map = array();
	if ( is_singular( AC_PT ) )                 $map = array( 'single-' . AC_PT . '.php', 'single.php' );
	elseif ( is_singular( AC_PT_ARTIST ) )      $map = array( 'single-' . AC_PT_ARTIST . '.php', 'artist.php' );
	elseif ( is_post_type_archive( AC_PT ) )    $map = array( 'archive-' . AC_PT . '.php', 'archive.php' );
	elseif ( is_post_type_archive( AC_PT_ARTIST ) ) $map = array( 'archive-' . AC_PT_ARTIST . '.php', 'artists.php' );
	elseif ( is_tax( array( AC_TAX_RASSEGNA, AC_TAX_LUOGO, AC_TAX_STAGIONE ) ) ) {
		$tax = get_queried_object()->taxonomy;
		$map = array( 'taxonomy-' . $tax . '.php', 'archive.php' );
	}
	if ( ! $map ) return $tpl;
	$theme = locate_template( $map[0] );
	if ( $theme ) return $theme;
	$own = AC_DIR . 'templates/' . $map[1];
	return file_exists( $own ) ? $own : $tpl;
}, 50 );
