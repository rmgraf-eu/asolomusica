<?php
/**
 * Lista d'attesa: tabella, modulo pubblico, invio, email.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function ac_waitlist_table() {
	global $wpdb;
	return $wpdb->prefix . 'ac_waitlist';
}

function ac_waitlist_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t   = ac_waitlist_table();
	$cs  = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE $t (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		concert_id bigint(20) unsigned NOT NULL DEFAULT 0,
		nome varchar(190) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		telefono varchar(50) NOT NULL DEFAULT '',
		posti smallint(5) unsigned NOT NULL DEFAULT 1,
		note text NULL,
		stato varchar(20) NOT NULL DEFAULT 'nuova',
		created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (id),
		KEY concert_id (concert_id),
		KEY stato (stato)
	) $cs;" );
}

function ac_waitlist_states() {
	return array(
		'nuova'      => 'Nuova',
		'contattata' => 'Contattata',
		'confermata' => 'Posto assegnato',
		'annullata'  => 'Annullata',
	);
}

/** La lista d'attesa è aperta per questo concerto? */
function ac_waitlist_open_for( $post_id, $stato = null ) {
	if ( ! ac_opt( 'wl_enabled' ) ) return false;
	$mode = (string) get_post_meta( $post_id, '_ac_waitlist', true ); // '', 'on', 'off'
	if ( 'off' === $mode ) return false;
	$end = (int) get_post_meta( $post_id, '_ac_end_ts', true );
	if ( $end && $end < ac_now() ) return false;
	if ( 'on' === $mode ) return true;
	if ( null === $stato ) {
		$stato = (string) get_post_meta( $post_id, '_ac_status', true );
		if ( '' === $stato ) $stato = ac_opt( 'default_status' );
	}
	return ac_opt( 'wl_auto_soldout' ) && 'soldout' === $stato;
}

/** Numero di richieste per un concerto (o tutte, per stato). */
function ac_waitlist_count( $concert_id = 0, $stato = '' ) {
	global $wpdb;
	$t     = ac_waitlist_table();
	$where = array( '1=1' );
	$vals  = array();
	if ( $concert_id ) { $where[] = 'concert_id = %d'; $vals[] = (int) $concert_id; }
	if ( $stato ) { $where[] = 'stato = %s'; $vals[] = $stato; }
	$sql = "SELECT COUNT(*) FROM $t WHERE " . implode( ' AND ', $where );
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	return (int) ( $vals ? $wpdb->get_var( $wpdb->prepare( $sql, $vals ) ) : $wpdb->get_var( $sql ) );
}

/** Modulo pubblico. */
function ac_render_waitlist_form( $ev, $force = false ) {
	if ( ! $ev || ( ! $ev['waitlist'] && ! $force ) ) return;
	$id   = (int) $ev['id'];
	$max  = max( 1, (int) ac_opt( 'wl_max_seats' ) );
	$done = isset( $_GET['ac_wl'], $_GET['ac_c'] ) && (int) $_GET['ac_c'] === $id; // phpcs:ignore
	$res  = $done ? sanitize_key( $_GET['ac_wl'] ) : ''; // phpcs:ignore
	$errs = array(
		'dati'    => 'Controlla nome ed email.',
		'privacy' => 'Per continuare devi accettare il trattamento dei dati.',
		'chiusa'  => "La lista d'attesa per questo concerto è chiusa.",
		'troppe'  => 'Hai già inviato diverse richieste: riprova più tardi.',
		'spam'    => "Non è stato possibile inviare la richiesta. Riprova tra qualche secondo.",
	);
	?>
	<section class="ac-waitlist" id="lista-attesa" style="--accent: <?php echo esc_attr( $ev['colore'] ); ?>">
		<h2 class="ac-block-title"><?php echo esc_html( ac_opt( 'wl_title' ) ); ?></h2>
		<?php if ( 'ok' === $res ) : ?>
			<p class="ac-wl-msg ac-wl-ok"><?php echo esc_html( ac_opt( 'wl_ok' ) ); ?></p>
		<?php else : ?>
			<?php if ( ac_opt( 'wl_intro' ) ) : ?><p class="ac-wl-intro"><?php echo esc_html( ac_opt( 'wl_intro' ) ); ?></p><?php endif; ?>
			<?php if ( $res && isset( $errs[ sanitize_key( $_GET['ac_e'] ?? '' ) ] ) ) : // phpcs:ignore ?>
				<p class="ac-wl-msg ac-wl-err"><?php echo esc_html( $errs[ sanitize_key( $_GET['ac_e'] ) ] ); // phpcs:ignore ?></p>
			<?php endif; ?>
			<form class="ac-wl-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ac_waitlist">
				<input type="hidden" name="ac_concert" value="<?php echo $id; ?>">
				<input type="hidden" name="ac_t" value="<?php echo esc_attr( time() ); ?>">
				<div class="ac-hp" aria-hidden="true"><label>Lascia vuoto <input type="text" name="ac_sito" tabindex="-1" autocomplete="off"></label></div>
				<p><label for="ac-wl-nome-<?php echo $id; ?>">Nome e cognome *</label><input id="ac-wl-nome-<?php echo $id; ?>" type="text" name="ac_nome" required autocomplete="name"></p>
				<p><label for="ac-wl-email-<?php echo $id; ?>">Email *</label><input id="ac-wl-email-<?php echo $id; ?>" type="email" name="ac_email" required autocomplete="email"></p>
				<p><label for="ac-wl-tel-<?php echo $id; ?>">Telefono</label><input id="ac-wl-tel-<?php echo $id; ?>" type="tel" name="ac_tel" autocomplete="tel"></p>
				<p><label for="ac-wl-posti-<?php echo $id; ?>">Posti</label><select id="ac-wl-posti-<?php echo $id; ?>" name="ac_posti"><?php for ( $i = 1; $i <= $max; $i++ ) echo '<option value="' . $i . '">' . $i . '</option>'; ?></select></p>
				<p class="ac-wl-full"><label for="ac-wl-note-<?php echo $id; ?>">Note</label><textarea id="ac-wl-note-<?php echo $id; ?>" name="ac_note" rows="2"></textarea></p>
				<p class="ac-wl-full ac-wl-privacy"><label><input type="checkbox" name="ac_privacy" value="1" required> <?php echo esc_html( ac_opt( 'wl_privacy' ) ); ?><?php if ( get_privacy_policy_url() ) : ?> (<a href="<?php echo esc_url( get_privacy_policy_url() ); ?>" target="_blank">privacy</a>)<?php endif; ?></label></p>
				<p class="ac-wl-full"><button type="submit" class="btn btn-dark"><?php echo esc_html( ac_opt( 'btn_waitlist' ) ); ?></button></p>
			</form>
		<?php endif; ?>
	</section>
	<?php
}

/** Ricezione del modulo. */
function ac_waitlist_handle() {
	$p    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
	$cid  = isset( $p['ac_concert'] ) ? absint( $p['ac_concert'] ) : 0;
	$back = $cid ? get_permalink( $cid ) : home_url( '/' );
	$fail = function ( $code ) use ( $back, $cid ) {
		wp_safe_redirect( add_query_arg( array( 'ac_wl' => 'err', 'ac_e' => $code, 'ac_c' => $cid ), $back ) . '#lista-attesa' );
		exit;
	};

	// Anti-spam: campo trappola e tempo minimo di compilazione
	$t = isset( $p['ac_t'] ) ? (int) $p['ac_t'] : 0;
	if ( ! empty( $p['ac_sito'] ) || ! $t || ( time() - $t ) < 3 || ( time() - $t ) > 3 * DAY_IN_SECONDS ) $fail( 'spam' );

	$post = get_post( $cid );
	if ( ! $post || AC_PT !== $post->post_type || 'publish' !== $post->post_status || ! ac_waitlist_open_for( $cid ) ) $fail( 'chiusa' );

	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'ac_wl_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 5 ) $fail( 'troppe' );

	$nome  = isset( $p['ac_nome'] ) ? sanitize_text_field( $p['ac_nome'] ) : '';
	$email = isset( $p['ac_email'] ) ? sanitize_email( $p['ac_email'] ) : '';
	if ( '' === $nome || ! is_email( $email ) ) $fail( 'dati' );
	if ( empty( $p['ac_privacy'] ) ) $fail( 'privacy' );
	$posti = isset( $p['ac_posti'] ) ? max( 1, min( (int) ac_opt( 'wl_max_seats' ), (int) $p['ac_posti'] ) ) : 1;
	$tel   = isset( $p['ac_tel'] ) ? sanitize_text_field( $p['ac_tel'] ) : '';
	$note  = isset( $p['ac_note'] ) ? sanitize_textarea_field( $p['ac_note'] ) : '';

	global $wpdb;
	$wpdb->insert( ac_waitlist_table(), array(
		'concert_id' => $cid,
		'nome'       => $nome,
		'email'      => $email,
		'telefono'   => $tel,
		'posti'      => $posti,
		'note'       => $note,
		'stato'      => 'nuova',
		'created'    => current_time( 'mysql' ),
	) );
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );

	$ev   = ac_build( $cid );
	$data = $ev ? ac_human_date( $ev['start'] ) . ( $ev['ora'] ? ', ore ' . $ev['ora'] : '' ) : '';
	$repl = array(
		'{nome}'     => $nome,
		'{posti}'    => $posti,
		'{concerto}' => get_the_title( $cid ),
		'{data}'     => $data,
		'{sito}'     => get_bloginfo( 'name' ),
	);

	// Avviso all'associazione
	$to = array_filter( array_map( 'trim', explode( ',', (string) ac_opt( 'wl_notify' ) ) ), 'is_email' );
	if ( $to ) {
		$body  = "Nuova richiesta in lista d'attesa\n\n";
		$body .= 'Concerto: ' . get_the_title( $cid ) . ' — ' . $data . "\n";
		$body .= "Nome: $nome\nEmail: $email\nTelefono: $tel\nPosti: $posti\n";
		if ( $note ) $body .= "Note: $note\n";
		$body .= "\nTutte le richieste: " . admin_url( 'edit.php?post_type=' . AC_PT . '&page=ac-waitlist&concert=' . $cid );
		wp_mail( $to, "Lista d'attesa: " . get_the_title( $cid ), $body, array( 'Reply-To: ' . $nome . ' <' . $email . '>' ) );
	}
	// Conferma al richiedente
	wp_mail( $email, strtr( ac_opt( 'wl_mail_subject' ), $repl ), strtr( ac_opt( 'wl_mail_body' ), $repl ) );

	wp_safe_redirect( add_query_arg( array( 'ac_wl' => 'ok', 'ac_c' => $cid ), $back ) . '#lista-attesa' );
	exit;
}
add_action( 'admin_post_nopriv_ac_waitlist', 'ac_waitlist_handle' );
add_action( 'admin_post_ac_waitlist', 'ac_waitlist_handle' );
