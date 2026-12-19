<?php
/**
 * Impostazioni → Accesso editori: l'amministratore decide cosa vedono gli editori.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function () {
	add_options_page(
		__( 'Accesso editori', 'asolo-editori' ),
		__( 'Accesso editori', 'asolo-editori' ),
		'manage_options',
		'ae-settings',
		'ae_page_settings'
	);
} );

add_filter( 'plugin_action_links_asolo-editori/asolo-editori.php', function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=ae-settings' ) ) . '">' . esc_html__( 'Impostazioni', 'asolo-editori' ) . '</a>' );
	return $links;
} );

/** Titolo leggibile di una voce di menu (senza contatori e HTML). */
function ae_menu_title( $t ) {
	$t = preg_replace( '/<span.*$/s', '', (string) $t );
	return trim( wp_strip_all_tags( $t ) );
}

/** Il ruolo ha il permesso (anche tramite i permessi "meta", es. i tag)? */
function ae_role_can( $role_obj, $cap ) {
	if ( ! $role_obj ) return false;
	if ( $role_obj->has_cap( $cap ) ) return true;
	$mapped = map_meta_cap( $cap, 0 );
	if ( ! $mapped || in_array( 'do_not_allow', $mapped, true ) || array( $cap ) === $mapped ) return false;
	foreach ( $mapped as $c ) if ( ! $role_obj->has_cap( $c ) ) return false;
	return true;
}

/* =========================================================
 * Salvataggio
 * ========================================================= */
add_action( 'admin_post_ae_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Permesso negato.', 'asolo-editori' ) );
	check_admin_referer( 'ae_save' );
	$in = isset( $_POST['ae'] ) ? wp_unslash( (array) $_POST['ae'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

	if ( ! empty( $_POST['ae_reset'] ) ) {
		delete_option( AE_OPTION );
		wp_safe_redirect( admin_url( 'options-general.php?page=ae-settings&ae_msg=reset' ) );
		exit;
	}

	$out  = ae_defaults();
	$role = isset( $in['role'] ) ? sanitize_key( $in['role'] ) : 'editor';
	$out['role'] = ( 'administrator' !== $role && get_role( $role ) ) ? $role : 'editor';

	foreach ( array_keys( ae_features() ) as $k ) $out['feat'][ $k ] = empty( $in['feat'][ $k ] ) ? 0 : 1;

	$out['menu_saved'] = 1;
	$out['menu']       = array();
	foreach ( (array) ( $in['menu'] ?? array() ) as $key ) {
		$key = sanitize_text_field( (string) $key );
		if ( preg_match( '/^[TS]:/', $key ) ) $out['menu'][] = $key;
	}

	$all = array_map( 'sanitize_key', (array) ( $in['boxes_all'] ?? array() ) );
	$on  = array_map( 'sanitize_key', (array) ( $in['boxes_on'] ?? array() ) );
	// Si conservano anche i riquadri nascosti che oggi non compaiono nell'elenco.
	$prev = (array) ae_settings()['boxes_off'];
	$out['boxes_off'] = array_values( array_unique( array_merge( array_diff( $prev, $all ), array_diff( $all, $on ) ) ) );

	update_option( AE_OPTION, $out, false );
	wp_safe_redirect( admin_url( 'options-general.php?page=ae-settings&ae_msg=ok' ) );
	exit;
} );

/* =========================================================
 * Pagina
 * ========================================================= */
function ae_page_settings() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	global $menu, $submenu;
	$s        = ae_settings();
	$role_obj = get_role( $s['role'] );
	$msg      = isset( $_GET['ae_msg'] ) ? sanitize_key( $_GET['ae_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$users    = count( get_users( array( 'role' => $s['role'], 'fields' => 'ID' ) ) );
	?>
	<div class="wrap ae-wrap">
		<h1><?php esc_html_e( 'Accesso editori', 'asolo-editori' ); ?></h1>
		<?php if ( 'ok' === $msg ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Impostazioni salvate.', 'asolo-editori' ); ?></p></div><?php endif; ?>
		<?php if ( 'reset' === $msg ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Ripristinate le impostazioni consigliate.', 'asolo-editori' ); ?></p></div><?php endif; ?>
		<p><?php esc_html_e( 'Qui scegli cosa vedono gli utenti del ruolo indicato. Gli amministratori vedono sempre tutto. Le voci non spuntate spariscono dal menu e non si aprono nemmeno scrivendo l\'indirizzo.', 'asolo-editori' ); ?></p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ae_save">
			<?php wp_nonce_field( 'ae_save' ); ?>

			<h2><?php esc_html_e( '1. Ruolo', 'asolo-editori' ); ?></h2>
			<p>
				<label><?php esc_html_e( 'Le limitazioni valgono per il ruolo', 'asolo-editori' ); ?>
					<select name="ae[role]">
						<?php foreach ( wp_roles()->get_names() as $slug => $name ) : if ( 'administrator' === $slug ) continue; ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $s['role'], $slug ); ?>><?php echo esc_html( translate_user_role( $name ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				&nbsp;<a href="<?php echo esc_url( admin_url( 'users.php?role=' . $s['role'] ) ); ?>"><?php echo esc_html( sprintf( _n( '%d utente con questo ruolo', '%d utenti con questo ruolo', $users, 'asolo-editori' ), $users ) ); ?></a>
			</p>

			<h2><?php esc_html_e( '2. Funzioni', 'asolo-editori' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Spunta per concedere.', 'asolo-editori' ); ?></p>
			<table class="form-table" role="presentation"><tbody>
				<?php foreach ( ae_features() as $k => $f ) : ?>
					<tr><th scope="row"><?php echo esc_html( $f['label'] ); ?></th><td>
						<label><input type="checkbox" name="ae[feat][<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ae_feature_on( $k ) ); ?>> <?php esc_html_e( 'Visibile agli editori', 'asolo-editori' ); ?></label>
						<p class="description"><?php echo esc_html( $f['desc'] ); ?></p>
					</td></tr>
				<?php endforeach; ?>
			</tbody></table>

			<h2><?php esc_html_e( '3. Menu della bacheca', 'asolo-editori' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Spunta le voci che gli editori possono vedere. Le voci nuove (per esempio di un plugin installato più avanti) restano nascoste finché non le spunti. Se togli la Bacheca, all\'accesso gli editori arrivano direttamente alla Panoramica dei concerti. Le voci in grigio richiedono permessi che il ruolo non ha: non compaiono comunque.', 'asolo-editori' ); ?></p>
			<div class="ae-menu">
				<?php
				foreach ( (array) $menu as $item ) :
					$top = isset( $item[2] ) ? $item[2] : '';
					if ( '' === $top || ( isset( $item[4] ) && false !== strpos( $item[4], 'wp-menu-separator' ) ) ) continue;
					if ( 'ae-settings' === $top ) continue;
					$title = ae_menu_title( $item[0] );
					if ( '' === $title ) continue;
					$can   = ae_role_can( $role_obj, $item[1] );
					$tkey  = ae_menu_key( $top );
					?>
					<div class="ae-top<?php echo $can ? '' : ' ae-cant'; ?>">
						<label><input type="checkbox" class="ae-top-cb" name="ae[menu][]" value="<?php echo esc_attr( $tkey ); ?>" <?php checked( ae_menu_allowed( $top ) ); ?>> <strong><?php echo esc_html( $title ); ?></strong></label>
						<?php if ( ! empty( $submenu[ $top ] ) ) : ?>
							<ul>
								<?php foreach ( $submenu[ $top ] as $sub ) :
									$stitle = ae_menu_title( $sub[0] );
									if ( '' === $stitle ) continue;
									$scan = ae_role_can( $role_obj, $sub[1] );
									?>
									<li class="<?php echo $scan ? '' : 'ae-cant'; ?>"><label><input type="checkbox" name="ae[menu][]" value="<?php echo esc_attr( ae_menu_key( $top, $sub[2] ) ); ?>" <?php checked( ae_menu_allowed( $top, $sub[2] ) ); ?>> <?php echo esc_html( $stitle ); ?></label></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>

			<h2><?php esc_html_e( '4. Altri riquadri nella modifica dei contenuti', 'asolo-editori' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Togli la spunta per nascondere un riquadro. I riquadri di AI, Yoast, revisioni e Brevo si gestiscono al punto 2. Un riquadro nascosto resta nel modulo, quindi i suoi dati non vengono cancellati quando l\'editore salva.', 'asolo-editori' ); ?></p>
			<?php
			$seen  = (array) get_option( AE_BOXES_OPTION, array() );
			$shown = false;
			foreach ( $seen as $screen_id => $boxes ) :
				$boxes = array_filter( (array) $boxes, function ( $id ) { return ! ae_box_locked( $id ) && ! ae_box_feature( $id ); }, ARRAY_FILTER_USE_KEY );
				if ( ! $boxes ) continue;
				$pto   = get_post_type_object( $screen_id );
				$label = $pto ? $pto->labels->name : $screen_id;
				$shown = true;
				?>
				<div class="ae-top">
					<strong><?php echo esc_html( $label ); ?></strong>
					<ul>
						<?php foreach ( $boxes as $id => $title ) : ?>
							<li><label>
								<input type="hidden" name="ae[boxes_all][]" value="<?php echo esc_attr( $id ); ?>">
								<input type="checkbox" name="ae[boxes_on][]" value="<?php echo esc_attr( $id ); ?>" <?php checked( ! in_array( $id, (array) $s['boxes_off'], true ) ); ?>> <?php echo esc_html( $title ); ?>
							</label></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
			<?php if ( ! $shown ) : ?>
				<p><em><?php esc_html_e( 'Apri una volta la modifica di un concerto, di un artista e di un articolo: i loro riquadri compariranno qui.', 'asolo-editori' ); ?></em></p>
			<?php endif; ?>

			<p class="submit">
				<?php submit_button( __( 'Salva le impostazioni', 'asolo-editori' ), 'primary', 'submit', false ); ?>
				&nbsp;<button type="submit" name="ae_reset" value="1" class="button" onclick="return confirm('<?php echo esc_js( __( 'Ripristinare le impostazioni consigliate?', 'asolo-editori' ) ); ?>');"><?php esc_html_e( 'Ripristina le impostazioni consigliate', 'asolo-editori' ); ?></button>
			</p>
		</form>
	</div>
	<style>
		.ae-wrap .ae-menu{columns:2 360px;column-gap:24px;max-width:1100px}
		.ae-wrap .ae-top{break-inside:avoid;background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:10px 12px;margin:0 0 10px;max-width:520px}
		.ae-wrap .ae-top ul{margin:6px 0 0 24px}
		.ae-wrap .ae-top li{margin:2px 0}
		.ae-wrap .ae-cant,.ae-wrap .ae-cant label{color:#a7aaad}
		.ae-wrap .ae-off ul{opacity:.45}
	</style>
	<script>
	(function(){
		document.querySelectorAll('.ae-top-cb').forEach(function(cb){
			var box = cb.closest('.ae-top');
			var sync = function(){ box.classList.toggle('ae-off', !cb.checked); };
			cb.addEventListener('change', sync); sync();
		});
	})();
	</script>
	<?php
}
