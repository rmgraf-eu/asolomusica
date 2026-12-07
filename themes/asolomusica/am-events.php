<?php
/**
 * Collegamento con EventON: eventi, rassegne (categorie event_type), luoghi.
 * EventON salva gli orari come "ora locale" in formato Unix (evcal_srow / evcal_erow),
 * quindi qui si lavora con gmdate() e con un "adesso" locale.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'AM_EV_PT', 'ajde_events' );
define( 'AM_EV_TAX', 'event_type' );

/** Il plugin "Asolo Concerti" è attivo? Se sì, è la fonte dei dati. */
function am_ac() {
	// Finché EventON è attivo e l'importazione non è stata fatta, il sito continua a mostrare EventON
	return function_exists( 'ac_get_concerts' ) && ( ! post_type_exists( AM_EV_PT ) || get_option( 'ac_imported' ) );
}

function am_events_available() {
	return am_ac() || post_type_exists( AM_EV_PT );
}

/** Link alla pagina con tutti i concerti. */
function am_events_archive_url() {
	if ( am_ac() ) return ac_archive_url();
	return post_type_exists( AM_EV_PT ) ? get_post_type_archive_link( AM_EV_PT ) : '';
}

/** "Adesso" nello stesso formato di EventON (ora locale come Unix). */
function am_local_now() {
	$tz = wp_timezone();
	$dt = new DateTime( 'now', $tz );
	return time() + $tz->getOffset( $dt );
}

/** Da "ora locale Unix" a ISO 8601 con fuso reale (per conto alla rovescia). */
function am_iso( $local_ts ) {
	try {
		$dt = new DateTime( gmdate( 'Y-m-d H:i:s', (int) $local_ts ), wp_timezone() );
		return $dt->format( 'c' );
	} catch ( Exception $e ) {
		return gmdate( 'c', (int) $local_ts );
	}
}

/* =========================================================
 * Rassegne
 * ========================================================= */

function am_rassegna_data( $term ) {
	if ( ! $term || is_wp_error( $term ) ) return null;
	if ( am_ac() && AC_TAX_RASSEGNA === $term->taxonomy ) return ac_rassegna_data( $term );
	$id     = $term->term_id;
	$colore = sanitize_hex_color( get_term_meta( $id, 'am_colore', true ) );
	$img_id = (int) get_term_meta( $id, 'am_img', true );
	$testo  = get_term_meta( $id, 'am_testo', true );
	$url    = get_term_meta( $id, 'am_url', true );
	$link   = get_term_link( $term );
	return array(
		'id'     => $id,
		'key'    => $term->slug,
		'nome'   => $term->name,
		'breve'  => ( $b = get_term_meta( $id, 'am_breve', true ) ) ? $b : $term->name,
		'colore' => $colore ? $colore : '',
		'img'    => $img_id ? wp_get_attachment_image_url( $img_id, 'am-wide' ) : '',
		'testo'  => $testo ? $testo : wp_strip_all_tags( $term->description ),
		'meta'   => get_term_meta( $id, 'am_meta', true ),
		'url'    => $url ? $url : ( is_wp_error( $link ) ? '' : $link ),
		'home'   => '1' === (string) get_term_meta( $id, 'am_home', true ),
		'order'  => (int) get_term_meta( $id, 'am_order', true ),
		'count'  => (int) $term->count,
	);
}

/** Tutte le rassegne ordinate; $home_only = solo quelle segnate "in home" (se nessuna è segnata, tutte). */
function am_get_rassegne( $home_only = false, $max = 0 ) {
	if ( am_ac() ) return ac_get_rassegne( $home_only, $max );
	if ( ! taxonomy_exists( AM_EV_TAX ) ) return array();
	$terms = get_terms( array( 'taxonomy' => AM_EV_TAX, 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) || ! $terms ) return array();
	$all = array();
	foreach ( $terms as $t ) $all[] = am_rassegna_data( $t );
	usort( $all, function ( $a, $b ) {
		if ( $a['order'] === $b['order'] ) return strcasecmp( $a['nome'], $b['nome'] );
		return $a['order'] <=> $b['order'];
	} );
	if ( $home_only ) {
		$flagged = array_values( array_filter( $all, function ( $r ) { return $r['home']; } ) );
		if ( $flagged ) $all = $flagged;
	}
	if ( $max > 0 ) $all = array_slice( $all, 0, $max );
	return $all;
}

/* =========================================================
 * Eventi
 * ========================================================= */

function am_status_labels() {
	if ( am_ac() ) return ac_statuses();
	return array(
		'disponibile' => am_mod( 'lbl_disponibile' ),
		'pochi'       => am_mod( 'lbl_pochi' ),
		'soldout'     => am_mod( 'lbl_soldout' ),
		'gratuito'    => am_mod( 'lbl_gratuito' ),
		'annullato'   => am_mod( 'lbl_annullato' ),
	);
}

/** Link alla singola ripetizione di un evento ricorrente (formato EventON). */
function am_event_link( $post_id, $ri = 0 ) {
	$link = get_permalink( $post_id );
	if ( $ri > 0 && $link ) {
		if ( get_option( 'permalink_structure' ) ) {
			$link = trailingslashit( $link ) . 'var/ri-' . (int) $ri . '/';
		} else {
			$link = add_query_arg( 'ri', (int) $ri, $link );
		}
	}
	return $link;
}

/** Ripetizione richiesta nella pagina del singolo evento. */
function am_current_ri() {
	$var = get_query_var( 'var' );
	if ( $var && preg_match( '/ri-(\d+)/', $var, $m ) ) return (int) $m[1];
	if ( isset( $_GET['ri'] ) ) return absint( $_GET['ri'] );
	return 0;
}

/** Costruisce i dati di un'occorrenza. */
function am_build_event( $post, $start, $end, $ri = 0 ) {
	$id     = $post->ID;
	$start  = (int) $start;
	$end    = $end ? (int) $end : $start;
	$allday = 'yes' === get_post_meta( $id, 'evcal_allday', true );
	$days   = am_days();

	// Rassegna
	$rassegna = null;
	$terms    = taxonomy_exists( AM_EV_TAX ) ? get_the_terms( $id, AM_EV_TAX ) : false;
	if ( $terms && ! is_wp_error( $terms ) ) {
		usort( $terms, function ( $a, $b ) { return $a->parent <=> $b->parent; } );
		$rassegna = am_rassegna_data( $terms[0] );
	}
	$colore = $rassegna && $rassegna['colore'] ? $rassegna['colore'] : '';
	if ( ! $colore && am_mod( 'ev_use_evo_color' ) ) {
		$ec = get_post_meta( $id, 'evcal_event_color', true );
		if ( $ec ) $colore = sanitize_hex_color( '#' . ltrim( $ec, '#' ) );
	}
	if ( ! $colore ) $colore = am_mod( 'ev_fallback_color' );

	// Luogo
	$luogo = '';
	$indirizzo = '';
	$loc = taxonomy_exists( 'event_location' ) ? get_the_terms( $id, 'event_location' ) : false;
	if ( $loc && ! is_wp_error( $loc ) ) {
		$luogo = $loc[0]->name;
		if ( function_exists( 'evo_get_term_meta' ) ) {
			$indirizzo = (string) evo_get_term_meta( 'event_location', $loc[0]->term_id, 'location_address', true );
		}
		if ( ! $indirizzo ) $indirizzo = (string) get_term_meta( $loc[0]->term_id, 'location_address', true );
	}
	if ( ! $luogo ) $luogo = (string) get_post_meta( $id, 'am_luogo', true );

	// Stato e biglietti
	$stato = (string) get_post_meta( $id, 'am_stato', true );
	if ( '' === $stato ) {
		$evo_status = get_post_meta( $id, '_status', true );
		$stato = ( 'cancelled' === $evo_status ) ? 'annullato' : (string) am_mod( 'ev_default_status' );
	}
	$ticket = (string) get_post_meta( $id, 'am_ticket_url', true );
	if ( ! $ticket ) $ticket = (string) get_post_meta( $id, 'evcal_lmlink', true );
	$ticket_label = (string) get_post_meta( $id, 'am_ticket_label', true );

	$sub = (string) get_post_meta( $id, 'evcal_subtitle', true );

	return array(
		'id'        => $id,
		'ri'        => (int) $ri,
		'titolo'    => get_the_title( $post ),
		'sotto'     => $sub,
		'start'     => $start,
		'end'       => $end,
		'allday'    => $allday,
		'ora'       => $allday ? '' : gmdate( 'H:i', $start ),
		'g'         => (int) gmdate( 'j', $start ),
		'm'         => (int) gmdate( 'n', $start ),
		'y'         => (int) gmdate( 'Y', $start ),
		'dow'       => $days[ (int) gmdate( 'w', $start ) ],
		'mkey'      => gmdate( 'Y-m', $start ),
		'rassegna'  => $rassegna,
		'rkey'      => $rassegna ? $rassegna['key'] : '_none',
		'rnome'     => $rassegna ? $rassegna['nome'] : am_mod( 'ev_fallback_name' ),
		'colore'    => $colore,
		'luogo'     => $luogo,
		'indirizzo' => $indirizzo,
		'stato'     => $stato,
		'ticket'    => $ticket,
		'ticket_l'  => $ticket_label,
		'url'       => am_event_link( $id, $ri ),
		'img'       => has_post_thumbnail( $id ) ? get_the_post_thumbnail_url( $id, 'am-card' ) : '',
	);
}

/**
 * Prossimi eventi (occorrenze ordinate).
 * $args: limit, rassegna (slug), exclude (post id), include_past (bool)
 */
function am_get_events( $args = array() ) {
	$args = wp_parse_args( $args, array( 'limit' => 0, 'rassegna' => '', 'exclude' => 0, 'include_past' => false ) );
	if ( am_ac() ) {
		return ac_get_concerts( array(
			'limit'    => (int) $args['limit'],
			'rassegna' => $args['rassegna'],
			'exclude'  => (int) $args['exclude'],
			'past'     => $args['include_past'] ? 'si' : 'no',
		) );
	}
	if ( ! post_type_exists( AM_EV_PT ) ) return array();

	static $cache = array();
	$ck = md5( serialize( array( $args['rassegna'], $args['include_past'] ) ) );

	if ( ! isset( $cache[ $ck ] ) ) {
		$now = am_local_now();
		$q   = array(
			'post_type'        => AM_EV_PT,
			'post_status'      => 'publish',
			'posts_per_page'   => 400,
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'orderby'          => 'meta_value_num',
			'meta_key'         => 'evcal_srow',
			'order'            => 'ASC',
		);
		if ( ! $args['include_past'] ) {
			$q['meta_query'] = array(
				'relation' => 'OR',
				array( 'key' => 'evcal_erow', 'value' => $now, 'compare' => '>=', 'type' => 'NUMERIC' ),
				array( 'key' => 'evcal_srow', 'value' => $now, 'compare' => '>=', 'type' => 'NUMERIC' ),
				array( 'key' => 'evcal_repeat', 'value' => 'yes' ),
			);
		}
		if ( $args['rassegna'] && taxonomy_exists( AM_EV_TAX ) ) {
			$q['tax_query'] = array( array( 'taxonomy' => AM_EV_TAX, 'field' => 'slug', 'terms' => $args['rassegna'] ) );
		}
		$posts = get_posts( $q );
		$list  = array();
		foreach ( $posts as $p ) {
			if ( 'yes' === get_post_meta( $p->ID, 'evo_exclude_ev', true ) ) continue;
			$repeat = get_post_meta( $p->ID, 'evcal_repeat', true );
			$ints   = get_post_meta( $p->ID, 'repeat_intervals', true );
			if ( 'yes' === $repeat && is_array( $ints ) && $ints ) {
				foreach ( $ints as $ri => $pair ) {
					if ( ! is_array( $pair ) || ! isset( $pair[0] ) ) continue;
					$s = (int) $pair[0];
					$e = isset( $pair[1] ) ? (int) $pair[1] : $s;
					if ( ! $args['include_past'] && max( $s, $e ) < $now ) continue;
					$list[] = am_build_event( $p, $s, $e, (int) $ri );
				}
			} else {
				$s = (int) get_post_meta( $p->ID, 'evcal_srow', true );
				$e = (int) get_post_meta( $p->ID, 'evcal_erow', true );
				if ( ! $s ) continue;
				if ( ! $args['include_past'] && max( $s, $e ) < $now ) continue;
				$list[] = am_build_event( $p, $s, $e ? $e : $s, 0 );
			}
		}
		usort( $list, function ( $a, $b ) { return $a['start'] <=> $b['start']; } );
		$cache[ $ck ] = $list;
	}

	$list = $cache[ $ck ];
	if ( $args['exclude'] ) {
		$ex   = (int) $args['exclude'];
		$list = array_values( array_filter( $list, function ( $e ) use ( $ex ) { return $e['id'] !== $ex; } ) );
	}
	if ( $args['limit'] > 0 ) $list = array_slice( $list, 0, (int) $args['limit'] );
	return $list;
}

/** Prossimo concerto che non è ancora iniziato. */
function am_next_event() {
	if ( am_ac() ) return ac_next_concert();
	$now = am_local_now();
	foreach ( am_get_events() as $ev ) {
		if ( $ev['start'] >= $now && 'annullato' !== $ev['stato'] ) return $ev;
	}
	return null;
}

/** Mesi presenti in una lista di eventi. */
function am_events_months( $events ) {
	$out = array();
	foreach ( $events as $ev ) {
		if ( ! isset( $out[ $ev['mkey'] ] ) ) $out[ $ev['mkey'] ] = array( 'm' => $ev['m'], 'y' => $ev['y'], 'n' => 0 );
		$out[ $ev['mkey'] ]['n']++;
	}
	return $out;
}

/** Rassegne presenti in una lista di eventi (per i filtri). */
function am_events_rassegne( $events ) {
	$out = array();
	foreach ( $events as $ev ) {
		if ( ! isset( $out[ $ev['rkey'] ] ) ) {
			$out[ $ev['rkey'] ] = array(
				'nome'   => $ev['rassegna'] ? $ev['rassegna']['breve'] : $ev['rnome'],
				'colore' => $ev['colore'],
			);
		}
	}
	return $out;
}

/** Attributi data-* per il file .ics. */
function am_ics_attrs( $ev ) {
	if ( am_ac() ) return ac_ics_attrs( $ev );
	$dur = max( 1, (int) am_mod( 'ev_duration' ) ) * 3600;
	$end = ( $ev['end'] > $ev['start'] ) ? $ev['end'] : $ev['start'] + $dur;
	$title = $ev['titolo'] . ( $ev['sotto'] ? ' — ' . $ev['sotto'] : '' );
	$loc   = trim( $ev['luogo'] . ( $ev['indirizzo'] ? ', ' . $ev['indirizzo'] : '' ), ', ' );
	return sprintf(
		' data-ics-title="%s" data-ics-start="%s" data-ics-end="%s" data-ics-allday="%s" data-ics-loc="%s" data-ics-desc="%s" data-ics-url="%s"',
		esc_attr( $title ),
		esc_attr( gmdate( 'Ymd\THis', $ev['start'] ) ),
		esc_attr( gmdate( 'Ymd\THis', $end ) ),
		$ev['allday'] ? '1' : '0',
		esc_attr( $loc ),
		esc_attr( $ev['rnome'] . ' — ' . am_mod( 'brand_name' ) ),
		esc_url( $ev['url'] )
	);
}

/** Pulsante principale di un evento. */
function am_event_button( $ev, $class = 'btn btn-dark btn-sm' ) {
	if ( am_ac() ) { ac_event_button( $ev, $class ); return; }
	if ( 'annullato' === $ev['stato'] ) {
		am_button( am_mod( 'btn_info' ), $ev['url'], 'btn btn-line btn-sm' );
		return;
	}
	if ( 'soldout' === $ev['stato'] ) {
		$wl = am_mod( 'btn_waitlist_url' );
		am_button( am_mod( 'btn_waitlist' ), $wl ? $wl : $ev['url'], 'btn btn-line btn-sm' );
		return;
	}
	if ( $ev['ticket'] ) {
		am_button( $ev['ticket_l'] ? $ev['ticket_l'] : am_mod( 'btn_tickets' ), $ev['ticket'], $class );
	} else {
		am_button( am_mod( 'btn_info' ), $ev['url'], $class );
	}
}

/** Scheda evento (griglia/elenco). */
function am_event_card( $ev ) {
	if ( am_ac() ) { ac_render_card( $ev ); return; }
	$labels = am_status_labels();
	$mb     = am_months( true );
	?>
	<article class="event reveal<?php echo 'annullato' === $ev['stato'] ? ' is-cancelled' : ''; ?>" data-rassegna="<?php echo esc_attr( $ev['rkey'] ); ?>" data-month="<?php echo esc_attr( $ev['mkey'] ); ?>" style="--accent: <?php echo esc_attr( $ev['colore'] ); ?>">
		<div class="event-date">
			<span class="dow"><?php echo esc_html( mb_substr( $ev['dow'], 0, 3 ) ); ?></span>
			<span class="day"><?php echo (int) $ev['g']; ?></span>
			<span class="mon"><?php echo esc_html( $mb[ $ev['m'] ] . ' ' . $ev['y'] ); ?></span>
		</div>
		<div class="event-body">
			<p class="event-rassegna"><i></i><?php echo esc_html( $ev['rnome'] ); ?></p>
			<h3><a href="<?php echo esc_url( $ev['url'] ); ?>"><?php echo esc_html( $ev['titolo'] ); ?></a></h3>
			<?php if ( $ev['sotto'] ) : ?><p class="event-sub"><?php echo esc_html( $ev['sotto'] ); ?></p><?php endif; ?>
			<ul class="event-meta">
				<?php if ( $ev['ora'] ) : ?><li><?php echo am_icon( 'clock' ); ?> Ore <?php echo esc_html( $ev['ora'] ); ?></li><?php endif; ?>
				<?php if ( $ev['luogo'] ) : ?><li><?php echo am_icon( 'pin' ); ?> <?php echo esc_html( $ev['luogo'] ); ?></li><?php endif; ?>
			</ul>
		</div>
		<div class="event-actions">
			<?php if ( $ev['stato'] && isset( $labels[ $ev['stato'] ] ) && $labels[ $ev['stato'] ] ) : ?>
				<span class="status status-<?php echo esc_attr( $ev['stato'] ); ?>"><?php echo esc_html( $labels[ $ev['stato'] ] ); ?></span>
			<?php else : ?>
				<span class="status"></span>
			<?php endif; ?>
			<?php am_event_button( $ev ); ?>
			<?php if ( 'annullato' !== $ev['stato'] ) : ?>
			<button type="button" class="icon-btn js-ics" title="<?php echo esc_attr( am_mod( 'ics_label' ) ); ?>" aria-label="<?php echo esc_attr( am_mod( 'ics_label' ) ); ?>"<?php echo am_ics_attrs( $ev ); ?>><?php echo am_icon( 'cal' ); ?></button>
			<?php endif; ?>
		</div>
	</article>
	<?php
}

/** Calendario completo con filtri (home, archivio, rassegna). */
function am_events_browser( $events, $opts = array() ) {
	$o = wp_parse_args( $opts, array(
		'view'    => am_mod( 'cal_view' ),
		'toggle'  => am_mod( 'cal_toggle' ),
		'months'  => am_mod( 'cal_months' ),
		'chips'   => am_mod( 'cal_chips' ),
		'empty'   => am_mod( 'cal_empty' ),
		'head'    => '',
	) );
	$mesi = am_months();
	?>
	<div class="events-browser">
		<?php if ( $o['head'] || $o['toggle'] ) : ?>
		<div class="section-head reveal">
			<div><?php echo $o['head']; // già sanificato dal chiamante ?></div>
			<?php if ( $o['toggle'] && $events ) : ?>
			<div class="view-toggle" role="group" aria-label="Vista">
				<button type="button" class="<?php echo 'list' !== $o['view'] ? 'is-active' : ''; ?>" data-view="grid"><?php echo am_icon( 'grid' ); ?> Griglia</button>
				<button type="button" class="<?php echo 'list' === $o['view'] ? 'is-active' : ''; ?>" data-view="list"><?php echo am_icon( 'list' ); ?> Elenco</button>
			</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<?php if ( $events && $o['months'] ) : $mc = am_events_months( $events ); if ( count( $mc ) > 1 ) : ?>
		<div class="months reveal" role="group" aria-label="Filtra per mese">
			<button type="button" class="month is-active" data-month="all"><span>Tutti</span><small><?php echo count( $events ); ?> <?php echo 1 === count( $events ) ? 'evento' : 'eventi'; ?></small></button>
			<?php foreach ( $mc as $key => $m ) : ?>
			<button type="button" class="month" data-month="<?php echo esc_attr( $key ); ?>">
				<span><?php echo esc_html( ucfirst( $mesi[ $m['m'] ] ) ); ?></span>
				<small><?php echo (int) $m['y']; ?> · <?php echo (int) $m['n']; ?> <?php echo 1 === $m['n'] ? 'evento' : 'eventi'; ?></small>
			</button>
			<?php endforeach; ?>
		</div>
		<?php endif; endif; ?>

		<?php if ( $events && $o['chips'] ) : $rs = am_events_rassegne( $events ); if ( count( $rs ) > 1 ) : ?>
		<div class="chips reveal" role="group" aria-label="Filtra per rassegna">
			<button type="button" class="chip is-active" data-filter="all">Tutte le rassegne</button>
			<?php foreach ( $rs as $key => $r ) : ?>
			<button type="button" class="chip" data-filter="<?php echo esc_attr( $key ); ?>" style="--c: <?php echo esc_attr( $r['colore'] ); ?>"><i></i><?php echo esc_html( $r['nome'] ); ?></button>
			<?php endforeach; ?>
		</div>
		<?php endif; endif; ?>

		<div class="events" data-view="<?php echo 'list' === $o['view'] ? 'list' : 'grid'; ?>">
			<?php foreach ( $events as $ev ) am_event_card( $ev ); ?>
			<p class="events-empty"<?php echo $events ? ' hidden' : ''; ?>><?php echo esc_html( $o['empty'] ); ?></p>
		</div>
	</div>
	<?php
}

/* Stili aggiuntivi per le pagine del plugin Asolo Concerti */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! am_ac() ) return;
	wp_enqueue_style( 'am-concerti', AM_URI . '/am-concerti.css', array( 'am-theme' ), AM_VERSION . '.' . filemtime( AM_DIR . '/am-concerti.css' ) );
}, 30 );
