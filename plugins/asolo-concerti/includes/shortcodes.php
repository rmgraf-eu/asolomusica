<?php
/**
 * Shortcode per le pagine.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function ac_yes( $v ) {
	return in_array( strtolower( (string) $v ), array( 'si', 'sì', 'yes', '1', 'true', 'on' ), true );
}

/** Concerto di riferimento: id esplicito o pagina corrente. */
function ac_sc_concert( $atts ) {
	$id = ! empty( $atts['id'] ) ? absint( $atts['id'] ) : get_the_ID();
	return ( $id && AC_PT === get_post_type( $id ) ) ? ac_build( $id ) : null;
}

function ac_sc_wrap( $html, $class = '' ) {
	ac_enqueue_front();
	return '<div class="ac-sc ' . esc_attr( $class ) . '">' . $html . '</div>';
}

/* [concerti] */
add_shortcode( 'concerti', function ( $atts ) {
	$a = shortcode_atts( array(
		'rassegna'  => '',
		'stagione'  => '',
		'luogo'     => '',
		'anno'      => '',
		'artista'   => '',
		'limite'    => 0,
		'vista'     => 'griglia',
		'filtri'    => 'si',
		'mesi'      => 'si',
		'selettore' => 'si',
		'passati'   => 'no',
		'titolo'    => '',
		'occhiello' => '',
		'vuoto'     => 'Nessun concerto in programma.',
	), $atts, 'concerti' );

	$events = ac_get_concerts( array(
		'rassegna' => $a['rassegna'],
		'stagione' => $a['stagione'],
		'luogo'    => $a['luogo'],
		'anno'     => $a['anno'],
		'artista'  => (int) $a['artista'],
		'limit'    => (int) $a['limite'],
		'past'     => in_array( $a['passati'], array( 'si', 'solo' ), true ) ? $a['passati'] : 'no',
	) );
	$head = '';
	if ( $a['occhiello'] ) $head .= '<p class="eyebrow dark">' . esc_html( $a['occhiello'] ) . '</p>';
	if ( $a['titolo'] )    $head .= '<h2>' . esc_html( $a['titolo'] ) . '</h2>';
	ob_start();
	ac_render_browser( $events, array(
		'view'   => in_array( $a['vista'], array( 'elenco', 'list' ), true ) ? 'list' : 'grid',
		'toggle' => ac_yes( $a['selettore'] ),
		'months' => ac_yes( $a['mesi'] ),
		'chips'  => ac_yes( $a['filtri'] ),
		'empty'  => $a['vuoto'],
		'head'   => $head,
	) );
	return ac_sc_wrap( ob_get_clean(), 'ac-sc-concerti' );
} );

/* [prossimo_concerto] */
add_shortcode( 'prossimo_concerto', function ( $atts ) {
	$a  = shortcode_atts( array( 'rassegna' => '', 'etichetta' => 'Prossimo concerto', 'countdown' => 'si' ), $atts, 'prossimo_concerto' );
	$ev = ac_next_concert( $a['rassegna'] );
	if ( ! $ev ) return '';
	ob_start();
	ac_render_next( $ev, array( 'label' => $a['etichetta'], 'countdown' => ac_yes( $a['countdown'] ) ) );
	return ac_sc_wrap( ob_get_clean(), 'ac-sc-next' );
} );

/* [conto_alla_rovescia] */
add_shortcode( 'conto_alla_rovescia', function ( $atts ) {
	$a  = shortcode_atts( array( 'rassegna' => '', 'id' => 0 ), $atts, 'conto_alla_rovescia' );
	$ev = $a['id'] ? ac_build( absint( $a['id'] ) ) : ac_next_concert( $a['rassegna'] );
	if ( ! $ev || $ev['start'] < ac_now() ) return '';
	$html = '<div class="countdown ac-countdown" data-target="' . esc_attr( ac_iso( $ev['start'] ) ) . '">'
		. '<div><b data-cd="d">00</b><span>giorni</span></div><div><b data-cd="h">00</b><span>ore</span></div>'
		. '<div><b data-cd="m">00</b><span>min</span></div><div><b data-cd="s">00</b><span>sec</span></div></div>';
	return ac_sc_wrap( $html, 'ac-sc-countdown' );
} );

/* [concerto id=""] */
add_shortcode( 'concerto', function ( $atts ) {
	$a  = shortcode_atts( array( 'id' => 0, 'stile' => 'scheda' ), $atts, 'concerto' );
	$ev = ac_sc_concert( $a );
	if ( ! $ev ) return '';
	ob_start();
	if ( 'grande' === $a['stile'] ) {
		ac_render_next( $ev, array( 'label' => '', 'countdown' => $ev['start'] > ac_now() ) );
	} else {
		echo '<div class="events" data-view="grid">';
		ac_render_card( $ev );
		echo '</div>';
	}
	return ac_sc_wrap( ob_get_clean(), 'ac-sc-concerto' );
} );

/* [rassegne] */
add_shortcode( 'rassegne', function ( $atts ) {
	$a = shortcode_atts( array( 'solo_home' => 'no', 'limite' => 0 ), $atts, 'rassegne' );
	ob_start();
	ac_render_rassegne( ac_get_rassegne( ac_yes( $a['solo_home'] ), (int) $a['limite'] ) );
	return ac_sc_wrap( ob_get_clean(), 'ac-sc-rassegne' );
} );

/* [programma] */
add_shortcode( 'programma', function ( $atts ) {
	$a  = shortcode_atts( array( 'id' => 0, 'titolo' => 'Programma' ), $atts, 'programma' );
	$ev = ac_sc_concert( $a );
	if ( ! $ev ) return '';
	ob_start();
	ac_render_program( $ev, $a['titolo'] );
	return ac_sc_wrap( ob_get_clean(), 'ac-sc-programma' );
} );

/* [interpreti] */
add_shortcode( 'interpreti', function ( $atts ) {
	$a  = shortcode_atts( array( 'id' => 0, 'titolo' => 'Interpreti' ), $atts, 'interpreti' );
	$ev = ac_sc_concert( $a );
	if ( ! $ev ) return '';
	ob_start();
	ac_render_artists( $ev['artisti'], $a['titolo'] );
	return ac_sc_wrap( ob_get_clean(), 'ac-sc-interpreti' );
} );

/* [artisti] */
add_shortcode( 'artisti', function ( $atts ) {
	$a   = shortcode_atts( array( 'rassegna' => '', 'limite' => 0, 'titolo' => '' ), $atts, 'artisti' );
	$ids = array();
	if ( $a['rassegna'] ) {
		foreach ( ac_get_concerts( array( 'rassegna' => $a['rassegna'], 'past' => 'si' ) ) as $ev ) {
			foreach ( $ev['artisti'] as $ar ) $ids[ $ar['id'] ] = true;
		}
		if ( ! $ids ) return '';
	}
	$q = array( 'post_type' => AC_PT_ARTIST, 'numberposts' => $a['limite'] ? (int) $a['limite'] : -1, 'orderby' => 'title', 'order' => 'ASC' );
	if ( $ids ) $q['post__in'] = array_keys( $ids );
	$list = array_filter( array_map( 'ac_artist_data', get_posts( $q ) ) );
	ob_start();
	ac_render_artists( $list, $a['titolo'] );
	return ac_sc_wrap( ob_get_clean(), 'ac-sc-artisti' );
} );

/* [lista_attesa id=""] */
add_shortcode( 'lista_attesa', function ( $atts ) {
	$a  = shortcode_atts( array( 'id' => 0 ), $atts, 'lista_attesa' );
	$ev = ac_sc_concert( $a );
	if ( ! $ev || ! ac_opt( 'wl_enabled' ) || max( $ev['start'], $ev['end'] ) < ac_now() ) return '';
	ob_start();
	ac_render_waitlist_form( $ev, true );
	return ac_sc_wrap( ob_get_clean(), 'ac-sc-attesa' );
} );

/* [luoghi] */
add_shortcode( 'luoghi', function ( $atts ) {
	$a = shortcode_atts( array( 'id' => '' ), $atts, 'luoghi' );
	ob_start();
	ac_render_venues( $a['id'] ? array_map( 'absint', explode( ',', $a['id'] ) ) : array() );
	return ac_sc_wrap( ob_get_clean(), 'ac-sc-luoghi' );
} );

/* [luogo id=""] */
add_shortcode( 'luogo', function ( $atts ) {
	$a = shortcode_atts( array( 'id' => 0, 'mappa' => 'si' ), $atts, 'luogo' );
	$l = ac_luogo_data( absint( $a['id'] ) );
	if ( ! $l ) return '';
	ob_start();
	ac_render_venue( $l, ac_yes( $a['mappa'] ) );
	return ac_sc_wrap( ob_get_clean(), 'ac-sc-luogo' );
} );

/* [calendario_ics] */
add_shortcode( 'calendario_ics', function ( $atts ) {
	$a   = shortcode_atts( array( 'testo' => 'Iscriviti al calendario dei concerti', 'rassegna' => '' ), $atts, 'calendario_ics' );
	$url = add_query_arg( array_filter( array( 'ac_ics' => 'all', 'rassegna' => $a['rassegna'] ) ), home_url( '/' ) );
	$web = preg_replace( '#^https?://#', 'webcal://', $url );
	$html  = '<a class="btn btn-dark" href="' . esc_url( $web, array( 'webcal' ) ) . '">' . ac_icon( 'cal' ) . ' ' . esc_html( $a['testo'] ) . '</a>';
	$html .= ' <a class="link-arrow ac-ics-dl" href="' . esc_url( $url ) . '">oppure scarica il file .ics</a>';
	return ac_sc_wrap( $html, 'ac-sc-ics' );
} );
