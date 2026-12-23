<?php
/**
 * Dashboard "Concerti": panoramica, elenco, lista d'attesa, impostazioni, guida shortcode.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'AC_MENU', 'edit.php?post_type=' . AC_PT );

/* =========================================================
 * Menu
 * ========================================================= */
add_action( 'admin_menu', function () {
	add_submenu_page( AC_MENU, 'Panoramica concerti', 'Panoramica', 'edit_posts', 'ac-dashboard', 'ac_page_dashboard', 0 );
	$n     = ac_waitlist_count( 0, 'nuova' );
	$badge = $n ? ' <span class="awaiting-mod">' . (int) $n . '</span>' : '';
	add_submenu_page( AC_MENU, "Lista d'attesa", "Lista d'attesa" . $badge, 'edit_posts', 'ac-waitlist', 'ac_page_waitlist' );
	add_submenu_page( AC_MENU, 'Strumenti concerti', 'Strumenti', 'manage_options', 'ac-tools', 'ac_page_tools' );
	add_submenu_page( AC_MENU, 'Shortcode', 'Shortcode', 'edit_posts', 'ac-shortcodes', 'ac_page_shortcodes' );
	add_submenu_page( AC_MENU, 'Impostazioni concerti', 'Impostazioni', 'manage_options', 'ac-settings', 'ac_page_settings' );
}, 9 );

/* =========================================================
 * Asset
 * ========================================================= */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	$ours   = $screen && ( in_array( $screen->post_type, array( AC_PT, AC_PT_ARTIST ), true ) || in_array( $screen->taxonomy, array( AC_TAX_RASSEGNA, AC_TAX_LUOGO, AC_TAX_STAGIONE ), true ) );
	if ( ! $ours ) return;
	wp_enqueue_media();
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'jquery-ui-sortable' );
	wp_enqueue_style( 'ac-admin', AC_URL . 'assets/admin.css', array(), AC_VERSION );
	wp_enqueue_script( 'ac-admin', AC_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker', 'jquery-ui-sortable' ), AC_VERSION, true );
	wp_localize_script( 'ac-admin', 'ACA', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'ac_admin' ),
	) );
} );

/* =========================================================
 * Elenco concerti: colonne, ordinamento, filtri, azioni
 * ========================================================= */
add_filter( 'manage_' . AC_PT . '_posts_columns', function ( $c ) {
	$new = array();
	foreach ( $c as $k => $v ) {
		if ( 'title' === $k ) $new['ac_when'] = 'Data';
		if ( 'date' === $k ) continue;
		$new[ $k ] = $v;
	}
	$new['ac_luogo'] = 'Luogo';
	$new['ac_stato'] = 'Biglietti';
	$new['ac_wl']    = 'Attesa';
	return $new;
} );

add_action( 'manage_' . AC_PT . '_posts_custom_column', function ( $col, $id ) {
	switch ( $col ) {
		case 'ac_when':
			$s = (int) get_post_meta( $id, '_ac_start_ts', true );
			if ( ! $s ) { echo '<span class="ac-warn">senza data</span>'; break; }
			$past = (int) get_post_meta( $id, '_ac_end_ts', true ) < ac_now();
			echo '<span class="ac-date' . ( $past ? ' is-past' : '' ) . '"><b>' . esc_html( gmdate( 'd/m/Y', $s ) ) . '</b>';
			if ( '1' !== (string) get_post_meta( $id, '_ac_allday', true ) ) echo ' ' . esc_html( gmdate( 'H:i', $s ) );
			echo '</span>';
			break;
		case 'ac_luogo':
			$t = get_the_terms( $id, AC_TAX_LUOGO );
			echo $t && ! is_wp_error( $t ) ? esc_html( $t[0]->name ) : '<span class="ac-warn">—</span>';
			break;
		case 'ac_stato':
			ac_status_select( $id );
			if ( ! get_post_meta( $id, '_ac_ticket_url', true ) ) echo '<br><small class="ac-muted">nessun link</small>';
			break;
		case 'ac_wl':
			$n = ac_waitlist_count( $id );
			echo $n ? '<a href="' . esc_url( admin_url( AC_MENU . '&page=ac-waitlist&concert=' . $id ) ) . '">' . (int) $n . '</a>' : '—';
			break;
	}
}, 10, 2 );

/** Menu a tendina per cambiare lo stato al volo. */
function ac_status_select( $id ) {
	$cur = (string) get_post_meta( $id, '_ac_status', true );
	echo '<select class="ac-quick-status" data-id="' . (int) $id . '">';
	echo '<option value="">Predefinito</option>';
	foreach ( ac_statuses() as $k => $l ) echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $l ) . '</option>';
	echo '</select>';
}

add_filter( 'manage_edit-' . AC_PT . '_sortable_columns', function ( $c ) {
	$c['ac_when'] = 'ac_when';
	return $c;
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || AC_PT !== $q->get( 'post_type' ) ) return;
	$orderby = $q->get( 'orderby' );
	if ( ! $orderby || 'ac_when' === $orderby ) {
		$q->set( 'meta_key', '_ac_start_ts' );
		$q->set( 'orderby', 'meta_value_num' );
		if ( ! $q->get( 'order' ) || ! isset( $_GET['order'] ) ) $q->set( 'order', 'DESC' ); // phpcs:ignore
	}
	$per = isset( $_GET['ac_period'] ) ? sanitize_key( $_GET['ac_period'] ) : ''; // phpcs:ignore
	if ( 'prossimi' === $per ) {
		$q->set( 'meta_query', array( array( 'key' => '_ac_end_ts', 'value' => ac_now(), 'compare' => '>=', 'type' => 'NUMERIC' ) ) );
		if ( ! isset( $_GET['order'] ) ) $q->set( 'order', 'ASC' ); // phpcs:ignore
	} elseif ( 'passati' === $per ) {
		$q->set( 'meta_query', array( array( 'key' => '_ac_end_ts', 'value' => ac_now(), 'compare' => '<', 'type' => 'NUMERIC' ) ) );
	}
	$stato = isset( $_GET['ac_stato'] ) ? sanitize_key( $_GET['ac_stato'] ) : ''; // phpcs:ignore
	if ( $stato ) {
		$mq   = (array) $q->get( 'meta_query' );
		$mq[] = array( 'key' => '_ac_status', 'value' => $stato );
		$q->set( 'meta_query', $mq );
	}
} );

add_action( 'restrict_manage_posts', function ( $pt ) {
	if ( AC_PT !== $pt ) return;
	$per = isset( $_GET['ac_period'] ) ? sanitize_key( $_GET['ac_period'] ) : ''; // phpcs:ignore
	echo '<select name="ac_period"><option value="">Tutte le date</option><option value="prossimi"' . selected( $per, 'prossimi', false ) . '>Prossimi</option><option value="passati"' . selected( $per, 'passati', false ) . '>Passati</option></select>';
	foreach ( array( AC_TAX_RASSEGNA => 'Tutte le rassegne', AC_TAX_STAGIONE => 'Tutte le stagioni', AC_TAX_LUOGO => 'Tutti i luoghi' ) as $tax => $all ) {
		wp_dropdown_categories( array(
			'taxonomy'        => $tax,
			'name'            => $tax,
			'show_option_all' => $all,
			'value_field'     => 'slug',
			'selected'        => isset( $_GET[ $tax ] ) ? sanitize_title( wp_unslash( $_GET[ $tax ] ) ) : '', // phpcs:ignore
			'hide_empty'      => false,
			'hierarchical'    => true,
		) );
	}
	$st = isset( $_GET['ac_stato'] ) ? sanitize_key( $_GET['ac_stato'] ) : ''; // phpcs:ignore
	echo '<select name="ac_stato"><option value="">Tutti gli stati</option>';
	foreach ( ac_statuses() as $k => $l ) echo '<option value="' . esc_attr( $k ) . '"' . selected( $st, $k, false ) . '>' . esc_html( $l ) . '</option>';
	echo '</select><input type="hidden" name="ac_list" value="1">';
} );

/* Azione "Duplica" */
add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( AC_PT === $post->post_type && current_user_can( 'edit_posts' ) ) {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=ac_duplicate&id=' . $post->ID ), 'ac_dup_' . $post->ID );
		$actions['ac_dup'] = '<a href="' . esc_url( $url ) . '">Duplica</a>';
	}
	return $actions;
}, 10, 2 );

add_action( 'admin_post_ac_duplicate', function () {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	check_admin_referer( 'ac_dup_' . $id );
	if ( ! current_user_can( 'edit_posts' ) ) wp_die( 'Permesso negato' );
	$new = ac_duplicate_concert( $id );
	wp_safe_redirect( $new ? get_edit_post_link( $new, 'raw' ) : admin_url( AC_MENU ) );
	exit;
} );

function ac_duplicate_concert( $id ) {
	$src = get_post( $id );
	if ( ! $src || AC_PT !== $src->post_type ) return 0;
	$new = wp_insert_post( array(
		'post_type'    => AC_PT,
		'post_status'  => 'draft',
		'post_title'   => $src->post_title . ' (copia)',
		'post_content' => $src->post_content,
		'post_excerpt' => $src->post_excerpt,
	) );
	if ( ! $new || is_wp_error( $new ) ) return 0;
	foreach ( get_post_meta( $id ) as $k => $vals ) {
		if ( 0 !== strpos( $k, '_ac_' ) && '_thumbnail_id' !== $k ) continue;
		if ( in_array( $k, array( '_ac_evo_id', '_ac_evo_slug', '_ac_evo_ri' ), true ) ) continue;
		update_post_meta( $new, $k, maybe_unserialize( $vals[0] ) );
	}
	foreach ( array( AC_TAX_RASSEGNA, AC_TAX_LUOGO, AC_TAX_STAGIONE ) as $tax ) {
		$t = wp_get_object_terms( $id, $tax, array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $t ) ) wp_set_object_terms( $new, $t, $tax );
	}
	return $new;
}

/* Cambio stato rapido (AJAX) */
add_action( 'wp_ajax_ac_quick_status', function () {
	check_ajax_referer( 'ac_admin', 'nonce' );
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	if ( ! $id || ! current_user_can( 'edit_post', $id ) ) wp_send_json_error();
	$st = isset( $_POST['stato'] ) ? sanitize_key( $_POST['stato'] ) : '';
	if ( $st && ! array_key_exists( $st, ac_statuses() ) ) wp_send_json_error();
	update_post_meta( $id, '_ac_status', $st );
	wp_send_json_success( array( 'label' => $st ? ac_statuses()[ $st ] : 'Predefinito' ) );
} );

/* =========================================================
 * Panoramica
 * ========================================================= */
function ac_page_dashboard() {
	$now      = ac_now();
	$upcoming = ac_get_concerts();
	$counts   = array( 'tot' => count( $upcoming ), 'soldout' => 0, 'pochi' => 0, 'nolink' => 0, 'noluogo' => 0 );
	foreach ( $upcoming as $ev ) {
		if ( 'soldout' === $ev['stato'] ) $counts['soldout']++;
		if ( 'pochi' === $ev['stato'] ) $counts['pochi']++;
		if ( ! $ev['ticket'] && ! in_array( $ev['stato'], array( 'gratuito', 'annullato', 'soldout' ), true ) ) $counts['nolink']++;
		if ( ! $ev['luogo'] ) $counts['noluogo']++;
	}
	$wl_new = ac_waitlist_count( 0, 'nuova' );
	$next30 = array_filter( $upcoming, function ( $e ) use ( $now ) { return $e['start'] < $now + 30 * DAY_IN_SECONDS; } );
	$drafts = get_posts( array( 'post_type' => AC_PT, 'post_status' => array( 'draft', 'pending', 'future' ), 'numberposts' => 10 ) );
	$list   = admin_url( AC_MENU );
	?>
	<div class="wrap ac-dash">
		<h1 class="wp-heading-inline">Concerti</h1>
		<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . AC_PT ) ); ?>" class="page-title-action">Nuovo concerto</a>
		<a href="<?php echo esc_url( ac_archive_url() ); ?>" class="page-title-action" target="_blank">Vedi calendario sul sito</a>
		<hr class="wp-header-end">

		<?php if ( post_type_exists( 'ajde_events' ) && ! get_option( 'ac_imported' ) ) : ?>
			<div class="notice notice-info"><p><strong>EventON è ancora attivo.</strong> Puoi importare tutti i suoi eventi, rassegne e luoghi da <a href="<?php echo esc_url( admin_url( AC_MENU . '&page=ac-import' ) ); ?>">Concerti → Importa da EventON</a>.</p></div>
		<?php endif; ?>

		<div class="ac-cards">
			<a class="ac-card" href="<?php echo esc_url( add_query_arg( 'ac_period', 'prossimi', $list ) ); ?>"><b><?php echo (int) $counts['tot']; ?></b><span>concerti in programma</span></a>
			<a class="ac-card" href="<?php echo esc_url( add_query_arg( array( 'ac_period' => 'prossimi', 'ac_stato' => 'soldout' ), $list ) ); ?>"><b><?php echo (int) $counts['soldout']; ?></b><span>sold out</span></a>
			<a class="ac-card" href="<?php echo esc_url( add_query_arg( array( 'ac_period' => 'prossimi', 'ac_stato' => 'pochi' ), $list ) ); ?>"><b><?php echo (int) $counts['pochi']; ?></b><span>ultimi posti</span></a>
			<a class="ac-card<?php echo $wl_new ? ' is-hot' : ''; ?>" href="<?php echo esc_url( admin_url( AC_MENU . '&page=ac-waitlist' ) ); ?>"><b><?php echo (int) $wl_new; ?></b><span>nuove richieste in lista d'attesa</span></a>
		</div>

		<?php if ( $counts['nolink'] || $counts['noluogo'] ) : ?>
		<div class="ac-alerts">
			<?php if ( $counts['nolink'] ) : ?><p>⚠️ <?php echo (int) $counts['nolink']; ?> concerti in programma senza link per i biglietti.</p><?php endif; ?>
			<?php if ( $counts['noluogo'] ) : ?><p>⚠️ <?php echo (int) $counts['noluogo']; ?> concerti in programma senza luogo.</p><?php endif; ?>
		</div>
		<?php endif; ?>

		<div class="ac-cols">
			<div class="ac-panel ac-panel-wide">
				<h2>Prossimi concerti</h2>
				<?php if ( ! $upcoming ) : ?>
					<p>Nessun concerto in programma. <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . AC_PT ) ); ?>">Aggiungine uno</a>.</p>
				<?php else : ?>
				<table class="widefat striped ac-table">
					<thead><tr><th>Data</th><th>Concerto</th><th>Rassegna</th><th>Luogo</th><th>Biglietti</th><th>Attesa</th><th></th></tr></thead>
					<tbody>
					<?php foreach ( array_slice( $upcoming, 0, 25 ) as $ev ) : $wl = ac_waitlist_count( $ev['id'] ); ?>
						<tr>
							<td class="ac-nowrap"><b><?php echo esc_html( gmdate( 'd/m', $ev['start'] ) ); ?></b> <?php echo esc_html( mb_substr( $ev['dow'], 0, 3 ) . ( $ev['ora'] ? ' ' . $ev['ora'] : '' ) ); ?></td>
							<td><a href="<?php echo esc_url( get_edit_post_link( $ev['id'] ) ); ?>"><strong><?php echo esc_html( $ev['titolo'] ); ?></strong></a><?php if ( $ev['sotto'] ) : ?><br><small><?php echo esc_html( $ev['sotto'] ); ?></small><?php endif; ?></td>
							<td><span class="ac-dot" style="background:<?php echo esc_attr( $ev['colore'] ); ?>"></span> <?php echo esc_html( $ev['rassegna'] ? $ev['rassegna']['breve'] : '—' ); ?></td>
							<td><?php echo $ev['luogo'] ? esc_html( $ev['luogo'] ) : '<span class="ac-warn">—</span>'; ?></td>
							<td><?php ac_status_select( $ev['id'] ); ?><?php if ( ! $ev['ticket'] ) : ?><br><small class="ac-muted">nessun link</small><?php endif; ?></td>
							<td><?php echo $wl ? '<a href="' . esc_url( admin_url( AC_MENU . '&page=ac-waitlist&concert=' . $ev['id'] ) ) . '">' . (int) $wl . '</a>' : '—'; ?></td>
							<td class="ac-nowrap"><a href="<?php echo esc_url( $ev['url'] ); ?>" target="_blank">Vedi</a> · <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ac_duplicate&id=' . $ev['id'] ), 'ac_dup_' . $ev['id'] ) ); ?>">Duplica</a></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php if ( count( $upcoming ) > 25 ) : ?><p><a href="<?php echo esc_url( add_query_arg( 'ac_period', 'prossimi', $list ) ); ?>">Tutti i <?php echo count( $upcoming ); ?> concerti in programma →</a></p><?php endif; ?>
				<?php endif; ?>
			</div>

			<div class="ac-panel">
				<h2>Prossimi 30 giorni</h2>
				<?php if ( $next30 ) : ?>
					<ul class="ac-mini">
					<?php foreach ( $next30 as $ev ) : ?>
						<li><span class="ac-dot" style="background:<?php echo esc_attr( $ev['colore'] ); ?>"></span> <b><?php echo esc_html( gmdate( 'd/m', $ev['start'] ) ); ?></b> <?php echo esc_html( $ev['titolo'] ); ?></li>
					<?php endforeach; ?>
					</ul>
				<?php else : ?><p>Nessun concerto nei prossimi 30 giorni.</p><?php endif; ?>

				<h2>Bozze e programmati</h2>
				<?php if ( $drafts ) : ?>
					<ul class="ac-mini"><?php foreach ( $drafts as $d ) : ?><li><a href="<?php echo esc_url( get_edit_post_link( $d->ID ) ); ?>"><?php echo esc_html( $d->post_title ? $d->post_title : '(senza titolo)' ); ?></a> <small>(<?php echo esc_html( get_post_status_object( $d->post_status )->label ); ?>)</small></li><?php endforeach; ?></ul>
				<?php else : ?><p>Nessuna bozza.</p><?php endif; ?>

				<h2>Scorciatoie</h2>
				<ul class="ac-mini">
					<li><a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . AC_TAX_RASSEGNA . '&post_type=' . AC_PT ) ); ?>">Rassegne</a> · <a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . AC_TAX_LUOGO . '&post_type=' . AC_PT ) ); ?>">Luoghi</a> · <a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . AC_TAX_STAGIONE . '&post_type=' . AC_PT ) ); ?>">Stagioni</a> · <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . AC_PT_ARTIST ) ); ?>">Artisti</a></li>
					<li><a href="<?php echo esc_url( admin_url( AC_MENU . '&page=ac-shortcodes' ) ); ?>">Shortcode per le pagine</a></li>
					<li><a href="<?php echo esc_url( home_url( '/?ac_ics=all' ) ); ?>">Calendario .ics di tutti i concerti</a></li>
				</ul>
			</div>
		</div>
	</div>
	<?php
}

/* Widget nella Bacheca di WordPress */
add_action( 'wp_dashboard_setup', function () {
	wp_add_dashboard_widget( 'ac_widget', 'Prossimi concerti', function () {
		$list = ac_get_concerts( array( 'limit' => 6 ) );
		if ( ! $list ) { echo '<p>Nessun concerto in programma.</p>'; return; }
		$labels = ac_statuses();
		echo '<ul>';
		foreach ( $list as $ev ) {
			echo '<li><b>' . esc_html( gmdate( 'd/m', $ev['start'] ) ) . '</b> <a href="' . esc_url( get_edit_post_link( $ev['id'] ) ) . '">' . esc_html( $ev['titolo'] ) . '</a> <small>— ' . esc_html( $labels[ $ev['stato'] ] ?? '' ) . '</small></li>';
		}
		echo '</ul><p><a href="' . esc_url( admin_url( AC_MENU . '&page=ac-dashboard' ) ) . '">Panoramica concerti →</a></p>';
	} );
} );

/* =========================================================
 * Lista d'attesa
 * ========================================================= */
add_action( 'admin_post_ac_wl_action', function () {
	check_admin_referer( 'ac_wl_action' );
	if ( ! current_user_can( 'edit_posts' ) ) wp_die( 'Permesso negato' );
	global $wpdb;
	$t   = ac_waitlist_table();
	$ids = isset( $_POST['ids'] ) ? array_map( 'absint', (array) $_POST['ids'] ) : array();
	$do  = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
	if ( $ids ) {
		$in = implode( ',', $ids );
		if ( 'delete' === $do ) {
			$wpdb->query( "DELETE FROM $t WHERE id IN ($in)" ); // phpcs:ignore
		} elseif ( array_key_exists( $do, ac_waitlist_states() ) ) {
			$wpdb->query( $wpdb->prepare( "UPDATE $t SET stato = %s WHERE id IN ($in)", $do ) ); // phpcs:ignore
		}
	}
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( AC_MENU . '&page=ac-waitlist' ) );
	exit;
} );

add_action( 'admin_post_ac_wl_csv', function () {
	check_admin_referer( 'ac_wl_csv' );
	if ( ! current_user_can( 'edit_posts' ) ) wp_die( 'Permesso negato' );
	global $wpdb;
	$t   = ac_waitlist_table();
	$cid = isset( $_GET['concert'] ) ? absint( $_GET['concert'] ) : 0;
	$sql = "SELECT * FROM $t" . ( $cid ? $wpdb->prepare( ' WHERE concert_id = %d', $cid ) : '' ) . ' ORDER BY concert_id, created';
	$rows = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=lista-attesa-' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, array( 'Concerto', 'Data concerto', 'Nome', 'Email', 'Telefono', 'Posti', 'Note', 'Stato', 'Ricevuta il' ), ';' );
	$states = ac_waitlist_states();
	foreach ( $rows as $r ) {
		$s = (int) get_post_meta( $r['concert_id'], '_ac_start_ts', true );
		fputcsv( $out, array( get_the_title( $r['concert_id'] ), $s ? gmdate( 'd/m/Y H:i', $s ) : '', $r['nome'], $r['email'], $r['telefono'], $r['posti'], $r['note'], $states[ $r['stato'] ] ?? $r['stato'], $r['created'] ), ';' );
	}
	fclose( $out );
	exit;
} );

function ac_page_waitlist() {
	global $wpdb;
	$t      = ac_waitlist_table();
	$cid    = isset( $_GET['concert'] ) ? absint( $_GET['concert'] ) : 0; // phpcs:ignore
	$stato  = isset( $_GET['stato'] ) ? sanitize_key( $_GET['stato'] ) : ''; // phpcs:ignore
	$where  = array( '1=1' );
	if ( $cid ) $where[] = $wpdb->prepare( 'concert_id = %d', $cid );
	if ( $stato ) $where[] = $wpdb->prepare( 'stato = %s', $stato );
	$rows   = $wpdb->get_results( "SELECT * FROM $t WHERE " . implode( ' AND ', $where ) . ' ORDER BY created DESC LIMIT 1000' ); // phpcs:ignore
	$states = ac_waitlist_states();
	$cids   = $wpdb->get_col( "SELECT DISTINCT concert_id FROM $t" ); // phpcs:ignore
	$tot_posti = 0;
	foreach ( $rows as $r ) if ( 'annullata' !== $r->stato ) $tot_posti += (int) $r->posti;
	?>
	<div class="wrap ac-dash">
		<h1 class="wp-heading-inline">Lista d'attesa</h1>
		<a class="page-title-action" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ac_wl_csv' . ( $cid ? '&concert=' . $cid : '' ) ), 'ac_wl_csv' ) ); ?>">Esporta CSV (Excel)</a>
		<hr class="wp-header-end">
		<form method="get" class="ac-filters">
			<input type="hidden" name="post_type" value="<?php echo esc_attr( AC_PT ); ?>"><input type="hidden" name="page" value="ac-waitlist">
			<select name="concert"><option value="0">Tutti i concerti</option>
				<?php foreach ( $cids as $c ) : $s = (int) get_post_meta( $c, '_ac_start_ts', true ); ?>
					<option value="<?php echo (int) $c; ?>" <?php selected( $cid, (int) $c ); ?>><?php echo esc_html( ( $s ? gmdate( 'd/m/Y', $s ) . ' — ' : '' ) . get_the_title( $c ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="stato"><option value="">Tutti gli stati</option><?php foreach ( $states as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $stato, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
			<button class="button">Filtra</button>
		</form>
		<p><?php echo count( $rows ); ?> richieste · <?php echo (int) $tot_posti; ?> posti richiesti (escluse le annullate)</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ac_wl_action"><?php wp_nonce_field( 'ac_wl_action' ); ?>
			<table class="widefat striped ac-table">
				<thead><tr><td class="check-column"><input type="checkbox" class="ac-check-all"></td><th>Ricevuta</th><th>Concerto</th><th>Nome</th><th>Contatti</th><th>Posti</th><th>Note</th><th>Stato</th></tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?><tr><td colspan="8">Nessuna richiesta.</td></tr><?php endif; ?>
				<?php foreach ( $rows as $r ) : ?>
					<tr>
						<th class="check-column"><input type="checkbox" name="ids[]" value="<?php echo (int) $r->id; ?>"></th>
						<td class="ac-nowrap"><?php echo esc_html( mysql2date( 'd/m/Y H:i', $r->created ) ); ?></td>
						<td><a href="<?php echo esc_url( get_edit_post_link( $r->concert_id ) ); ?>"><?php echo esc_html( get_the_title( $r->concert_id ) ); ?></a></td>
						<td><strong><?php echo esc_html( $r->nome ); ?></strong></td>
						<td><a href="mailto:<?php echo esc_attr( $r->email ); ?>"><?php echo esc_html( $r->email ); ?></a><?php if ( $r->telefono ) : ?><br><a href="tel:<?php echo esc_attr( $r->telefono ); ?>"><?php echo esc_html( $r->telefono ); ?></a><?php endif; ?></td>
						<td><?php echo (int) $r->posti; ?></td>
						<td><?php echo esc_html( $r->note ); ?></td>
						<td><span class="ac-badge ac-badge-<?php echo esc_attr( $r->stato ); ?>"><?php echo esc_html( $states[ $r->stato ] ?? $r->stato ); ?></span></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="ac-bulk">
				<select name="do">
					<option value="">Azioni sulle selezionate…</option>
					<?php foreach ( $states as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>">Segna come: <?php echo esc_html( $l ); ?></option><?php endforeach; ?>
					<option value="delete">Elimina definitivamente</option>
				</select>
				<button class="button">Applica</button>
			</p>
		</form>
	</div>
	<?php
}

/* =========================================================
 * Impostazioni
 * ========================================================= */
add_action( 'admin_init', function () {
	register_setting( 'ac_settings', 'ac_settings', array( 'sanitize_callback' => 'ac_sanitize_settings' ) );
} );

function ac_sanitize_settings( $in ) {
	$def = ac_default_settings();
	$old = get_option( 'ac_settings', array() );
	$out = array();
	foreach ( $def as $k => $v ) {
		$raw = isset( $in[ $k ] ) ? $in[ $k ] : '';
		if ( 'ai_key' === $k ) {
			// Campo vuoto = mantieni la chiave salvata; "rimuovi" = cancella
			$new = trim( sanitize_text_field( $raw ) );
			if ( ! empty( $in['ai_key_clear'] ) ) $out[ $k ] = '';
			elseif ( '' === $new ) $out[ $k ] = isset( $old['ai_key'] ) ? $old['ai_key'] : '';
			else $out[ $k ] = $new;
			continue;
		}
		if ( in_array( $k, array( 'ai_words', 'ai_delay' ), true ) ) { $out[ $k ] = max( 1, (int) $raw ); continue; }
		if ( 'ai_style' === $k ) { $out[ $k ] = sanitize_textarea_field( $raw ); continue; }
		if ( in_array( $k, array( 'wl_enabled', 'wl_auto_soldout' ), true ) ) $out[ $k ] = empty( $raw ) ? 0 : 1;
		elseif ( in_array( $k, array( 'default_duration', 'wl_max_seats' ), true ) ) $out[ $k ] = max( 1, (int) $raw );
		elseif ( 'fallback_color' === $k ) $out[ $k ] = sanitize_hex_color( $raw ) ? sanitize_hex_color( $raw ) : $v;
		elseif ( in_array( $k, array( 'wl_mail_body', 'wl_intro', 'wl_privacy' ), true ) ) $out[ $k ] = sanitize_textarea_field( $raw );
		elseif ( 'default_status' === $k ) $out[ $k ] = array_key_exists( $raw, ac_statuses() ) ? $raw : $v;
		else $out[ $k ] = sanitize_text_field( $raw );
	}
	return $out;
}

function ac_page_settings() {
	$s = ac_settings();
	$f = function ( $k, $label, $type = 'text', $help = '' ) use ( $s ) {
		$name = 'ac_settings[' . $k . ']';
		echo '<tr><th scope="row"><label for="ac_' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'textarea' === $type ) echo '<textarea id="ac_' . esc_attr( $k ) . '" name="' . esc_attr( $name ) . '" rows="5" class="large-text">' . esc_textarea( $s[ $k ] ) . '</textarea>';
		elseif ( 'checkbox' === $type ) echo '<label><input type="checkbox" id="ac_' . esc_attr( $k ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( 1, (int) $s[ $k ], false ) . '> ' . esc_html( $help ) . '</label>';
		elseif ( 'status' === $type ) {
			echo '<select id="ac_' . esc_attr( $k ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( ac_statuses() as $sk => $sl ) echo '<option value="' . esc_attr( $sk ) . '"' . selected( $s[ $k ], $sk, false ) . '>' . esc_html( $sl ) . '</option>';
			echo '</select>';
		} else echo '<input type="' . esc_attr( $type ) . '" id="ac_' . esc_attr( $k ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $s[ $k ] ) . '" class="' . ( 'number' === $type ? 'small-text' : 'regular-text' ) . '">';
		if ( $help && 'checkbox' !== $type ) echo '<p class="description">' . esc_html( $help ) . '</p>';
		echo '</td></tr>';
	};
	?>
	<div class="wrap">
		<h1>Impostazioni concerti</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'ac_settings' ); ?>
			<h2>Generali</h2>
			<table class="form-table">
				<?php
				$f( 'default_status', 'Stato predefinito dei biglietti', 'status' );
				$f( 'default_duration', 'Durata predefinita (ore)', 'number', 'Usata quando non indichi l\'ora di fine.' );
				$f( 'fallback_name', 'Nome per concerti senza rassegna' );
				$f( 'fallback_color', 'Colore per concerti senza rassegna' );
				$f( 'organizer', 'Organizzatore', 'text', 'Usato nel calendario e nei dati per Google.' );
				$f( 'legacy_slug', 'Vecchio indirizzo eventi (EventON)', 'text', 'I vecchi link /events/nome-evento/ vengono reindirizzati ai nuovi concerti.' );
				?>
			</table>
			<h2>Etichette</h2>
			<table class="form-table">
				<?php
				foreach ( array( 'disponibile', 'pochi', 'soldout', 'gratuito', 'rinviato', 'annullato' ) as $st ) $f( 'lbl_' . $st, 'Stato: ' . $st );
				$f( 'btn_tickets', 'Pulsante biglietti (schede)' );
				$f( 'btn_buy', 'Pulsante acquisto (pagina concerto)' );
				$f( 'btn_info', 'Pulsante dettagli' );
				$f( 'btn_waitlist', "Pulsante lista d'attesa" );
				$f( 'ics_label', 'Pulsante calendario' );
				?>
			</table>
			<h2>Pulsanti documenti</h2>
			<table class="form-table">
				<?php
				$f( 'btn_poster', 'Pulsante locandina' );
				$f( 'btn_program', 'Pulsante programma' );
				?>
			</table>
			<h2>Lista d'attesa</h2>
			<table class="form-table">
				<?php
				$f( 'wl_enabled', "Lista d'attesa", 'checkbox', "Attiva la lista d'attesa" );
				$f( 'wl_auto_soldout', 'Apertura automatica', 'checkbox', 'Aprila automaticamente quando un concerto è sold out' );
				$f( 'wl_max_seats', 'Posti massimi per richiesta', 'number' );
				$f( 'wl_notify', 'Avvisa questi indirizzi', 'text', 'Separati da virgola.' );
				$f( 'wl_title', 'Titolo del modulo' );
				$f( 'wl_intro', 'Testo introduttivo', 'textarea' );
				$f( 'wl_privacy', 'Testo consenso privacy', 'textarea' );
				$f( 'wl_ok', 'Messaggio dopo l\'invio' );
				$f( 'wl_mail_subject', 'Email di conferma: oggetto' );
				$f( 'wl_mail_body', 'Email di conferma: testo', 'textarea', 'Puoi usare {nome}, {posti}, {concerto}, {data}, {sito}.' );
				?>
			</table>
			<h2 id="ai">Intelligenza artificiale (Google Gemini)</h2>
			<p>Serve all'assistente che legge il PDF del programma e propone testi, brani e interpreti. La chiave si crea gratis su <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">aistudio.google.com</a> → "Get API key". Puoi sostituirla quando vuoi, per esempio con quella di un collaboratore.</p>
			<table class="form-table">
				<tr><th scope="row"><label for="ac_ai_key">Chiave API</label></th><td>
					<?php if ( defined( 'AC_GEMINI_KEY' ) && AC_GEMINI_KEY ) : ?>
						<p><strong>Impostata in wp-config.php</strong> (costante AC_GEMINI_KEY): ha la precedenza su questo campo.</p>
					<?php endif; ?>
					<input type="password" id="ac_ai_key" name="ac_settings[ai_key]" value="" class="regular-text" autocomplete="new-password" placeholder="<?php echo esc_attr( ac_opt( 'ai_key' ) ? 'Chiave salvata: ' . ac_ai_key_masked() : 'Incolla qui la chiave (inizia con AIza…)' ); ?>">
					<p class="description"><?php echo ac_opt( 'ai_key' ) ? 'Lascia vuoto per mantenere la chiave attuale, oppure incollane una nuova per sostituirla.' : 'Nessuna chiave salvata.'; ?></p>
					<?php if ( ac_opt( 'ai_key' ) ) : ?><p><label><input type="checkbox" name="ac_settings[ai_key_clear]" value="1"> Rimuovi la chiave salvata</label></p><?php endif; ?>
					<?php if ( ac_ai_enabled() ) : ?><p><button type="button" class="button" id="ac-ai-test">Prova il collegamento</button> <span id="ac-ai-test-out"></span></p><?php endif; ?>
				</td></tr>
				<?php
				$f( 'ai_model', 'Modello', 'text', 'Predefinito: gemini-flash-latest (veloce e incluso nel piano gratuito). Puoi indicare un altro modello di Google AI Studio.' );
				$f( 'ai_model_fallback', 'Modello di riserva', 'text', 'Usato automaticamente quando il modello principale è sovraccarico. Predefinito: gemini-flash-lite-latest. Lascia vuoto per non usarlo.' );
				$f( 'ai_words', 'Lunghezza del testo (parole)', 'number' );
				$f( 'ai_style', 'Indicazioni di stile', 'textarea', 'Come deve scrivere: tono, cose da evitare, formule da usare.' );
				$f( 'ai_delay', 'Pausa tra un concerto e l\'altro nella generazione a lotti (secondi)', 'number', 'Con il piano gratuito tieni almeno 5-6 secondi per non superare i limiti.' );
				?>
			</table>
			<p class="description">Nota: con il piano gratuito di Gemini, Google può usare i contenuti inviati per migliorare i suoi prodotti. I programmi di sala sono pubblici; non inviare mai dati personali.</p>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/* =========================================================
 * Guida shortcode
 * ========================================================= */
function ac_page_shortcodes() {
	$codes = array(
		array( '[concerti]', 'Calendario dei prossimi concerti con filtri per mese e rassegna.', 'rassegna="lo-squero" · stagione="2026" · luogo="slug-1,slug-2" (più valori separati da virgola o punto e virgola) · anno="2026" · artista="ID" · limite="12" · vista="griglia|elenco" · filtri="si|no" · mesi="si|no" · selettore="si|no" · passati="no|si|solo" · titolo="…" · vuoto="Testo se vuoto"' ),
		array( '[prossimo_concerto]', 'Scheda grande del prossimo concerto, con conto alla rovescia.', 'rassegna="…" · etichetta="Prossimo concerto" · countdown="si|no"' ),
		array( '[conto_alla_rovescia]', 'Solo il conto alla rovescia al prossimo concerto.', 'rassegna="…" · id="ID concerto"' ),
		array( '[concerto id="123"]', 'Scheda di un singolo concerto.', 'id="ID" · stile="scheda|grande"' ),
		array( '[mappa_luoghi]', 'Mappa interattiva dei luoghi (OpenStreetMap), caricata solo quando il visitatore la apre. Mostra i luoghi con coordinate (Concerti → Mappa luoghi).', 'titolo="…" · testo="…" · pulsante="Apri la mappa" · altezza="560" · aperta="si" (si apre da sola quando è visibile)' ),
		array( '[rassegne]', 'Riquadri delle rassegne con il numero di concerti in programma.', 'solo_home="si|no" · limite="4"' ),
		array( '[programma]', 'Programma musicale del concerto (dentro la pagina del concerto, o con id).', 'id="ID" · titolo="Programma"' ),
		array( '[interpreti]', 'Interpreti del concerto.', 'id="ID" · titolo="Interpreti"' ),
		array( '[artisti]', 'Griglia di artisti.', 'rassegna="…" (solo chi suona in quella rassegna) · limite="12" · titolo="…"' ),
		array( '[lista_attesa]', "Modulo lista d'attesa (anche se il concerto non è sold out).", 'id="ID"' ),
		array( '[luoghi]', 'Elenco dei luoghi con indirizzo e mappa.', 'id="1,2,3"' ),
		array( '[luogo id="5"]', 'Un luogo con mappa e indicazioni.', 'id="ID del luogo" · mappa="si|no"' ),
		array( '[calendario_ics]', 'Pulsante per aggiungere tutti i concerti al proprio calendario (Google, Apple, Outlook).', 'testo="Iscriviti al calendario" · rassegna="…"' ),
	);
	?>
	<div class="wrap ac-dash">
		<h1>Shortcode</h1>
		<p>Copia lo shortcode e incollalo in una pagina (editor classico, blocco "Shortcode" o elemento "Testo" di WPBakery). Gli attributi sono facoltativi.</p>
		<table class="widefat striped ac-table">
			<thead><tr><th style="width:220px">Shortcode</th><th>Cosa mostra</th><th>Attributi</th></tr></thead>
			<tbody>
			<?php foreach ( $codes as $c ) : ?>
				<tr><td><code class="ac-copy" title="Clicca per copiare"><?php echo esc_html( $c[0] ); ?></code></td><td><?php echo esc_html( $c[1] ); ?></td><td><small><?php echo esc_html( $c[2] ); ?></small></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<h2>Esempi</h2>
		<p><code class="ac-copy">[concerti rassegna="lo-squero" vista="elenco" filtri="no"]</code> — solo i concerti dello Squero, in elenco.</p>
		<p><code class="ac-copy">[concerti stagione="2025" passati="solo" titolo="Archivio 2025"]</code> — archivio dei concerti passati di una stagione.</p>
		<p><code class="ac-copy">[prossimo_concerto rassegna="incontri-asolani"]</code> — il prossimo concerto degli Incontri Asolani.</p>
		<p>Gli slug (es. <code>lo-squero</code>) si leggono in Concerti → Rassegne / Stagioni / Luoghi, colonna "Slug". L'ID di un concerto compare passando il mouse sul titolo nell'elenco.</p>
	</div>
	<?php
}
