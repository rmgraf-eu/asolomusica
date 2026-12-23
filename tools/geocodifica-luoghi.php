<?php
// Cerca su OpenStreetMap le coordinate dei luoghi con concerti non ancora cercati (1 al secondo).
// Con indirizzo: salvate. Solo dal nome: proposte da confermare in Concerti → Mappa luoghi.
if ( ! function_exists( 'ac_geo_venue' ) ) require_once WP_PLUGIN_DIR . '/asolo-concerti/includes/geocode.php';
$l = ac_geo_lists();
$c = array( 'ok' => 0, 'proposta' => 0, 'nessuna' => 0 );
$start = time();
foreach ( $l['todo'] as $t ) {
	if ( time() - $start > 500 ) { echo "Tempo scaduto: rilanciare lo script per continuare.\n"; break; }
	$r = ac_geo_venue( $t->term_id );
	if ( ! isset( $c[ $r ] ) ) { echo "Interrotto su ", $t->name, ": $r\n"; break; }
	$c[ $r ]++;
}
delete_transient( 'ac_map_data' );
$l = ac_geo_lists();
printf( "Salvati %d, proposte %d, non trovati %d.\nSulla mappa: %d · proposte da confermare: %d · da cercare: %d · senza posizione: %d\n", $c['ok'], $c['proposta'], $c['nessuna'], count( $l['ok'] ), count( $l['prop'] ), count( $l['todo'] ), count( $l['none'] ) );
