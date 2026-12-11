<?php
/**
 * Pannello Impostazioni → Traduzioni:
 * chiave DeepL, consumo, termini da non tradurre, archivio delle traduzioni
 * (correggibili a mano) e traduzione in anticipo di pagine e concerti.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function () {
	add_options_page( __( 'Traduzioni', 'asolo-traduzioni' ), __( 'Traduzioni', 'asolo-traduzioni' ), 'manage_options', 'asolo-traduzioni', 'at_admin_page' );
} );

add_filter( 'plugin_action_links_asolo-traduzioni/asolo-traduzioni.php', function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=asolo-traduzioni' ) ) . '">' . esc_html__( 'Impostazioni', 'asolo-traduzioni' ) . '</a>' );
	return $links;
} );

function at_admin_url( $args = array() ) {
	return add_query_arg( $args, admin_url( 'options-general.php?page=asolo-traduzioni' ) );
}

/* ---------- Salvataggi ---------- */
add_action( 'admin_init', function () {
	if ( empty( $_POST['at_action'] ) || ! current_user_can( 'manage_options' ) ) return;
	check_admin_referer( 'at_admin' );
	$action = sanitize_key( wp_unslash( $_POST['at_action'] ) );
	global $wpdb;
	$t = $wpdb->prefix . 'at_strings';

	if ( 'settings' === $action ) {
		$o   = get_option( 'at_settings', array() );
		$key = isset( $_POST['at_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['at_key'] ) ) ) : '';
		if ( '' !== $key ) $o['key'] = $key;
		if ( ! empty( $_POST['at_key_remove'] ) ) $o['key'] = '';
		$o['limit'] = max( 0, (int) ( $_POST['at_limit'] ?? 450000 ) );
		$o['terms'] = isset( $_POST['at_terms'] ) ? sanitize_textarea_field( wp_unslash( $_POST['at_terms'] ) ) : '';
		$o['live']  = empty( $_POST['at_live'] ) ? '0' : '1';
		update_option( 'at_settings', $o, false );
		delete_option( 'at_last_error' );
		at_purge_page_cache();
		wp_safe_redirect( at_admin_url( array( 'msg' => 'saved' ) ) );
		exit;
	}
	if ( 'edit' === $action && ! empty( $_POST['hash'] ) ) {
		$hash = sanitize_key( wp_unslash( $_POST['hash'] ) );
		$tr   = wp_kses_post( wp_unslash( $_POST['tr'] ?? '' ) );
		$wpdb->update( $t, array( 'tr' => $tr, 'edited' => 1, 'updated' => current_time( 'mysql' ) ), array( 'hash' => $hash ) );
		at_purge_page_cache();
		wp_safe_redirect( at_admin_url( array( 'tab' => 'testi', 's' => sanitize_text_field( wp_unslash( $_POST['s'] ?? '' ) ), 'p' => (int) ( $_POST['p'] ?? 1 ), 'msg' => 'edited' ) ) );
		exit;
	}
	if ( 'delete' === $action && ! empty( $_POST['hash'] ) ) {
		$wpdb->delete( $t, array( 'hash' => sanitize_key( wp_unslash( $_POST['hash'] ) ) ) );
		at_purge_page_cache();
		wp_safe_redirect( at_admin_url( array( 'tab' => 'testi', 's' => sanitize_text_field( wp_unslash( $_POST['s'] ?? '' ) ), 'p' => (int) ( $_POST['p'] ?? 1 ), 'msg' => 'deleted' ) ) );
		exit;
	}
} );

/** Svuota la cache delle pagine, se c'è un plugin di cache che lo permette. */
function at_purge_page_cache() {
	if ( function_exists( 'sg_cachepress_purge_cache' ) ) sg_cachepress_purge_cache();
	if ( function_exists( 'rocket_clean_domain' ) ) rocket_clean_domain();
	if ( function_exists( 'w3tc_flush_all' ) ) w3tc_flush_all();
	if ( function_exists( 'wp_cache_clear_cache' ) ) wp_cache_clear_cache();
}

/* ---------- Consumo DeepL ---------- */
function at_deepl_usage() {
	if ( ! at_key() ) return new WP_Error( 'nokey', __( 'Chiave DeepL mancante.', 'asolo-traduzioni' ) );
	$res = wp_remote_get( at_endpoint( '/v2/usage' ), array( 'timeout' => 15, 'headers' => array( 'Authorization' => 'DeepL-Auth-Key ' . at_key() ) ) );
	if ( is_wp_error( $res ) ) return $res;
	$code = (int) wp_remote_retrieve_response_code( $res );
	if ( 403 === $code ) return new WP_Error( 'key', __( 'Chiave DeepL non valida.', 'asolo-traduzioni' ) );
	if ( 200 !== $code ) return new WP_Error( 'http', sprintf( __( 'Errore DeepL %d.', 'asolo-traduzioni' ), $code ) );
	return json_decode( wp_remote_retrieve_body( $res ), true );
}

/* ---------- Pagina ---------- */
function at_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'impostazioni'; // phpcs:ignore
	$tabs = array(
		'impostazioni' => __( 'Impostazioni', 'asolo-traduzioni' ),
		'anticipo'     => __( 'Traduci in anticipo', 'asolo-traduzioni' ),
		'testi'        => __( 'Testi tradotti', 'asolo-traduzioni' ),
	);
	$msgs = array(
		'saved'   => __( 'Impostazioni salvate.', 'asolo-traduzioni' ),
		'edited'  => __( 'Traduzione corretta. Non verrà più cambiata automaticamente.', 'asolo-traduzioni' ),
		'deleted' => __( 'Traduzione eliminata: verrà rifatta alla prossima visita della pagina in inglese.', 'asolo-traduzioni' ),
	);
	echo '<div class="wrap"><h1>' . esc_html__( 'Traduzioni', 'asolo-traduzioni' ) . '</h1>';
	$msg = isset( $_GET['msg'] ) ? sanitize_key( $_GET['msg'] ) : ''; // phpcs:ignore
	if ( isset( $msgs[ $msg ] ) ) echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msgs[ $msg ] ) . '</p></div>';
	echo '<nav class="nav-tab-wrapper">';
	foreach ( $tabs as $k => $label ) {
		printf( '<a href="%s" class="nav-tab%s">%s</a>', esc_url( at_admin_url( array( 'tab' => $k ) ) ), $k === $tab ? ' nav-tab-active' : '', esc_html( $label ) );
	}
	echo '</nav>';
	if ( 'anticipo' === $tab ) at_admin_pretranslate();
	elseif ( 'testi' === $tab ) at_admin_strings();
	else at_admin_settings();
	echo '</div>';
}

function at_admin_settings() {
	$key   = at_key();
	$err   = get_option( 'at_last_error' );
	$usage = $key ? at_deepl_usage() : null;
	?>
	<p><?php esc_html_e( 'Ogni pagina del sito è disponibile anche in inglese aggiungendo /en/ all\'indirizzo. I testi vengono tradotti da DeepL la prima volta e poi salvati: le visite successive non consumano caratteri.', 'asolo-traduzioni' ); ?></p>
	<?php if ( $err ) : ?>
		<div class="notice notice-error inline"><p><strong><?php esc_html_e( 'Ultimo errore', 'asolo-traduzioni' ); ?>:</strong> <?php echo esc_html( $err['msg'] . ' (' . $err['time'] . ')' ); ?></p></div>
	<?php endif; ?>
	<?php if ( is_wp_error( $usage ) ) : ?>
		<div class="notice notice-error inline"><p><?php echo esc_html( $usage->get_error_message() ); ?></p></div>
	<?php elseif ( is_array( $usage ) && isset( $usage['character_limit'] ) ) : ?>
		<div class="notice notice-success inline"><p>
			<?php
			printf(
				/* translators: 1: caratteri usati, 2: limite */
				esc_html__( 'Chiave valida. Consumo DeepL di questo mese: %1$s su %2$s caratteri.', 'asolo-traduzioni' ),
				esc_html( number_format_i18n( (int) $usage['character_count'] ) ),
				esc_html( number_format_i18n( (int) $usage['character_limit'] ) )
			);
			?>
		</p></div>
	<?php endif; ?>

	<form method="post">
		<?php wp_nonce_field( 'at_admin' ); ?>
		<input type="hidden" name="at_action" value="settings">
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="at_key"><?php esc_html_e( 'Chiave API DeepL', 'asolo-traduzioni' ); ?></label></th>
				<td>
					<input type="password" id="at_key" name="at_key" class="regular-text" autocomplete="new-password" value="" placeholder="<?php echo $key ? esc_attr( sprintf( __( 'Salvata (termina con …%s)', 'asolo-traduzioni' ), substr( $key, -6 ) ) ) : ''; ?>">
					<?php if ( $key ) : ?>
						<label style="margin-left:1em"><input type="checkbox" name="at_key_remove" value="1"> <?php esc_html_e( 'Rimuovi la chiave', 'asolo-traduzioni' ); ?></label>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'Lasciare vuoto per mantenere la chiave salvata. Le chiavi gratuite (DeepL API Free) terminano con ":fx".', 'asolo-traduzioni' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="at_limit"><?php esc_html_e( 'Limite mensile', 'asolo-traduzioni' ); ?></label></th>
				<td>
					<input type="number" id="at_limit" name="at_limit" min="0" step="1000" value="<?php echo esc_attr( at_month_limit() ); ?>"> <?php esc_html_e( 'caratteri', 'asolo-traduzioni' ); ?>
					<p class="description"><?php printf( esc_html__( 'Usati da questo sito nel mese in corso: %s. Il piano gratuito DeepL comprende 500.000 caratteri al mese: oltre il limite le pagine restano in italiano fino al mese successivo.', 'asolo-traduzioni' ), esc_html( number_format_i18n( at_month_used() ) ) ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Traduzione alla visita', 'asolo-traduzioni' ); ?></th>
				<td>
					<label><input type="checkbox" name="at_live" value="1" <?php checked( '1', (string) at_opt( 'live', '1' ) ); ?>> <?php esc_html_e( 'Traduci automaticamente i testi nuovi quando qualcuno apre una pagina in inglese', 'asolo-traduzioni' ); ?></label>
					<p class="description"><?php esc_html_e( 'Se disattivato, vengono mostrate solo le traduzioni già salvate (fatte in anticipo).', 'asolo-traduzioni' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="at_terms"><?php esc_html_e( 'Da non tradurre', 'asolo-traduzioni' ); ?></label></th>
				<td>
					<textarea id="at_terms" name="at_terms" rows="8" class="large-text code"><?php echo esc_textarea( implode( "\n", at_terms() ) ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Nomi propri da lasciare come sono, uno per riga. Vale per i testi tradotti da ora in poi.', 'asolo-traduzioni' ); ?></p>
				</td>
			</tr>
		</table>
		<?php submit_button( __( 'Salva', 'asolo-traduzioni' ) ); ?>
	</form>
	<?php
}

/* ---------- Testi tradotti ---------- */
function at_admin_strings() {
	global $wpdb;
	$t    = $wpdb->prefix . 'at_strings';
	$s    = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore
	$p    = max( 1, (int) ( $_GET['p'] ?? 1 ) ); // phpcs:ignore
	$per  = 25;
	$where = '1=1';
	$args  = array();
	if ( '' !== $s ) {
		$like  = '%' . $wpdb->esc_like( $s ) . '%';
		$where = '(src LIKE %s OR tr LIKE %s)';
		$args  = array( $like, $like );
	}
	$only_edited = ! empty( $_GET['corretti'] ); // phpcs:ignore
	if ( $only_edited ) $where .= ' AND edited = 1';
	$sql_count = "SELECT COUNT(*) FROM {$t} WHERE {$where}";
	$sql_rows  = "SELECT * FROM {$t} WHERE {$where} ORDER BY updated DESC LIMIT %d OFFSET %d";
	$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( $sql_count, $args ) ) : $wpdb->get_var( $sql_count ) ); // phpcs:ignore
	$rows  = $wpdb->get_results( $wpdb->prepare( $sql_rows, array_merge( $args, array( $per, ( $p - 1 ) * $per ) ) ) ); // phpcs:ignore
	$pages = max( 1, (int) ceil( $total / $per ) );
	?>
	<p><?php esc_html_e( 'Ogni riga è un blocco di testo del sito con la sua traduzione. Una traduzione corretta a mano non viene più cambiata. Se un testo italiano viene modificato nella pagina, la sua nuova versione viene tradotta di nuovo.', 'asolo-traduzioni' ); ?></p>
	<form method="get" style="margin:1em 0">
		<input type="hidden" name="page" value="asolo-traduzioni"><input type="hidden" name="tab" value="testi">
		<input type="search" name="s" value="<?php echo esc_attr( $s ); ?>" placeholder="<?php esc_attr_e( 'Cerca nel testo italiano o inglese', 'asolo-traduzioni' ); ?>" class="regular-text">
		<label style="margin:0 1em"><input type="checkbox" name="corretti" value="1" <?php checked( $only_edited ); ?>> <?php esc_html_e( 'Solo corretti a mano', 'asolo-traduzioni' ); ?></label>
		<?php submit_button( __( 'Cerca', 'asolo-traduzioni' ), 'secondary', '', false ); ?>
		<span style="margin-left:1em"><?php printf( esc_html( _n( '%s testo', '%s testi', $total, 'asolo-traduzioni' ) ), esc_html( number_format_i18n( $total ) ) ); ?></span>
	</form>
	<table class="widefat striped">
		<thead><tr><th style="width:42%"><?php esc_html_e( 'Italiano', 'asolo-traduzioni' ); ?></th><th><?php esc_html_e( 'Inglese', 'asolo-traduzioni' ); ?></th></tr></thead>
		<tbody>
		<?php if ( ! $rows ) : ?>
			<tr><td colspan="2"><?php esc_html_e( 'Nessun testo.', 'asolo-traduzioni' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $rows as $r ) : ?>
			<tr>
				<td><div style="max-height:12em;overflow:auto"><?php echo esc_html( wp_strip_all_tags( $r->src ) ); ?></div>
					<?php if ( $r->edited ) : ?><p><span class="dashicons dashicons-edit"></span> <em><?php esc_html_e( 'Corretto a mano', 'asolo-traduzioni' ); ?></em></p><?php endif; ?>
				</td>
				<td>
					<form method="post">
						<?php wp_nonce_field( 'at_admin' ); ?>
						<input type="hidden" name="hash" value="<?php echo esc_attr( $r->hash ); ?>">
						<input type="hidden" name="s" value="<?php echo esc_attr( $s ); ?>">
						<input type="hidden" name="p" value="<?php echo esc_attr( $p ); ?>">
						<textarea name="tr" rows="<?php echo esc_attr( min( 8, max( 2, (int) ceil( strlen( $r->tr ) / 90 ) ) ) ); ?>" class="large-text"><?php echo esc_textarea( $r->tr ); ?></textarea>
						<button class="button button-primary" name="at_action" value="edit"><?php esc_html_e( 'Salva correzione', 'asolo-traduzioni' ); ?></button>
						<button class="button-link button-link-delete" name="at_action" value="delete" style="margin-left:1em"><?php esc_html_e( 'Elimina (ritraduci)', 'asolo-traduzioni' ); ?></button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php if ( $pages > 1 ) : ?>
		<div class="tablenav"><div class="tablenav-pages">
			<?php
			echo wp_kses_post( paginate_links( array(
				'base'    => add_query_arg( 'p', '%#%', at_admin_url( array( 'tab' => 'testi', 's' => $s, 'corretti' => $only_edited ? 1 : null ) ) ),
				'format'  => '',
				'current' => $p,
				'total'   => $pages,
			) ) );
			?>
		</div></div>
	<?php endif; ?>
	<?php
}

/* ---------- Traduzione in anticipo ---------- */

/** Indirizzi italiani da tradurre: home, pagine pubblicate, concerti in programma. */
function at_pretranslate_urls() {
	$urls = array( home_url( '/' ) );
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC', 'fields' => 'ids' ) ) as $id ) {
		$urls[] = get_permalink( $id );
	}
	if ( post_type_exists( 'ac_concerto' ) ) {
		$now = function_exists( 'ac_now' ) ? ac_now() : time();
		$ids = get_posts( array(
			'post_type'   => 'ac_concerto',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => '_ac_start_ts',
			'orderby'     => 'meta_value_num',
			'order'       => 'ASC',
			'meta_query'  => array( array( 'key' => '_ac_start_ts', 'value' => $now - DAY_IN_SECONDS, 'compare' => '>=', 'type' => 'NUMERIC' ) ),
		) );
		foreach ( $ids as $id ) $urls[] = get_permalink( $id );
	}
	return array_values( array_unique( array_filter( $urls ) ) );
}

function at_admin_pretranslate() {
	$urls = at_pretranslate_urls();
	?>
	<p><?php esc_html_e( 'Traduce adesso la home, tutte le pagine pubblicate e i concerti in programma, così i visitatori trovano subito la versione inglese pronta. I concerti passati vengono tradotti alla prima visita. I testi già tradotti non consumano caratteri.', 'asolo-traduzioni' ); ?></p>
	<?php if ( ! at_key() ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'Prima inserire la chiave DeepL nella scheda Impostazioni.', 'asolo-traduzioni' ); ?></p></div>
	<?php endif; ?>
	<p><button type="button" class="button button-primary" id="at-go" <?php disabled( ! at_key() ); ?>><?php printf( esc_html__( 'Traduci %d indirizzi', 'asolo-traduzioni' ), count( $urls ) ); ?></button>
		<button type="button" class="button" id="at-stop" hidden><?php esc_html_e( 'Ferma', 'asolo-traduzioni' ); ?></button>
		<strong id="at-status" style="margin-left:1em"></strong></p>
	<ol id="at-log" style="max-height:28em;overflow:auto;background:#fff;border:1px solid #dcdcde;padding:.5em 2.5em;font-size:12px"></ol>
	<script>
	(function(){
		var urls = <?php echo wp_json_encode( $urls ); ?>, i = 0, stop = false, ok = 0, ko = 0;
		var go = document.getElementById('at-go'), st = document.getElementById('at-stop'), status = document.getElementById('at-status'), log = document.getElementById('at-log');
		function next(){
			if (stop || i >= urls.length) { go.disabled = false; st.hidden = true; status.textContent = (stop ? <?php echo wp_json_encode( __( 'Fermato', 'asolo-traduzioni' ) ); ?> : <?php echo wp_json_encode( __( 'Finito', 'asolo-traduzioni' ) ); ?>) + ': ' + ok + ' ok, ' + ko + ' ' + <?php echo wp_json_encode( __( 'con problemi', 'asolo-traduzioni' ) ); ?>; return; }
			var u = urls[i++]; status.textContent = i + ' / ' + urls.length;
			var fd = new FormData(); fd.append('action','at_pretranslate'); fd.append('_ajax_nonce', <?php echo wp_json_encode( wp_create_nonce( 'at_pre' ) ); ?>); fd.append('url', u);
			fetch(ajaxurl, {method:'POST', body:fd, credentials:'same-origin'}).then(function(r){ return r.json(); }).then(function(r){
				var li = document.createElement('li'); li.textContent = u + ' — ' + (r && r.data ? r.data : '?');
				if (r && r.success) { ok++; } else { ko++; li.style.color = '#b32d2e'; }
				log.appendChild(li); log.scrollTop = log.scrollHeight;
				if (r && !r.success && /limite|quota|chiave/i.test(r.data || '')) stop = true;
				next();
			}).catch(function(){ ko++; var li = document.createElement('li'); li.style.color = '#b32d2e'; li.textContent = u + ' — errore'; log.appendChild(li); next(); });
		}
		go.addEventListener('click', function(){ i = 0; ok = 0; ko = 0; stop = false; log.innerHTML = ''; go.disabled = true; st.hidden = false; next(); });
		st.addEventListener('click', function(){ stop = true; });
	})();
	</script>
	<?php
}

/**
 * Traduce un indirizzo: la pagina /en/ viene generata dal server stesso,
 * e i testi nuovi passano da DeepL e finiscono nell'archivio.
 */
add_action( 'wp_ajax_at_pretranslate', function () {
	check_ajax_referer( 'at_pre' );
	if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permesso negato' );
	$url  = esc_url_raw( wp_unslash( $_POST['url'] ?? '' ) );
	$home = untrailingslashit( get_option( 'home' ) );
	if ( 0 !== strpos( $url, $home ) ) wp_send_json_error( 'Indirizzo non valido' );
	delete_option( 'at_last_error' );
	$en  = add_query_arg( 'at_pre', time(), at_url( $url, 'en' ) ); // parametro: evita la cache delle pagine
	$res = wp_remote_get( $en, array( 'timeout' => 120, 'sslverify' => false, 'redirection' => 3, 'headers' => array( 'Cache-Control' => 'no-cache' ) ) );
	if ( is_wp_error( $res ) ) wp_send_json_error( $res->get_error_message() );
	$code = (int) wp_remote_retrieve_response_code( $res );
	$err  = get_option( 'at_last_error' );
	if ( $err ) wp_send_json_error( $err['msg'] );
	if ( 200 !== $code ) wp_send_json_error( 'Risposta ' . $code );
	wp_send_json_success( sprintf( 'ok (%s caratteri usati questo mese)', number_format_i18n( at_month_used() ) ) );
} );
