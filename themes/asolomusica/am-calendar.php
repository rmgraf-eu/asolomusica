<?php
/**
 * Pagina "Calendario concerti" completa: prossimi concerti e archivio per anno,
 * con filtri per mese, rassegna e luogo. I filtri sono link e campi GET
 * (?anno=2025&mese=2025-03&rassegna=slug&luogo=slug): funzionano senza JavaScript,
 * si possono condividere e sono letti dai motori di ricerca.
 * Richiede il plugin Asolo Concerti.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Filtri richiesti, ripuliti. */
function am_cal_request() {
	$anno = isset( $_GET['anno'] ) ? absint( $_GET['anno'] ) : 0; // phpcs:ignore
	$mese = isset( $_GET['mese'] ) ? sanitize_text_field( wp_unslash( $_GET['mese'] ) ) : ''; // phpcs:ignore
	if ( ! preg_match( '/^(\d{4})-(\d{2})$/', $mese, $m ) || (int) $m[2] < 1 || (int) $m[2] > 12 ) $mese = '';
	if ( $anno && ( $anno < 1976 || $anno > 2100 ) ) $anno = 0;
	if ( $mese && $anno && (int) substr( $mese, 0, 4 ) !== $anno ) $mese = '';
	return array(
		'anno'     => $anno,
		'mese'     => $mese,
		'rassegna' => isset( $_GET['rassegna'] ) ? sanitize_title( wp_unslash( $_GET['rassegna'] ) ) : '', // phpcs:ignore
		'luogo'    => isset( $_GET['luogo'] ) ? sanitize_title( wp_unslash( $_GET['luogo'] ) ) : '', // phpcs:ignore
		'pag'      => isset( $_GET['pag'] ) ? max( 1, min( 50, absint( $_GET['pag'] ) ) ) : 1, // phpcs:ignore
	);
}

/** Concerti per ogni blocco caricato ("Carica altri"). */
define( 'AM_CAL_PER', 12 );

/** URL della pagina con i filtri indicati (quelli vuoti vengono tolti). */
function am_cal_url( $f ) {
	$base = get_permalink();
	return add_query_arg( array_filter( array(
		'anno'     => $f['anno'] ? (int) $f['anno'] : '',
		'mese'     => $f['mese'],
		'rassegna' => $f['rassegna'],
		'luogo'    => $f['luogo'],
		'pag'      => ! empty( $f['pag'] ) && $f['pag'] > 1 ? (int) $f['pag'] : '',
	) ), $base );
}

/**
 * Date di inizio di tutti i concerti pubblicati (con i filtri rassegna/luogo):
 * servono per l'elenco degli anni e il conteggio dei mesi.
 */
function am_cal_all_starts( $rassegna = '', $luogo = '' ) {
	global $wpdb;
	$join  = '';
	$where = '';
	$args  = array( AC_PT );
	foreach ( array( AC_TAX_RASSEGNA => $rassegna, AC_TAX_LUOGO => $luogo ) as $tax => $slug ) {
		if ( ! $slug ) continue;
		$t = get_term_by( 'slug', $slug, $tax );
		if ( ! $t ) return array();
		$alias  = 'tr' . count( $args );
		$join  .= " INNER JOIN {$wpdb->term_relationships} {$alias} ON {$alias}.object_id = p.ID";
		$where .= " AND {$alias}.term_taxonomy_id = %d";
		$args[] = (int) $t->term_taxonomy_id;
	}
	$sql = "SELECT p.ID, m.meta_value FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_ac_start_ts' {$join}
		WHERE p.post_type = %s AND p.post_status = 'publish' {$where}";
	// Segnaposto nell'ordine del testo: tipo di contenuto, poi i termini.
	$prepared = $wpdb->prepare( $sql, $args ); // phpcs:ignore
	$out = array();
	foreach ( $wpdb->get_results( $prepared, ARRAY_N ) as $r ) $out[ (int) $r[0] ] = (int) $r[1]; // phpcs:ignore
	return $out; // ID concerto => inizio
}

/** Il concerto cade nel periodo scelto (anno, mese, oppure "prossimi")? */
function am_cal_in_period( $ts, $f, $now ) {
	if ( $f['mese'] ) return gmdate( 'Y-m', $ts ) === $f['mese'] && ( $f['anno'] || $ts >= $now - DAY_IN_SECONDS );
	if ( $f['anno'] ) return (int) gmdate( 'Y', $ts ) === $f['anno'];
	return $ts >= $now - DAY_IN_SECONDS;
}

/** Concerti da mostrare per i filtri scelti. */
function am_cal_events( $f, $offset = 0, $limit = AM_CAL_PER ) {
	$now = ac_now();
	$q   = array(
		'post_type'      => AC_PT,
		'post_status'    => 'publish',
		'posts_per_page' => max( 1, (int) $limit ),
		'offset'         => max( 0, (int) $offset ),
		'no_found_rows'  => false,
		'meta_key'       => '_ac_start_ts',
		'orderby'        => 'meta_value_num',
		'order'          => 'ASC',
		'meta_query'     => array(),
		'tax_query'      => array(),
	);
	if ( $f['mese'] ) {
		list( $y, $m ) = array_map( 'intval', explode( '-', $f['mese'] ) );
		$from = gmmktime( 0, 0, 0, $m, 1, $y );
		$to   = gmmktime( 0, 0, 0, $m + 1, 1, $y );
		$q['meta_query'][] = array( 'key' => '_ac_start_ts', 'value' => array( $from, $to - 1 ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' );
		if ( ! $f['anno'] ) $q['meta_query'][] = array( 'key' => '_ac_end_ts', 'value' => $now, 'compare' => '>=', 'type' => 'NUMERIC' );
	} elseif ( $f['anno'] ) {
		$q['meta_query'][] = array( 'key' => '_ac_start_ts', 'value' => array( gmmktime( 0, 0, 0, 1, 1, $f['anno'] ), gmmktime( 0, 0, 0, 1, 1, $f['anno'] + 1 ) - 1 ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' );
	} else {
		$q['meta_query'][] = array( 'key' => '_ac_end_ts', 'value' => $now, 'compare' => '>=', 'type' => 'NUMERIC' );
	}
	if ( $f['rassegna'] ) $q['tax_query'][] = array( 'taxonomy' => AC_TAX_RASSEGNA, 'field' => 'slug', 'terms' => $f['rassegna'] );
	if ( $f['luogo'] ) $q['tax_query'][] = array( 'taxonomy' => AC_TAX_LUOGO, 'field' => 'slug', 'terms' => $f['luogo'] );

	$wq  = new WP_Query( $q );
	$out = array();
	foreach ( $wq->posts as $p ) {
		$ev = ac_build( $p );
		if ( $ev && $ev['start'] ) $out[] = $ev;
	}
	return array( $out, (int) $wq->found_posts );
}

/** Barra dei filtri + risultati. */
function am_calendar_page() {
	$f      = am_cal_request();
	$now    = ac_now();
	$mesi   = am_months();
	$mesi_s = am_months( true );
	$starts = am_cal_all_starts( $f['rassegna'], $f['luogo'] );

	// Anni con concerti (dal più recente) e mesi del periodo scelto con il numero di concerti.
	$anni = array();
	$mc   = array();
	foreach ( $starts as $ts ) { // ID => inizio
		$y          = (int) gmdate( 'Y', $ts );
		$anni[ $y ] = true;
		$in_period  = $f['anno'] ? $y === $f['anno'] : $ts >= $now - DAY_IN_SECONDS;
		if ( $in_period ) {
			$k = gmdate( 'Y-m', $ts );
			$mc[ $k ] = isset( $mc[ $k ] ) ? $mc[ $k ] + 1 : 1;
		}
	}
	krsort( $anni );
	ksort( $mc );
	if ( $f['anno'] ) { // nell'archivio di un anno mostriamo sempre i 12 mesi
		for ( $i = 1; $i <= 12; $i++ ) {
			$k = sprintf( '%04d-%02d', $f['anno'], $i );
			if ( ! isset( $mc[ $k ] ) ) $mc[ $k ] = 0;
		}
		ksort( $mc );
	}

	$rassegne = get_terms( array( 'taxonomy' => AC_TAX_RASSEGNA, 'hide_empty' => true, 'orderby' => 'name' ) );
	// Luoghi: solo quelli con concerti nel periodo scelto (e nella rassegna scelta).
	$ids_periodo = array();
	foreach ( am_cal_all_starts( $f['rassegna'], '' ) as $pid => $ts ) {
		if ( am_cal_in_period( $ts, $f, $now ) ) $ids_periodo[] = $pid;
	}
	$luoghi = $ids_periodo ? get_terms( array( 'taxonomy' => AC_TAX_LUOGO, 'hide_empty' => true, 'orderby' => 'name', 'object_ids' => $ids_periodo ) ) : array();
	// Il luogo scelto resta nell'elenco anche se nel nuovo periodo non ha concerti.
	if ( $f['luogo'] && ! is_wp_error( $luoghi ) && ! in_array( $f['luogo'], wp_list_pluck( $luoghi, 'slug' ), true ) ) {
		$cur = get_term_by( 'slug', $f['luogo'], AC_TAX_LUOGO );
		if ( $cur ) { $luoghi[] = $cur; usort( $luoghi, function ( $a, $b ) { return strcasecmp( $a->name, $b->name ); } ); }
	}
	if ( is_wp_error( $rassegne ) ) $rassegne = array();
	if ( is_wp_error( $luoghi ) ) $luoghi = array();

	$pag = $f['pag'];
	$f['pag'] = 1; // i link dei filtri ripartono sempre dal primo blocco
	list( $events, $total ) = am_cal_events( $f, 0, AM_CAL_PER * $pag );
	$any    = $f['anno'] || $f['mese'] || $f['rassegna'] || $f['luogo'];

	// Descrizione del risultato.
	$bits = array();
	if ( $f['mese'] ) {
		list( $y, $m ) = array_map( 'intval', explode( '-', $f['mese'] ) );
		$bits[] = $mesi[ $m ] . ' ' . $y;
	} elseif ( $f['anno'] ) {
		$bits[] = (string) $f['anno'];
	} else {
		$bits[] = 'in programma';
	}
	foreach ( array( array( $rassegne, $f['rassegna'] ), array( $luoghi, $f['luogo'] ) ) as $pair ) {
		foreach ( $pair[0] as $t ) if ( $t->slug === $pair[1] ) $bits[] = $t->name;
	}
	$n = $total;
	?>
	<div class="cal">
		<form class="cal-filters" method="get" action="<?php echo esc_url( get_permalink() ); ?>" role="search" aria-label="Filtra i concerti">
			<div class="cal-row">
				<span class="cal-label">Periodo</span>
				<div class="cal-chips cal-scroll">
					<a class="chip<?php echo ! $f['anno'] ? ' is-active' : ''; ?>" href="<?php echo esc_url( am_cal_url( array_merge( $f, array( 'anno' => 0, 'mese' => '' ) ) ) ); ?>">Prossimi concerti</a>
					<?php foreach ( array_keys( $anni ) as $y ) : ?>
						<a class="chip<?php echo $f['anno'] === $y ? ' is-active' : ''; ?>" href="<?php echo esc_url( am_cal_url( array_merge( $f, array( 'anno' => $y, 'mese' => '' ) ) ) ); ?>"><?php echo (int) $y; ?></a>
					<?php endforeach; ?>
				</div>
			</div>

			<?php if ( $mc ) : ?>
			<div class="cal-row">
				<span class="cal-label">Mese</span>
				<div class="cal-months cal-scroll">
					<a class="cal-month<?php echo ! $f['mese'] ? ' is-active' : ''; ?>" href="<?php echo esc_url( am_cal_url( array_merge( $f, array( 'mese' => '' ) ) ) ); ?>"><span>Tutti</span><small><?php echo (int) array_sum( $mc ); ?></small></a>
					<?php foreach ( $mc as $k => $count ) :
						list( $y, $m ) = array_map( 'intval', explode( '-', $k ) );
						$label = $mesi_s[ $m ] . ( $f['anno'] ? '' : ' ' . substr( (string) $y, 2 ) );
						$cls   = 'cal-month' . ( $f['mese'] === $k ? ' is-active' : '' ) . ( $count ? '' : ' is-empty' );
						if ( ! $count ) : ?>
							<span class="<?php echo esc_attr( $cls ); ?>" aria-disabled="true"><span><?php echo esc_html( $label ); ?></span><small>0</small></span>
						<?php else : ?>
							<a class="<?php echo esc_attr( $cls ); ?>" href="<?php echo esc_url( am_cal_url( array_merge( $f, array( 'mese' => $k ) ) ) ); ?>" title="<?php echo esc_attr( ucfirst( $mesi[ $m ] ) . ' ' . $y ); ?>"><span><?php echo esc_html( $label ); ?></span><small><?php echo (int) $count; ?></small></a>
						<?php endif;
					endforeach; ?>
				</div>
			</div>
			<?php endif; ?>

			<div class="cal-row cal-selects">
				<?php if ( $f['anno'] ) : ?><input type="hidden" name="anno" value="<?php echo (int) $f['anno']; ?>"><?php endif; ?>
				<?php if ( $f['mese'] ) : ?><input type="hidden" name="mese" value="<?php echo esc_attr( $f['mese'] ); ?>"><?php endif; ?>
				<?php if ( $rassegne ) : ?>
				<label class="cal-select"><span class="cal-label">Rassegna</span>
					<select name="rassegna">
						<option value="">Tutte le rassegne</option>
						<?php foreach ( $rassegne as $t ) : ?><option value="<?php echo esc_attr( $t->slug ); ?>"<?php selected( $f['rassegna'], $t->slug ); ?>><?php echo esc_html( $t->name ); ?></option><?php endforeach; ?>
					</select>
				</label>
				<?php endif; ?>
				<?php if ( $luoghi ) : ?>
				<label class="cal-select"><span class="cal-label">Luogo</span>
					<select name="luogo">
						<option value="">Tutti i luoghi</option>
						<?php foreach ( $luoghi as $t ) : ?><option value="<?php echo esc_attr( $t->slug ); ?>"<?php selected( $f['luogo'], $t->slug ); ?>><?php echo esc_html( $t->name ); ?></option><?php endforeach; ?>
					</select>
				</label>
				<?php endif; ?>
				<noscript><button class="btn btn-dark btn-sm" type="submit">Filtra</button></noscript>
			</div>
		</form>

		<div class="cal-result">
			<p><strong><?php echo (int) $n; ?></strong> <?php echo 1 === $n ? 'concerto' : 'concerti'; ?> · <?php echo esc_html( implode( ' · ', $bits ) ); ?></p>
			<?php if ( $any ) : ?><a class="cal-reset" href="<?php echo esc_url( get_permalink() ); ?>">Azzera i filtri</a><?php endif; ?>
		</div>

		<?php am_events_browser( $events, array( 'months' => false, 'chips' => false, 'empty' => $any ? 'Nessun concerto per i filtri scelti.' : am_mod( 'cal_empty' ) ) ); ?>

		<?php $shown = count( $events ); if ( $total > $shown ) : ?>
		<div class="cal-more">
			<a class="btn btn-dark cal-more-btn" href="<?php echo esc_url( am_cal_url( array_merge( $f, array( 'pag' => $pag + 1 ) ) ) ); ?>"
				data-more="<?php echo esc_url( add_query_arg( 'am_cards', 1, am_cal_url( $f ) ) ); ?>"
				data-loaded="<?php echo (int) $shown; ?>" data-total="<?php echo (int) $total; ?>">Carica altri concerti</a>
			<small class="cal-more-count">Mostrati <span><?php echo (int) $shown; ?></span> di <?php echo (int) $total; ?></small>
		</div>
		<?php endif; ?>
	</div>
	<?php
}

/* Script dei filtri senza ricaricamento, solo sulla pagina del calendario. */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_page_template( 'template-calendario.php' ) ) return;
	$js = AM_DIR . '/am-cal.js';
	wp_enqueue_script( 'am-cal', AM_URI . '/am-cal.js', array(), AM_VERSION . '.' . ( file_exists( $js ) ? filemtime( $js ) : 0 ), true );
} );

/* Blocchi successivi per "Carica altri": restituisce solo le schede dei concerti. */
add_action( 'template_redirect', function () {
	if ( empty( $_GET['am_cards'] ) || ! is_page_template( 'template-calendario.php' ) || ! am_ac() ) return; // phpcs:ignore
	$f      = am_cal_request();
	$offset = isset( $_GET['offset'] ) ? absint( $_GET['offset'] ) : 0; // phpcs:ignore
	list( $events, $total ) = am_cal_events( $f, $offset, AM_CAL_PER );
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	header( 'X-AM-Total: ' . (int) $total );
	foreach ( $events as $ev ) am_event_card( $ev );
	exit;
} );
