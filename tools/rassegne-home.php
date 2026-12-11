<?php
/**
 * Le 4 rassegne della home come nel mockup: ordine, riga informativa, testo, colore.
 * Le altre rassegne restano, ma senza "Mostra in home". Tutto si cambia poi da Concerti → Rassegne.
 */
if ( ! defined( 'AC_TAX_RASSEGNA' ) ) { echo "Plugin Asolo Concerti non attivo\n"; return; }

$home = array(
	'Auditorium Lo Squero' => array( 'breve' => 'Lo Squero', 'meta' => 'XI Edizione · Venezia', 'colore' => '#1f3a5f', 'img' => 'squero',
		'testo' => "Un antico squero per gondole affacciato sulla laguna, sull'Isola di San Giorgio Maggiore: la sala da camera più suggestiva di Venezia." ),
	'Festival organistico del Pedemonte e del Canal di Brenta' => array( 'breve' => 'Pedemonte e Canal di Brenta', 'meta' => 'Edizione 2026 · Veneto', 'colore' => '#8a6a3c', 'img' => 'pedemonte',
		'testo' => 'Gli organi storici delle chiese del Pedemonte e della Riviera del Brenta tornano a suonare, tra musica sacra e grandi pagine corali.' ),
	'Cittadella Sacra' => array( 'breve' => 'Cittadella Sacra', 'meta' => 'Edizione 2026 · Cittadella', 'colore' => '#5b4a7a', 'img' => '',
		'testo' => 'Riscoperte di repertorio sacro veneto, spesso in prima esecuzione moderna, negli spazi della città murata.' ),
	'Incontri Asolani' => array( 'breve' => 'Incontri Asolani', 'meta' => 'Festival internazionale · Asolo', 'colore' => '#7a1f2d', 'img' => '',
		'testo' => 'Il festival internazionale di musica da camera nella Chiesa di San Gottardo ad Asolo, con un repertorio legato al Veneto.' ),
);

foreach ( get_terms( array( 'taxonomy' => AC_TAX_RASSEGNA, 'hide_empty' => false ) ) as $t ) delete_term_meta( $t->term_id, 'ac_home' );

$i = 0;
foreach ( $home as $name => $d ) {
	$i++;
	$t = term_exists( $name, AC_TAX_RASSEGNA );
	if ( ! $t ) { echo "Manca: $name\n"; continue; }
	$id = (int) $t['term_id'];
	update_term_meta( $id, 'ac_home', '1' );
	update_term_meta( $id, 'ac_order', $i );
	foreach ( array( 'breve', 'meta', 'testo', 'colore' ) as $k ) {
		if ( ! get_term_meta( $id, 'ac_' . $k, true ) ) update_term_meta( $id, 'ac_' . $k, $d[ $k ] );
	}
	$img = '';
	if ( $d['img'] && ! get_term_meta( $id, 'ac_img', true ) ) {
		$a = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 's' => $d['img'], 'fields' => 'ids' ) );
		if ( $a ) { update_term_meta( $id, 'ac_img', (int) $a[0] ); $img = ' · immagine: ' . get_the_title( $a[0] ); }
	}
	echo "$i. $name$img\n";
}
