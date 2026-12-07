<?php
/**
 * Campi extra in amministrazione:
 * - Rassegne (categorie EventON "event_type"): colore, nome breve, riga info, testo, immagine, home, ordine, link
 * - Eventi (EventON): riquadro "Biglietti" con stato, link e testo pulsante, luogo di riserva
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* =========================================================
 * Rassegne
 * ========================================================= */

function am_term_fields_values( $term_id = 0 ) {
	$keys = array( 'am_colore', 'am_breve', 'am_meta', 'am_testo', 'am_img', 'am_home', 'am_order', 'am_url' );
	$v    = array();
	foreach ( $keys as $k ) $v[ $k ] = $term_id ? get_term_meta( $term_id, $k, true ) : '';
	return $v;
}

function am_term_fields_html( $v, $table = false ) {
	$img_url = $v['am_img'] ? wp_get_attachment_image_url( (int) $v['am_img'], 'medium' ) : '';
	$rows    = array(
		'am_colore' => array( 'Colore della rassegna', '<input type="text" name="am_colore" value="' . esc_attr( $v['am_colore'] ) . '" class="am-color" data-default-color="#7a1f2d">' ),
		'am_breve'  => array( 'Nome breve', '<input type="text" name="am_breve" value="' . esc_attr( $v['am_breve'] ) . '" class="regular-text"><p class="description">Usato nei filtri del calendario (es. "Lo Squero").</p>' ),
		'am_meta'   => array( 'Riga informativa', '<input type="text" name="am_meta" value="' . esc_attr( $v['am_meta'] ) . '" class="regular-text"><p class="description">Es. "XI Edizione · Venezia".</p>' ),
		'am_testo'  => array( 'Testo per la home', '<textarea name="am_testo" rows="3" class="large-text">' . esc_textarea( $v['am_testo'] ) . '</textarea><p class="description">Vuoto = usa la descrizione della categoria.</p>' ),
		'am_img'    => array( 'Immagine', '<div class="am-media"><input type="hidden" name="am_img" value="' . esc_attr( $v['am_img'] ) . '"><div class="am-media-preview">' . ( $img_url ? '<img src="' . esc_url( $img_url ) . '" style="max-width:240px;height:auto;display:block;margin-bottom:8px">' : '' ) . '</div><button type="button" class="button am-media-pick">Scegli immagine</button> <button type="button" class="button-link am-media-clear">Rimuovi</button></div><p class="description">Senza immagine viene usato uno sfondo grafico con l\'iniziale.</p>' ),
		'am_home'   => array( 'Mostra in home', '<label><input type="checkbox" name="am_home" value="1"' . checked( '1', (string) $v['am_home'], false ) . '> Mostra questa rassegna nella sezione "Rassegne" della home</label>' ),
		'am_order'  => array( 'Ordine', '<input type="number" name="am_order" value="' . esc_attr( (string) $v['am_order'] ) . '" class="small-text"><p class="description">Numero più basso = più in alto.</p>' ),
		'am_url'    => array( 'Link della scheda', '<input type="url" name="am_url" value="' . esc_attr( $v['am_url'] ) . '" class="regular-text"><p class="description">Vuoto = pagina della rassegna con i suoi concerti.</p>' ),
	);
	wp_nonce_field( 'am_term_save', 'am_term_nonce' );
	foreach ( $rows as $k => $r ) {
		if ( $table ) {
			echo '<tr class="form-field"><th scope="row"><label>' . esc_html( $r[0] ) . '</label></th><td>' . $r[1] . '</td></tr>'; // phpcs:ignore
		} else {
			echo '<div class="form-field"><label>' . esc_html( $r[0] ) . '</label>' . $r[1] . '</div>'; // phpcs:ignore
		}
	}
}

add_action( 'init', function () {
	add_action( AM_EV_TAX . '_add_form_fields', function () {
		echo '<h3 style="margin-top:2em">Aspetto nel sito (tema Asolo Musica)</h3>';
		am_term_fields_html( am_term_fields_values() );
	} );
	add_action( AM_EV_TAX . '_edit_form_fields', function ( $term ) {
		echo '<tr><th colspan="2"><h2 style="margin:1em 0 0">Aspetto nel sito (tema Asolo Musica)</h2></th></tr>';
		am_term_fields_html( am_term_fields_values( $term->term_id ), true );
	} );
	add_action( 'created_' . AM_EV_TAX, 'am_term_save' );
	add_action( 'edited_' . AM_EV_TAX, 'am_term_save' );

	add_filter( 'manage_edit-' . AM_EV_TAX . '_columns', function ( $c ) {
		$new = array();
		foreach ( $c as $k => $v ) {
			if ( 'name' === $k ) $new['am_col'] = '';
			$new[ $k ] = $v;
		}
		$new['am_home'] = 'Home';
		return $new;
	} );
	add_filter( 'manage_' . AM_EV_TAX . '_custom_column', function ( $out, $col, $term_id ) {
		if ( 'am_col' === $col ) {
			$c = get_term_meta( $term_id, 'am_colore', true );
			return $c ? '<span style="display:inline-block;width:16px;height:16px;border-radius:50%;background:' . esc_attr( $c ) . '"></span>' : '';
		}
		if ( 'am_home' === $col ) {
			return '1' === (string) get_term_meta( $term_id, 'am_home', true ) ? '✓ (' . (int) get_term_meta( $term_id, 'am_order', true ) . ')' : '—';
		}
		return $out;
	}, 10, 3 );
}, 20 );

function am_term_save( $term_id ) {
	if ( ! isset( $_POST['am_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['am_term_nonce'] ) ), 'am_term_save' ) ) return;
	$p = wp_unslash( $_POST );
	update_term_meta( $term_id, 'am_colore', isset( $p['am_colore'] ) ? (string) sanitize_hex_color( $p['am_colore'] ) : '' );
	update_term_meta( $term_id, 'am_breve', isset( $p['am_breve'] ) ? sanitize_text_field( $p['am_breve'] ) : '' );
	update_term_meta( $term_id, 'am_meta', isset( $p['am_meta'] ) ? sanitize_text_field( $p['am_meta'] ) : '' );
	update_term_meta( $term_id, 'am_testo', isset( $p['am_testo'] ) ? sanitize_textarea_field( $p['am_testo'] ) : '' );
	update_term_meta( $term_id, 'am_img', isset( $p['am_img'] ) ? absint( $p['am_img'] ) : 0 );
	update_term_meta( $term_id, 'am_home', ! empty( $p['am_home'] ) ? '1' : '0' );
	update_term_meta( $term_id, 'am_order', isset( $p['am_order'] ) ? intval( $p['am_order'] ) : 0 );
	update_term_meta( $term_id, 'am_url', isset( $p['am_url'] ) ? esc_url_raw( $p['am_url'] ) : '' );
}

/* =========================================================
 * Eventi: riquadro "Biglietti"
 * ========================================================= */

add_action( 'add_meta_boxes', function () {
	if ( ! post_type_exists( AM_EV_PT ) ) return;
	add_meta_box( 'am_tickets', 'Biglietti (tema Asolo Musica)', 'am_tickets_box', AM_EV_PT, 'side', 'high' );
} );

function am_tickets_box( $post ) {
	wp_nonce_field( 'am_ev_save', 'am_ev_nonce' );
	$stato  = get_post_meta( $post->ID, 'am_stato', true );
	$url    = get_post_meta( $post->ID, 'am_ticket_url', true );
	$label  = get_post_meta( $post->ID, 'am_ticket_label', true );
	$luogo  = get_post_meta( $post->ID, 'am_luogo', true );
	$labels = array( '' => '— Predefinito del tema —' ) + array(
		'disponibile' => 'Biglietti disponibili',
		'pochi'       => 'Ultimi posti',
		'soldout'     => 'Sold out',
		'gratuito'    => 'Ingresso libero',
		'annullato'   => 'Annullato',
	);
	echo '<p><label for="am_stato"><strong>Stato</strong></label><br><select name="am_stato" id="am_stato" style="width:100%">';
	foreach ( $labels as $k => $l ) echo '<option value="' . esc_attr( $k ) . '"' . selected( $stato, $k, false ) . '>' . esc_html( $l ) . '</option>';
	echo '</select></p>';
	echo '<p><label for="am_ticket_url"><strong>Link acquisto</strong></label><br><input type="url" name="am_ticket_url" id="am_ticket_url" value="' . esc_attr( $url ) . '" style="width:100%" placeholder="https://www.boxol.it/..."><br><span class="description">Vuoto = usa il link "Per saperne di più" di EventON.</span></p>';
	echo '<p><label for="am_ticket_label"><strong>Testo pulsante</strong></label><br><input type="text" name="am_ticket_label" id="am_ticket_label" value="' . esc_attr( $label ) . '" style="width:100%" placeholder="' . esc_attr( am_mod( 'btn_tickets' ) ) . '"></p>';
	echo '<p><label for="am_luogo"><strong>Luogo (se non usi i luoghi di EventON)</strong></label><br><input type="text" name="am_luogo" id="am_luogo" value="' . esc_attr( $luogo ) . '" style="width:100%"></p>';
}

add_action( 'save_post', function ( $post_id ) {
	if ( get_post_type( $post_id ) !== AM_EV_PT ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! isset( $_POST['am_ev_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['am_ev_nonce'] ) ), 'am_ev_save' ) ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;
	$p       = wp_unslash( $_POST );
	$allowed = array( '', 'disponibile', 'pochi', 'soldout', 'gratuito', 'annullato' );
	$stato   = isset( $p['am_stato'] ) && in_array( $p['am_stato'], $allowed, true ) ? $p['am_stato'] : '';
	update_post_meta( $post_id, 'am_stato', $stato );
	update_post_meta( $post_id, 'am_ticket_url', isset( $p['am_ticket_url'] ) ? esc_url_raw( $p['am_ticket_url'] ) : '' );
	update_post_meta( $post_id, 'am_ticket_label', isset( $p['am_ticket_label'] ) ? sanitize_text_field( $p['am_ticket_label'] ) : '' );
	update_post_meta( $post_id, 'am_luogo', isset( $p['am_luogo'] ) ? sanitize_text_field( $p['am_luogo'] ) : '' );
} );

/* Colonna "Stato" nell'elenco eventi */
add_filter( 'manage_' . AM_EV_PT . '_posts_columns', function ( $c ) {
	$c['am_stato'] = 'Biglietti';
	return $c;
} );
add_action( 'manage_' . AM_EV_PT . '_posts_custom_column', function ( $col, $post_id ) {
	if ( 'am_stato' !== $col ) return;
	$s = get_post_meta( $post_id, 'am_stato', true );
	$l = am_status_labels();
	echo esc_html( $s && isset( $l[ $s ] ) ? $l[ $s ] : '—' );
}, 10, 2 );

/* Script admin: selettore colore e immagine */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'edit-tags.php', 'term.php' ), true ) ) return;
	if ( empty( $_GET['taxonomy'] ) || AM_EV_TAX !== $_GET['taxonomy'] ) return; // phpcs:ignore
	wp_enqueue_media();
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'am-admin', AM_URI . '/admin.js', array( 'jquery', 'wp-color-picker' ), AM_VERSION, true );
} );

/* Promemoria nella bacheca se EventON non è attivo */
add_action( 'admin_notices', function () {
	if ( am_events_available() || ! current_user_can( 'activate_plugins' ) ) return;
	echo '<div class="notice notice-warning"><p><strong>Tema Asolo Musica:</strong> il calendario usa il plugin EventON, che al momento non è attivo.</p></div>';
} );
