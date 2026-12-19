<?php
// Sola lettura: controlla ruoli e impostazioni di "Asolo Accesso Editori" sullo staging (nessuna chiave stampata).
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$p = get_plugins();
echo "Asolo Accesso Editori: " . ( isset( $p['asolo-editori/asolo-editori.php'] ) ? $p['asolo-editori/asolo-editori.php']['Version'] : 'non installato' ) . ( is_plugin_active( 'asolo-editori/asolo-editori.php' ) ? ' (attivo)' : ' (non attivo)' ) . "\n";
echo "Impostazioni: " . wp_json_encode( get_option( 'ae_settings' ) ) . "\n";
echo "AI attiva (chiave presente): " . ( function_exists( 'ac_ai_enabled' ) ? ( ac_ai_enabled() ? 'si' : 'no' ) : 'funzione assente (solo in bacheca)' ) . "\n";
$o = (array) get_option( 'ac_settings', array() );
echo "Chiave salvata nelle opzioni: " . ( ! empty( $o['ai_key'] ) ? 'si' : 'no' ) . " · costante wp-config: " . ( defined( 'AC_GEMINI_KEY' ) && AC_GEMINI_KEY ? 'si' : 'no' ) . "\n";
foreach ( wp_roles()->roles as $slug => $r ) {
	$caps = array_keys( array_filter( $r['capabilities'] ) );
	echo "Ruolo $slug ({$r['name']}): " . count( $caps ) . " permessi · manage_categories=" . ( in_array( 'manage_categories', $caps, true ) ? 'si' : 'no' ) . " · upload_files=" . ( in_array( 'upload_files', $caps, true ) ? 'si' : 'no' ) . " · utenti=" . count( get_users( array( 'role' => $slug, 'fields' => 'ID' ) ) ) . "\n";
}
foreach ( get_users( array( 'role__not_in' => array( 'administrator', 'subscriber' ) ) ) as $u ) {
	echo "Utente #{$u->ID}: ruoli=" . implode( ',', $u->roles ) . "\n";
}
$r = get_role( 'editor' );
if ( $r ) echo "Permessi editor: " . implode( ',', array_keys( array_filter( $r->capabilities ) ) ) . "\n";
foreach ( array( 'ac_rassegna', 'ac_luogo', 'ac_stagione' ) as $t ) { $o = get_taxonomy( $t ); if ( $o ) echo "$t: manage=" . $o->cap->manage_terms . " edit=" . $o->cap->edit_terms . " assign=" . $o->cap->assign_terms . "\n"; }
