<?php
/**
 * Plugin Name: Recupera pagine BeTheme
 * Description: Recupera il contenuto delle pagine create con BeTheme (Muffin Builder / BeBuilder) dopo il cambio di tema, anche se BeTheme è già stato eliminato. Anteprima, recupero pagina per pagina o in blocco, annulla. Mostra in forma semplice gli shortcode di BeTheme rimasti nei testi.
 * Version: 1.0.0
 * Author: Rendart
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: recupera-pagine-betheme
 * License: Proprietary
 */
if ( ! defined( 'ABSPATH' ) ) exit;

require plugin_dir_path( __FILE__ ) . 'includes/shortcodes.php';
if ( is_admin() ) {
	require plugin_dir_path( __FILE__ ) . 'includes/admin.php';
}
