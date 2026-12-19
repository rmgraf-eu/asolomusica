<?php
/**
 * Plugin Name: Asolo Accesso Editori
 * Description: Accesso semplificato per gli editori: vedono solo concerti, articoli e ciò che l'amministratore permette da Impostazioni → Accesso editori. Leggero, senza tabelle aggiuntive.
 * Version: 1.1.0
 * Author: Rendart
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: asolo-editori
 * License: Proprietary
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'AE_VERSION', '1.1.0' );
define( 'AE_DIR', plugin_dir_path( __FILE__ ) );
define( 'AE_OPTION', 'ae_settings' );
define( 'AE_BOXES_OPTION', 'ae_boxes_seen' );

require AE_DIR . 'includes/settings.php';
require AE_DIR . 'includes/restrict.php';

if ( is_admin() ) {
	require AE_DIR . 'includes/admin-page.php';
}

add_action( 'init', function () {
	load_plugin_textdomain( 'asolo-editori', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
} );
