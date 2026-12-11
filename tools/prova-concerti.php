<?php
// Sola lettura: quanti concerti mostra [concerti] con alcuni attributi.
foreach ( array(
	'luogo="chiesa-di-san-gottardo;teatro-duse-asolo"',
	'luogo="chiesa-di-san-gottardo;teatro-duse-asolo" passati="si" anno="2026"',
) as $atts ) {
	$html = do_shortcode( '[concerti ' . $atts . ' vista="elenco" filtri="no" selettore="no" vuoto="VUOTO"]' );
	echo $atts, ' → ', substr_count( $html, 'class="event ' ), " concerti", ( false !== strpos( $html, 'VUOTO' ) ? ' (messaggio vuoto)' : '' ), "\n";
}
