<?php
/**
 * Plugin Name: Asolo Concerti
 * Description: Gestione completa dei concerti di Asolo Musica: concerti, rassegne, luoghi, artisti, stagioni, programma musicale, stato dei biglietti, lista d'attesa, shortcode e importazione da EventON. Ottimizzato per il tema "Asolo Musica".
 * Version: 1.3.4
 * Author: Rendart
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: asolo-concerti
 * License: Proprietary
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'AC_VERSION', '1.3.4' );
define( 'AC_FILE', __FILE__ );
define( 'AC_DIR', plugin_dir_path( __FILE__ ) );
define( 'AC_URL', plugin_dir_url( __FILE__ ) );

define( 'AC_PT', 'ac_concerto' );
define( 'AC_PT_ARTIST', 'ac_artista' );
define( 'AC_TAX_RASSEGNA', 'ac_rassegna' );
define( 'AC_TAX_LUOGO', 'ac_luogo' );
define( 'AC_TAX_STAGIONE', 'ac_stagione' );

/** Colore proposto ai nuovi concerti. */
define( 'AC_DEFAULT_COLOR', '#91877a' );

require AC_DIR . 'includes/functions.php';
require AC_DIR . 'includes/post-types.php';
require AC_DIR . 'includes/render.php';
require AC_DIR . 'includes/shortcodes.php';
require AC_DIR . 'includes/waitlist.php';
require AC_DIR . 'includes/frontend.php';
require AC_DIR . 'includes/seo.php';
require AC_DIR . 'includes/map.php';

if ( is_admin() ) {
	require AC_DIR . 'includes/admin-meta.php';
	require AC_DIR . 'includes/admin-dashboard.php';
	require AC_DIR . 'includes/importer.php';
	require AC_DIR . 'includes/ai.php';
	require AC_DIR . 'includes/tools.php';
	require AC_DIR . 'includes/artist-import.php';
	require AC_DIR . 'includes/geocode.php';
}

register_activation_hook( __FILE__, function () {
	ac_register_types();
	ac_waitlist_install();
	flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, function () {
	flush_rewrite_rules();
} );

/* Aggiornamenti della struttura del database tra una versione e l'altra */
add_action( 'plugins_loaded', function () {
	if ( get_option( 'ac_db_version' ) !== AC_VERSION ) {
		ac_waitlist_install();
		update_option( 'ac_db_version', AC_VERSION );
		update_option( 'ac_flush_rewrite', 1 );
	}
} );
add_action( 'init', function () {
	if ( get_option( 'ac_flush_rewrite' ) ) {
		flush_rewrite_rules();
		delete_option( 'ac_flush_rewrite' );
	}
}, 99 );
