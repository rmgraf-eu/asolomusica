<?php
/**
 * Impostazioni e regole: chi è limitato, quali menu e riquadri può vedere.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Menu principale dei concerti (plugin Asolo Concerti). */
define( 'AE_CONCERTI_MENU', 'edit.php?post_type=ac_concerto' );

/**
 * Funzioni che si possono concedere o togliere con un clic.
 * Valore predefinito: false = nascosta agli editori.
 */
function ae_features() {
	return array(
		'ai'        => array(
			'label' => __( 'Assistente AI (Gemini)', 'asolo-editori' ),
			'desc'  => __( 'Riquadro "Assistente AI" nel concerto e ogni riferimento a Gemini (anche nell\'importazione degli artisti, che continua a funzionare senza dirlo).', 'asolo-editori' ),
		),
		'programma' => array(
			'label' => __( 'Compila dal programma', 'asolo-editori' ),
			'desc'  => __( 'Riquadro "Compila dal programma" nel concerto: dal PDF del programma propone testo, riassunto, brani e interpreti. È l\'assistente AI con un nome neutro: nessun riferimento a Gemini o all\'intelligenza artificiale.', 'asolo-editori' ),
		),
		'revisions' => array(
			'label' => __( 'Revisioni', 'asolo-editori' ),
			'desc'  => __( 'Riquadro "Revisioni", la voce "Revisioni: N" nel riquadro Pubblica e la pagina di confronto delle revisioni.', 'asolo-editori' ),
		),
		'yoast'     => array(
			'label' => __( 'Yoast SEO', 'asolo-editori' ),
			'desc'  => __( 'Riquadro Yoast, colonne e filtri SEO negli elenchi, menu Yoast nella barra in alto, campi SEO nell\'importazione degli artisti.', 'asolo-editori' ),
		),
		'brevo'     => array(
			'label' => __( 'Brevo (web push e newsletter)', 'asolo-editori' ),
			'desc'  => __( 'Riquadri e voci di Brevo nella modifica dei contenuti e nella barra in alto.', 'asolo-editori' ),
		),
		'notices'   => array(
			'label' => __( 'Avvisi dei plugin', 'asolo-editori' ),
			'desc'  => __( 'Messaggi in cima alle pagine (aggiornamenti, promozioni, avvisi di Yoast, Wordfence, ecc.).', 'asolo-editori' ),
		),
	);
}

/** Voci di Concerti nascoste in partenza. */
function ae_default_hidden_concerti() {
	return array( 'ac-tools', 'ac-shortcodes', 'ac-settings', 'ac-import' );
}

function ae_defaults() {
	return array(
		'role'       => 'editor',
		'feat'       => array_merge( array_fill_keys( array_keys( ae_features() ), 0 ), array( 'programma' => 1 ) ),
		'menu_saved' => 0,
		'menu'       => array(),
		'boxes_off'  => array(),
	);
}

function ae_settings() {
	static $s = null;
	if ( null === $s ) {
		$s = wp_parse_args( (array) get_option( AE_OPTION, array() ), ae_defaults() );
		$s['feat'] = wp_parse_args( (array) $s['feat'], ae_defaults()['feat'] );
	}
	return $s;
}

function ae_feature_on( $key ) {
	$s = ae_settings();
	return ! empty( $s['feat'][ $key ] );
}

/**
 * L'utente (di default quello attuale) è soggetto alle limitazioni?
 * Mai per gli amministratori.
 */
function ae_is_restricted( $user = null ) {
	static $cache = array();
	if ( null === $user ) {
		if ( ! function_exists( 'is_user_logged_in' ) || ! is_user_logged_in() ) return false;
		$user = wp_get_current_user();
	}
	if ( ! $user || empty( $user->ID ) ) return false;
	if ( isset( $cache[ $user->ID ] ) ) return $cache[ $user->ID ];
	$s     = ae_settings();
	$roles = (array) $user->roles;
	$ok    = $s['role'] && in_array( $s['role'], $roles, true )
		&& ! in_array( 'administrator', $roles, true )
		&& empty( $user->allcaps['manage_options'] )
		&& ! ( is_multisite() && is_super_admin( $user->ID ) );
	return $cache[ $user->ID ] = $ok;
}

/** Voci sempre visibili (il proprio profilo). */
function ae_always_allowed( $slug ) {
	return 'profile.php' === $slug;
}

/** Chiave di una voce di menu nelle impostazioni. */
function ae_menu_key( $parent, $slug = '' ) {
	// WordPress scrive alcuni indirizzi con "&amp;": si usa sempre la forma con "&".
	$parent = html_entity_decode( (string) $parent, ENT_QUOTES );
	$slug   = html_entity_decode( (string) $slug, ENT_QUOTES );
	return '' === $slug ? 'T:' . $parent : 'S:' . $parent . '>' . $slug;
}

/** Regole consigliate, usate finché le impostazioni del menu non vengono salvate. */
function ae_menu_default( $parent, $slug = '' ) {
	$tops = array( AE_CONCERTI_MENU, 'edit.php', 'upload.php', 'profile.php' );
	if ( ! in_array( $parent, $tops, true ) ) return false;
	if ( '' === $slug ) return true;
	if ( AE_CONCERTI_MENU === $parent ) return ! in_array( $slug, ae_default_hidden_concerti(), true );
	return true;
}

/** La voce di menu (principale o sottovoce) è permessa? */
function ae_menu_allowed( $parent, $slug = '' ) {
	if ( ae_always_allowed( $parent ) || ( '' !== $slug && ae_always_allowed( $slug ) ) ) return true;
	$s = ae_settings();
	if ( empty( $s['menu_saved'] ) ) return ae_menu_default( $parent, $slug );
	$menu = (array) $s['menu'];
	if ( ! in_array( ae_menu_key( $parent ), $menu, true ) ) return false;
	return '' === $slug || in_array( ae_menu_key( $parent, $slug ), $menu, true );
}

/** Il tipo di contenuto è gestibile dall'editore (in base al menu)? */
function ae_type_allowed( $pt ) {
	if ( 'attachment' === $pt ) return ae_menu_allowed( 'upload.php' );
	$o = get_post_type_object( $pt );
	if ( ! $o ) return false;
	$list   = 'post' === $pt ? 'edit.php' : 'edit.php?post_type=' . $pt;
	$parent = is_string( $o->show_in_menu ) && '' !== $o->show_in_menu ? $o->show_in_menu : $list;
	if ( $parent === $list ) return ae_menu_allowed( $list );
	return ae_menu_allowed( $parent ) && ae_menu_allowed( $parent, $list );
}

/** Riquadri che non si possono nascondere. */
function ae_box_locked( $id ) {
	return in_array( $id, array( 'submitdiv' ), true );
}

/** Funzione a cui appartiene un riquadro (ai, revisions, yoast, brevo) oppure ''. */
function ae_box_feature( $id ) {
	if ( 'ac_ai' === $id ) return 'ai';
	if ( 'revisionsdiv' === $id ) return 'revisions';
	if ( 0 === strpos( $id, 'wpseo' ) || false !== stripos( $id, 'yoast' ) ) return 'yoast';
	if ( preg_match( '/brevo|sendinblue|mailin|wonderpush|push|^sib[_-]/i', $id ) ) return 'brevo';
	return '';
}

/** Il riquadro va nascosto all'editore? */
function ae_box_hidden( $id ) {
	if ( ae_box_locked( $id ) ) return false;
	if ( 'ac_ai' === $id ) return ! ae_feature_on( 'ai' ) && ! ae_program_on();
	$f = ae_box_feature( $id );
	if ( $f ) return ! ae_feature_on( $f );
	$s = ae_settings();
	return in_array( $id, (array) $s['boxes_off'], true );
}

/** "Compila dal programma" attivo per l'editore (assistente con nome neutro, solo se la chiave è impostata). */
function ae_program_on() {
	return ! ae_feature_on( 'ai' ) && ae_feature_on( 'programma' ) && function_exists( 'ac_ai_enabled' ) && ac_ai_enabled();
}

/**
 * 1.2.0: nella 1.1.0 le voci Rassegne, Luoghi e Stagioni non restavano salvate (indirizzi con "&amp;").
 * Le si rimette una volta sola, come previsto dalle impostazioni consigliate.
 */
add_action( 'admin_init', function () {
	if ( get_option( 'ae_version' ) === AE_VERSION ) return;
	$s = get_option( AE_OPTION );
	if ( is_array( $s ) && ! empty( $s['menu_saved'] ) && in_array( ae_menu_key( AE_CONCERTI_MENU ), (array) $s['menu'], true ) ) {
		foreach ( array( 'ac_rassegna', 'ac_luogo', 'ac_stagione' ) as $t ) {
			$k = ae_menu_key( AE_CONCERTI_MENU, 'edit-tags.php?taxonomy=' . $t . '&post_type=ac_concerto' );
			if ( ! in_array( $k, $s['menu'], true ) ) $s['menu'][] = $k;
		}
		update_option( AE_OPTION, $s, false );
	}
	update_option( 'ae_version', AE_VERSION, false );
} );
