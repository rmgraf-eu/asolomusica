<?php
/**
 * Importazione da EventON.
 * Legge direttamente dal database, quindi funziona anche con EventON disattivato.
 * Si può ripetere: gli eventi già importati vengono saltati.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function () {
	add_submenu_page( AC_MENU, 'Importa da EventON', 'Importa da EventON', 'manage_options', 'ac-import', 'ac_page_import' );
}, 11 );

/** Termini di una tassonomia (anche non registrata). */
function ac_imp_terms( $tax ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare(
		"SELECT t.term_id, t.name, t.slug, tt.description, tt.parent, tt.term_taxonomy_id
		 FROM {$wpdb->terms} t INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id
		 WHERE tt.taxonomy = %s ORDER BY tt.parent, t.term_id", $tax
	) );
}

/** Termini collegati a un evento (anche non registrati). */
function ac_imp_post_terms( $post_id, $tax ) {
	global $wpdb;
	return $wpdb->get_col( $wpdb->prepare(
		"SELECT tt.term_id FROM {$wpdb->term_relationships} tr
		 INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
		 WHERE tr.object_id = %d AND tt.taxonomy = %s", $post_id, $tax
	) );
}

function ac_imp_event_ids() {
	global $wpdb;
	return array_map( 'intval', $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ajde_events' AND post_status IN ('publish','draft','future','pending','private') ORDER BY ID" ) );
}

/** Indirizzo di un luogo EventON. */
function ac_imp_location_meta( $term_id, $key ) {
	if ( function_exists( 'evo_get_term_meta' ) ) {
		$v = evo_get_term_meta( 'event_location', $term_id, $key, true );
		if ( $v ) return $v;
	}
	$opt = get_option( 'evo_tax_meta' );
	if ( is_array( $opt ) && isset( $opt['event_location'][ $term_id ][ $key ] ) ) return $opt['event_location'][ $term_id ][ $key ];
	return get_term_meta( $term_id, $key, true );
}

function ac_page_import() {
	$ids      = ac_imp_event_ids();
	$types    = ac_imp_terms( 'event_type' );
	$locs     = ac_imp_terms( 'event_location' );
	$imported = get_option( 'ac_imported' );
	?>
	<div class="wrap ac-dash">
		<h1>Importa da EventON</h1>
		<p>Trovati nel database: <strong><?php echo count( $ids ); ?> eventi</strong>, <strong><?php echo count( $types ); ?> categorie</strong> (diventano Rassegne) e <strong><?php echo count( $locs ); ?> luoghi</strong>.</p>
		<ul class="ul-disc">
			<li>Gli eventi EventON <strong>non vengono modificati né cancellati</strong>: l'importazione crea dei concerti nuovi.</li>
			<li>Gli eventi ricorrenti diventano un concerto per ogni data.</li>
			<li>Vengono copiati titolo, testo, immagine, sottotitolo, date, rassegna, luogo con indirizzo, colori e immagini delle rassegne, stato e link dei biglietti.</li>
			<li>Si può rilanciare quando vuoi: gli eventi già importati vengono saltati.</li>
		</ul>
		<?php if ( $imported ) : ?>
			<div class="notice notice-success inline"><p>Ultima importazione: <?php echo esc_html( wp_date( 'd/m/Y H:i', (int) $imported ) ); ?>. Controlla i concerti; quando è tutto a posto puoi disattivare EventON (i vecchi link /<?php echo esc_html( ac_opt( 'legacy_slug' ) ); ?>/… verranno reindirizzati ai nuovi concerti).</p></div>
		<?php endif; ?>
		<p><label><input type="checkbox" id="ac-imp-past" checked> Importa anche i concerti passati (archivio)</label></p>
		<p><button class="button button-primary button-hero" id="ac-imp-start" <?php disabled( ! $ids ); ?>>Avvia importazione</button></p>
		<div id="ac-imp-progress" hidden>
			<div class="ac-bar"><span style="width:0"></span></div>
			<p id="ac-imp-status">Preparazione…</p>
		</div>
		<pre id="ac-imp-log" class="ac-log" hidden></pre>
	</div>
	<script>
	(function(){
		var btn = document.getElementById('ac-imp-start'); if (!btn) return;
		var bar = document.querySelector('#ac-imp-progress .ac-bar span'), st = document.getElementById('ac-imp-status'), log = document.getElementById('ac-imp-log');
		var nonce = '<?php echo esc_js( wp_create_nonce( 'ac_import' ) ); ?>';
		function call(data){ data.action='ac_import_step'; data.nonce=nonce; data.past=document.getElementById('ac-imp-past').checked?1:0;
			return fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams(data)}).then(function(r){return r.json();}); }
		function step(offset){
			call({step:'events',offset:offset}).then(function(r){
				if(!r.success){ st.textContent='Errore: '+(r.data||'sconosciuto'); btn.disabled=false; return; }
				var d=r.data; bar.style.width=Math.round(100*d.done/Math.max(1,d.total))+'%';
				st.textContent='Eventi: '+d.done+' / '+d.total+' — creati '+d.created_tot+', saltati '+d.skipped_tot;
				if(d.log){ log.hidden=false; log.textContent+=d.log; }
				if(d.done<d.total){ step(d.done); } else { st.textContent+=' — Importazione completata ✔'; btn.disabled=false; }
			}).catch(function(e){ st.textContent='Errore di rete: '+e; btn.disabled=false; });
		}
		btn.addEventListener('click', function(){
			btn.disabled=true; document.getElementById('ac-imp-progress').hidden=false; log.textContent='';
			call({step:'terms'}).then(function(r){
				if(!r.success){ st.textContent='Errore: '+(r.data||''); btn.disabled=false; return; }
				log.hidden=false; log.textContent+=r.data.log; step(0);
			});
		});
	})();
	</script>
	<?php
}

add_action( 'wp_ajax_ac_import_step', function () {
	check_ajax_referer( 'ac_import', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'permesso negato' );
	@set_time_limit( 120 ); // phpcs:ignore
	$step = isset( $_POST['step'] ) ? sanitize_key( $_POST['step'] ) : '';
	$past = ! empty( $_POST['past'] );

	if ( 'terms' === $step ) {
		$map = array( 'type' => array(), 'loc' => array() );
		$log = '';
		// Rassegne (con gerarchia)
		foreach ( ac_imp_terms( 'event_type' ) as $t ) {
			$ex = term_exists( $t->slug, AC_TAX_RASSEGNA );
			if ( ! $ex ) {
				$parent = $t->parent && isset( $map['type'][ $t->parent ] ) ? $map['type'][ $t->parent ] : 0;
				$ex     = wp_insert_term( ac_clean_text( $t->name ), AC_TAX_RASSEGNA, array( 'slug' => $t->slug, 'description' => $t->description, 'parent' => $parent ) );
				if ( is_wp_error( $ex ) ) { $log .= "! Rassegna {$t->name}: " . $ex->get_error_message() . "\n"; continue; }
				$log .= "+ Rassegna: {$t->name}\n";
				// meta impostati con il tema (am_*) -> ac_*
				foreach ( array( 'colore', 'breve', 'meta', 'testo', 'img', 'home', 'order', 'url' ) as $k ) {
					$v = get_term_meta( $t->term_id, 'am_' . $k, true );
					if ( '' !== $v && null !== $v ) update_term_meta( (int) $ex['term_id'], 'ac_' . $k, $v );
				}
			}
			$map['type'][ (int) $t->term_id ] = (int) $ex['term_id'];
		}
		// Luoghi
		foreach ( ac_imp_terms( 'event_location' ) as $t ) {
			$ex = term_exists( $t->slug, AC_TAX_LUOGO );
			if ( ! $ex ) {
				$ex = wp_insert_term( ac_clean_text( $t->name ), AC_TAX_LUOGO, array( 'slug' => $t->slug, 'description' => $t->description ) );
				if ( is_wp_error( $ex ) ) { $log .= "! Luogo {$t->name}: " . $ex->get_error_message() . "\n"; continue; }
				$addr = (string) ac_imp_location_meta( $t->term_id, 'location_address' );
				$city = (string) ac_imp_location_meta( $t->term_id, 'location_city' );
				if ( $addr ) update_term_meta( (int) $ex['term_id'], 'ac_indirizzo', $addr );
				if ( $city ) update_term_meta( (int) $ex['term_id'], 'ac_citta', $city );
				$img = (int) ac_imp_location_meta( $t->term_id, 'evo_loc_img' );
				if ( $img ) update_term_meta( (int) $ex['term_id'], 'ac_img', $img );
				$log .= "+ Luogo: {$t->name}" . ( $addr ? " ({$addr})" : '' ) . "\n";
			}
			$map['loc'][ (int) $t->term_id ] = (int) $ex['term_id'];
		}
		update_option( 'ac_import_map', $map, false );
		update_option( 'ac_import_tot', array( 'created' => 0, 'skipped' => 0 ), false );
		wp_send_json_success( array( 'log' => $log ? $log : "Rassegne e luoghi già presenti.\n" ) );
	}

	if ( 'events' === $step ) {
		$map    = get_option( 'ac_import_map', array( 'type' => array(), 'loc' => array() ) );
		$tot    = get_option( 'ac_import_tot', array( 'created' => 0, 'skipped' => 0 ) );
		$ids    = ac_imp_event_ids();
		$offset = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
		$batch  = array_slice( $ids, $offset, 15 );
		$now    = ac_now();
		$log    = '';
		global $wpdb;

		foreach ( $batch as $eid ) {
			$ev = get_post( $eid );
			if ( ! $ev ) continue;
			$occ  = array();
			$ints = get_post_meta( $eid, 'repeat_intervals', true );
			if ( 'yes' === get_post_meta( $eid, 'evcal_repeat', true ) && is_array( $ints ) && $ints ) {
				foreach ( $ints as $ri => $pair ) if ( is_array( $pair ) && isset( $pair[0] ) ) $occ[ (int) $ri ] = array( (int) $pair[0], (int) ( $pair[1] ?? $pair[0] ) );
			} else {
				$s = (int) get_post_meta( $eid, 'evcal_srow', true );
				$e = (int) get_post_meta( $eid, 'evcal_erow', true );
				if ( $s ) $occ[0] = array( $s, $e ? $e : $s );
			}
			foreach ( $occ as $ri => $se ) {
				if ( ! $past && max( $se[0], $se[1] ) < $now ) { $tot['skipped']++; continue; }
				$key    = $eid . '-' . $ri;
				$exists = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ac_evo_key' AND meta_value = %s LIMIT 1", $key ) );
				if ( $exists ) { $tot['skipped']++; continue; }

				$new = wp_insert_post( array(
					'post_type'    => AC_PT,
					'post_status'  => in_array( $ev->post_status, array( 'publish', 'draft', 'pending', 'private', 'future' ), true ) ? $ev->post_status : 'draft',
					'post_title'   => ac_clean_text( $ev->post_title ),
					'post_content' => $ev->post_content,
					'post_excerpt' => $ev->post_excerpt,
					'post_date'    => $ev->post_date,
					'post_name'    => $ri ? $ev->post_name . '-' . gmdate( 'Y-m-d', $se[0] ) : $ev->post_name,
				), true );
				if ( is_wp_error( $new ) ) { $log .= "! {$ev->post_title}: " . $new->get_error_message() . "\n"; continue; }

				$allday = 'yes' === get_post_meta( $eid, 'evcal_allday', true );
				update_post_meta( $new, '_ac_date', gmdate( 'Y-m-d', $se[0] ) );
				update_post_meta( $new, '_ac_time', $allday ? '' : gmdate( 'H:i', $se[0] ) );
				if ( $se[1] && gmdate( 'Y-m-d', $se[1] ) !== gmdate( 'Y-m-d', $se[0] ) ) update_post_meta( $new, '_ac_end_date', gmdate( 'Y-m-d', $se[1] ) );
				if ( $se[1] > $se[0] && ! $allday && 'yes' !== get_post_meta( $eid, 'evo_hide_endtime', true ) ) update_post_meta( $new, '_ac_end_time', gmdate( 'H:i', $se[1] ) );
				update_post_meta( $new, '_ac_allday', $allday ? '1' : '0' );
				update_post_meta( $new, '_ac_subtitle', ac_clean_text( get_post_meta( $eid, 'evcal_subtitle', true ) ) );

				$stato = (string) get_post_meta( $eid, 'am_stato', true );
				if ( ! $stato && 'cancelled' === get_post_meta( $eid, '_status', true ) ) $stato = 'annullato';
				if ( ! $stato && 'postponed' === get_post_meta( $eid, '_status', true ) ) $stato = 'rinviato';
				update_post_meta( $new, '_ac_status', $stato );
				$url = (string) get_post_meta( $eid, 'am_ticket_url', true );
				if ( ! $url ) $url = (string) get_post_meta( $eid, 'evcal_lmlink', true );
				update_post_meta( $new, '_ac_ticket_url', $url );
				update_post_meta( $new, '_ac_ticket_label', (string) get_post_meta( $eid, 'am_ticket_label', true ) );
				$col = (string) get_post_meta( $eid, 'evcal_event_color', true );
				$types = ac_imp_post_terms( $eid, 'event_type' );
				// colore dell'evento solo se la rassegna non ne ha uno
				$has_type_color = false;
				foreach ( $types as $tid ) if ( isset( $map['type'][ $tid ] ) && get_term_meta( $map['type'][ $tid ], 'ac_colore', true ) ) $has_type_color = true;
				if ( $col && ! $has_type_color ) update_post_meta( $new, '_ac_color', (string) sanitize_hex_color( '#' . ltrim( $col, '#' ) ) );

				$thumb = get_post_thumbnail_id( $eid );
				if ( $thumb ) set_post_thumbnail( $new, $thumb );

				$r = array();
				foreach ( $types as $tid ) if ( isset( $map['type'][ $tid ] ) ) $r[] = $map['type'][ $tid ];
				if ( $r ) wp_set_object_terms( $new, $r, AC_TAX_RASSEGNA );
				$l = array();
				foreach ( ac_imp_post_terms( $eid, 'event_location' ) as $tid ) if ( isset( $map['loc'][ $tid ] ) ) $l[] = $map['loc'][ $tid ];
				if ( $l ) wp_set_object_terms( $new, array( $l[0] ), AC_TAX_LUOGO );

				// Stagione dall'anno del concerto
				$year = gmdate( 'Y', $se[0] );
				$st   = term_exists( $year, AC_TAX_STAGIONE );
				if ( ! $st ) $st = wp_insert_term( $year, AC_TAX_STAGIONE, array( 'slug' => $year ) );
				if ( ! is_wp_error( $st ) ) wp_set_object_terms( $new, array( (int) $st['term_id'] ), AC_TAX_STAGIONE );

				update_post_meta( $new, '_ac_evo_key', $key );
				update_post_meta( $new, '_ac_evo_id', $eid );
				update_post_meta( $new, '_ac_evo_slug', $ev->post_name );
				ac_refresh_derived( $new );
				ac_apply_pdf_extraction( $new );
				$tot['created']++;
				$log .= '+ ' . gmdate( 'd/m/Y', $se[0] ) . ' ' . $ev->post_title . "\n";
			}
		}
		update_option( 'ac_import_tot', $tot, false );
		$done = min( count( $ids ), $offset + count( $batch ) );
		if ( $done >= count( $ids ) ) update_option( 'ac_imported', time() );
		wp_send_json_success( array(
			'done'        => $done,
			'total'       => count( $ids ),
			'created_tot' => $tot['created'],
			'skipped_tot' => $tot['skipped'],
			'log'         => $log,
		) );
	}
	wp_send_json_error( 'passo sconosciuto' );
} );
