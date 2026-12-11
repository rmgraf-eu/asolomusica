<?php
/**
 * Plugin Name: Asolo Traduzioni
 * Description: Versione inglese del sito con traduzione automatica DeepL. Le pagine in inglese hanno indirizzi /en/, le traduzioni vengono salvate e si possono correggere a mano.
 * Version: 1.0.0
 * Author: Rendart
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: asolo-traduzioni
 * License: Proprietary
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'AT_VERSION', '1.0.0' );
define( 'AT_DIR', plugin_dir_path( __FILE__ ) );
define( 'AT_LANG', 'en' );          // prefisso degli indirizzi
define( 'AT_TARGET', 'EN-GB' );     // lingua di destinazione DeepL

require AT_DIR . 'includes/router.php';
require AT_DIR . 'includes/translator.php';
require AT_DIR . 'includes/html.php';
if ( is_admin() ) require AT_DIR . 'includes/admin.php';

register_activation_hook( __FILE__, 'at_install' );
add_action( 'plugins_loaded', function () {
	if ( get_option( 'at_db_version' ) !== AT_VERSION ) at_install();
} );

function at_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = $wpdb->prefix . 'at_strings';
	dbDelta( "CREATE TABLE {$t} (
		hash char(32) NOT NULL,
		lang varchar(10) NOT NULL DEFAULT 'EN-GB',
		src longtext NOT NULL,
		tr longtext NOT NULL,
		edited tinyint(1) NOT NULL DEFAULT 0,
		hits int(10) unsigned NOT NULL DEFAULT 0,
		updated datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (hash),
		KEY edited (edited)
	) {$wpdb->get_charset_collate()};" );
	update_option( 'at_db_version', AT_VERSION );
}
