<?php
// Correzioni a mano di alcune traduzioni (come da "Testi tradotti"): non vengono più cambiate.
global $wpdb;
$fix = array(
	'Sabato pomeriggio'                => 'Saturday afternoons',
	'Posti limitati'                   => 'Limited places',
	'molti concerti vanno in sold out' => 'many concerts sell out',
	'vaporetto linea 2, fermata San Giorgio' => 'vaporetto line 2, San Giorgio stop',
);
foreach ( $fix as $src => $tr ) {
	$n = $wpdb->update( $wpdb->prefix . 'at_strings', array( 'tr' => $tr, 'edited' => 1, 'updated' => current_time( 'mysql' ) ), array( 'hash' => md5( 'EN-GB|' . $src ) ) );
	echo $src, ' → ', $tr, ': ', $n ? 'corretto' : 'non trovato', "\n";
}
