<?php
/**
 * Concerti → Mappa luoghi: coordinate dei luoghi da OpenStreetMap (Nominatim).
 * - Luoghi con indirizzo: coordinate salvate subito.
 * - Luoghi senza indirizzo: la posizione trovata dal nome è solo una proposta, da confermare.
 * Nulla viene inventato: i luoghi senza posizione restano fuori dalla mappa e sono elencati qui.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function () {
	add_submenu_page( AC_MENU, 'Mappa dei luoghi', 'Mappa luoghi', 'manage_options', 'ac-map', 'ac_page_map' );
}, 20 );

/** Cerca un indirizzo su Nominatim (al massimo una richiesta al secondo). */
function ac_geo_search( $q ) {
	$last = (float) get_transient( 'ac_geo_last' );
	$wait = 1.1 - ( microtime( true ) - $last );
	if ( $wait > 0 ) usleep( (int) ( $wait * 1000000 ) );
	set_transient( 'ac_geo_last', microtime( true ), 60 );
	$url = add_query_arg( array( 'format' => 'jsonv2', 'limit' => 1, 'countrycodes' => 'it', 'accept-language' => 'it', 'q' => $q ), 'https://nominatim.openstreetmap.org/search' );
	$r   = wp_remote_get( $url, array( 'timeout' => 20, 'user-agent' => 'AsoloConcerti/' . AC_VERSION . ' (WordPress plugin; venue map)' ) );
	if ( is_wp_error( $r ) ) return $r;
	$code = (int) wp_remote_retrieve_response_code( $r );
	if ( 200 !== $code ) return new WP_Error( 'http', 'OpenStreetMap ha risposto con errore ' . $code );
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( empty( $j[0]['lat'] ) ) return null;
	return array( 'lat' => (float) $j[0]['lat'], 'lng' => (float) $j[0]['lon'], 'nome' => (string) $j[0]['display_name'], 'tipo' => (string) ( $j[0]['addresstype'] ?? $j[0]['type'] ?? '' ) );
}

/** Nome del luogo ripulito per la ricerca ("Chiesa di San Donato - Cittadella (PD)" → "Chiesa di San Donato, Cittadella"). */
function ac_geo_name_query( $name ) {
	$n = ac_clean_text( $name );
	$n = preg_replace( '/\(([A-Z]{2})\)/', '', $n );
	$n = str_replace( array( ' - ', ' – ', ' — ' ), ', ', $n );
	return trim( preg_replace( '/\s+/', ' ', $n ), ' ,' );
}

/**
 * Cerca la posizione di un luogo. Ritorna 'ok' (salvata), 'proposta', 'nessuna' o un messaggio d'errore.
 */
function ac_geo_venue( $term_id ) {
	$t = get_term( $term_id, AC_TAX_LUOGO );
	if ( ! $t || is_wp_error( $t ) ) return 'nessuna';
	update_term_meta( $term_id, 'ac_geo_tried', gmdate( 'Y-m-d' ) );
	$ind  = trim( (string) get_term_meta( $term_id, 'ac_indirizzo', true ) );
	$city = trim( (string) get_term_meta( $term_id, 'ac_citta', true ) );
	if ( $ind ) {
		$res = ac_geo_search( $ind . ( $city ? ', ' . $city : '' ) );
		if ( is_wp_error( $res ) ) return $res->get_error_message();
		if ( $res && ! in_array( $res['tipo'], array( 'city', 'town', 'village', 'municipality', 'county', 'state', 'region', 'country' ), true ) ) {
			update_term_meta( $term_id, 'ac_lat', round( $res['lat'], 6 ) );
			update_term_meta( $term_id, 'ac_lng', round( $res['lng'], 6 ) );
			update_term_meta( $term_id, 'ac_geo_src', 'indirizzo: ' . $res['nome'] );
			delete_term_meta( $term_id, 'ac_geo_prop' );
			return 'ok';
		}
	}
	// Dal nome del luogo (ed eventuale città): solo proposta.
	$q   = ac_geo_name_query( $t->name ) . ( $city && false === stripos( $t->name, $city ) ? ', ' . $city : '' );
	$res = ac_geo_search( $q );
	if ( is_wp_error( $res ) ) return $res->get_error_message();
	if ( ! $res ) return 'nessuna';
	update_term_meta( $term_id, 'ac_geo_prop', wp_json_encode( $res ) );
	return 'proposta';
}

/** Luoghi con concerti, divisi per stato. */
function ac_geo_lists() {
	$terms = get_terms( array( 'taxonomy' => AC_TAX_LUOGO, 'hide_empty' => true, 'orderby' => 'name' ) );
	$l     = array( 'ok' => array(), 'prop' => array(), 'todo' => array(), 'none' => array() );
	foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
		if ( function_exists( 'ac_venue_coords' ) && ac_venue_coords( $t->term_id ) ) $l['ok'][] = $t;
		elseif ( get_term_meta( $t->term_id, 'ac_geo_prop', true ) ) $l['prop'][] = $t;
		elseif ( ! get_term_meta( $t->term_id, 'ac_geo_tried', true ) ) $l['todo'][] = $t;
		else $l['none'][] = $t;
	}
	return $l;
}

add_action( 'wp_ajax_ac_geo_one', function () {
	check_ajax_referer( 'ac_geo' );
	if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permesso negato.' );
	$id = absint( $_POST['id'] ?? 0 );
	if ( ! empty( $_POST['retry'] ) ) delete_term_meta( $id, 'ac_geo_tried' );
	$r  = ac_geo_venue( $id );
	delete_transient( 'ac_map_data' );
	wp_send_json_success( $r );
} );

add_action( 'wp_ajax_ac_geo_decide', function () {
	check_ajax_referer( 'ac_geo' );
	if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permesso negato.' );
	$id   = absint( $_POST['id'] ?? 0 );
	$prop = json_decode( (string) get_term_meta( $id, 'ac_geo_prop', true ), true );
	if ( 'si' === ( $_POST['scelta'] ?? '' ) && $prop ) {
		update_term_meta( $id, 'ac_lat', round( (float) $prop['lat'], 6 ) );
		update_term_meta( $id, 'ac_lng', round( (float) $prop['lng'], 6 ) );
		update_term_meta( $id, 'ac_geo_src', 'confermata: ' . $prop['nome'] );
	}
	delete_term_meta( $id, 'ac_geo_prop' );
	delete_transient( 'ac_map_data' );
	wp_send_json_success();
} );

function ac_page_map() {
	$l     = ac_geo_lists();
	$nonce = wp_create_nonce( 'ac_geo' );
	$edit  = function ( $t ) { return esc_url( get_edit_term_link( $t->term_id, AC_TAX_LUOGO, AC_PT ) ); };
	?>
	<div class="wrap">
		<h1>Mappa dei luoghi</h1>
		<p>La mappa interattiva (shortcode <code>[mappa_luoghi]</code>) mostra solo i luoghi con coordinate. Le coordinate si cercano su OpenStreetMap: con l'indirizzo vengono salvate subito, con il solo nome sono una proposta da confermare. Si possono anche scrivere a mano nella scheda del luogo (Latitudine e Longitudine).</p>
		<p><strong><?php echo count( $l['ok'] ); ?></strong> luoghi sulla mappa · <strong><?php echo count( $l['prop'] ); ?></strong> proposte da confermare · <strong><?php echo count( $l['todo'] ); ?></strong> da cercare · <strong><?php echo count( $l['none'] ); ?></strong> senza posizione</p>
		<?php if ( $l['todo'] ) : ?>
			<p><button class="button button-primary" id="ac-geo-go" data-ids="<?php echo esc_attr( wp_json_encode( wp_list_pluck( $l['todo'], 'term_id' ) ) ); ?>">Cerca le coordinate di <?php echo count( $l['todo'] ); ?> luoghi</button> <span id="ac-geo-st"></span></p>
			<p class="description">Circa un secondo per luogo (regole di OpenStreetMap). Puoi lasciare la pagina aperta e continuare dopo.</p>
		<?php endif; ?>

		<?php if ( $l['prop'] ) : ?>
		<h2>Proposte da confermare</h2>
		<table class="widefat striped"><thead><tr><th>Luogo</th><th>Posizione trovata</th><th style="width:220px"></th></tr></thead><tbody>
		<?php foreach ( $l['prop'] as $t ) : $p = json_decode( (string) get_term_meta( $t->term_id, 'ac_geo_prop', true ), true ); ?>
			<tr><td><a href="<?php echo $edit( $t ); // phpcs:ignore ?>"><?php echo esc_html( ac_clean_text( $t->name ) ); ?></a> <small>(<?php echo (int) $t->count; ?>)</small></td>
				<td><?php echo esc_html( $p['nome'] ?? '' ); ?> · <a href="<?php echo esc_url( 'https://www.openstreetmap.org/?mlat=' . ( $p['lat'] ?? 0 ) . '&mlon=' . ( $p['lng'] ?? 0 ) . '#map=17/' . ( $p['lat'] ?? 0 ) . '/' . ( $p['lng'] ?? 0 ) ); ?>" target="_blank" rel="noopener">vedi sulla mappa</a></td>
				<td><button class="button button-primary ac-geo-dec" data-id="<?php echo (int) $t->term_id; ?>" data-s="si">Conferma</button> <button class="button ac-geo-dec" data-id="<?php echo (int) $t->term_id; ?>" data-s="no">Scarta</button></td></tr>
		<?php endforeach; ?>
		</tbody></table>
		<?php endif; ?>

		<?php if ( $l['none'] ) : ?>
		<h2>Luoghi senza posizione</h2>
		<p>Non trovati né dall'indirizzo né dal nome, oppure proposta scartata. Completa indirizzo e città nella scheda del luogo e premi "Riprova", oppure scrivi le coordinate a mano.</p>
		<table class="widefat striped"><thead><tr><th>Luogo</th><th>Indirizzo</th><th>Concerti</th><th></th></tr></thead><tbody>
		<?php foreach ( $l['none'] as $t ) : ?>
			<tr><td><a href="<?php echo $edit( $t ); // phpcs:ignore ?>"><?php echo esc_html( ac_clean_text( $t->name ) ); ?></a></td>
				<td><?php echo esc_html( trim( get_term_meta( $t->term_id, 'ac_indirizzo', true ) . ' ' . get_term_meta( $t->term_id, 'ac_citta', true ) ) ?: '—' ); ?></td>
				<td><?php echo (int) $t->count; ?></td>
				<td><button class="button ac-geo-retry" data-id="<?php echo (int) $t->term_id; ?>">Riprova</button></td></tr>
		<?php endforeach; ?>
		</tbody></table>
		<?php endif; ?>
	</div>
	<script>
	(function(){
		var nonce = <?php echo wp_json_encode( $nonce ); ?>;
		function post(d){ var f = new FormData(); f.append('_ajax_nonce', nonce); for (var k in d) f.append(k, d[k]); return fetch(ajaxurl, {method:'POST', body:f, credentials:'same-origin'}).then(function(r){ return r.json(); }); }
		var go = document.getElementById('ac-geo-go');
		if (go) go.addEventListener('click', function(){
			var ids = JSON.parse(go.dataset.ids), i = 0, st = document.getElementById('ac-geo-st'), c = {ok:0, proposta:0, nessuna:0};
			go.disabled = true;
			(function next(){
				if (i >= ids.length) { st.textContent = 'Finito: ' + c.ok + ' salvati, ' + c.proposta + ' proposte, ' + c.nessuna + ' non trovati. Ricarico…'; setTimeout(function(){ location.reload(); }, 1500); return; }
				st.textContent = (i + 1) + ' / ' + ids.length;
				post({action:'ac_geo_one', id: ids[i++]}).then(function(r){ var k = r && r.data; if (typeof k === 'string' && c.hasOwnProperty(k)) c[k]++; else if (typeof k === 'string') { st.textContent = 'Interrotto: ' + k; go.disabled = false; return; } next(); }).catch(next);
			})();
		});
		document.querySelectorAll('.ac-geo-dec').forEach(function(b){ b.addEventListener('click', function(){ b.closest('tr').style.opacity = .4; post({action:'ac_geo_decide', id:b.dataset.id, scelta:b.dataset.s}).then(function(){ b.closest('tr').remove(); }); }); });
		document.querySelectorAll('.ac-geo-retry').forEach(function(b){ b.addEventListener('click', function(){ b.disabled = true; b.textContent = '…'; post({action:'ac_geo_one', id:b.dataset.id, retry:1}).then(function(r){ b.textContent = r && r.data === 'ok' ? 'Salvato ✓' : (r && r.data === 'proposta' ? 'Proposta: ricarica' : 'Non trovato'); }); }); });
	})();
	</script>
	<?php
}
