<?php
// Unisce i 23 gruppi di luoghi doppi "sicuri" (approvati il 19/12/2026), come "Unisci luoghi doppi" di Concerti → Strumenti.
// Controlla il nome di ogni luogo prima di toccarlo: se non corrisponde, salta il gruppo.
$groups = array(
	array( 412, 'Chiesa di San Gottardo', array( 383 => 'CHIESA DI SAN GOTTARADO' ) ),
	array( 495, 'Basilica di San Giorgio Maggiore', array( 411 => 'Chiesa di San Giorgio Maggiore' ) ),
	array( 378, 'CHIESA DI SAN TROVASO', array( 466 => 'Chiesa di San Trovaso Venezia' ) ),
	array( 503, 'Chiesa di San Pantalon - Venezia', array( 410 => 'Chiesa di San Pantalon' ) ),
	array( 502, 'Villa Caldogno (Caldogno - VI)', array( 386 => 'Villa Caldogno' ) ),
	array( 489, 'Chiesa della Beata Vergine del Soccorso', array( 392 => 'Tempio della Rotonda', 385 => 'Tempio della Rotonda - Auditorium', 384 => 'Tempio della Rotonda - Auditorium' ) ),
	array( 429, 'Chiesa di Santa Lucia di Piave', array( 417 => 'Santa Lucia di Piave' ) ),
	array( 458, "Chiesa di Sant'Alberto (TV)", array( 419 => "Chiesa di Sant'Alberto" ) ),
	array( 459, 'Chiesa di Scandolara (TV)', array( 421 => 'Chiesa di Scandolara' ) ),
	array( 457, 'Chiesa di Zero Branco (TV)', array( 420 => 'Chiesa di Zero Branco' ) ),
	array( 456, 'Chiesa Arcipretale di S. Nicolò Vescovo (RO)', array( 424 => 'Chiesa Arcipretale di S. Nicolò Vescovo', 511 => 'Chiesa di San Nicolò Vescovo' ) ),
	array( 432, 'Chiesa di SS. Martino e Rosa - Conegliano', array( 431 => 'Chiesa di SS. Martino e Rosa' ) ),
	array( 499, 'CHIESA DI SANTA MARIA ASSUNTA - Casale su l Sile', array( 443 => 'CHIASA DI SANTA MARIA ASSUNTA', 491 => 'CHIESA DI SANTA MARIA ASSUNTA', 500 => 'CHIESA DI SANTA MARIA ASSUNTA - CASALE SUL SILE' ) ),
	array( 446, 'Chiesa di San Gregorio (Treviso)', array( 445 => 'Chiesa di San Gregorio' ) ),
	array( 448, 'Teatro Duse - Asolo', array( 449 => 'Teatro Duse' ) ),
	array( 453, 'BASILICA DI SANTA MARIA DEL ROSARIO (RO)', array( 452 => 'BASILICA DI SANTA MARIA DEL ROSARIO' ) ),
	array( 542, 'Chiesa parrocchiale di Alte di Montecchio Maggiore', array( 442 => 'Chiesa parrocchiale di Alte di Ontecchio Maggiore' ) ),
	array( 532, 'VILLA PRIULI CRISANTI (VI)', array( 505 => 'Villa Priuli Crisanti - Vicenza', 504 => 'Villa Priuli Crisanti' ) ),
	array( 513, 'Palazzo Sardone', array( 512 => 'Palazzo Sardone - Treviso' ) ),
	array( 517, 'Chiesa di San Lorenzo - Arcade (TV)', array( 516 => 'Chiesa di San Lorenzo - Arcade' ) ),
	array( 553, 'Chiesa Arcidiaconale Santa Maria Nascente - Agordo', array( 552 => 'Chiesa Arcidiaconale S.Maria Nascente - Agordo' ) ),
	array( 483, 'Chiesa Parrocchiale di San Severo - Semonzo', array( 526 => 'Semonzo del Grappa - chiesa parrocchiale di S. Severo' ) ),
	array( 451, 'Chiesa di S. Maria Assunta - Fregona', array( 450 => 'Chiesa di S. Maria Assunta' ) ),
);
$tax = 'ac_luogo';
$name_ok = function ( $id, $prefix ) use ( $tax ) {
	$t = get_term( $id, $tax );
	return ( $t && ! is_wp_error( $t ) && 0 === strpos( html_entity_decode( $t->name, ENT_QUOTES ), $prefix ) ) ? $t : null;
};
$tot = 0;
foreach ( $groups as $g ) {
	list( $target, $tname, $from ) = $g;
	$tt = $name_ok( $target, $tname );
	if ( ! $tt ) { echo "SALTATO: destinazione $target ($tname) non trovata o nome diverso\n"; continue; }
	$ok = true;
	foreach ( $from as $fid => $fname ) if ( ! $name_ok( $fid, $fname ) ) { echo "SALTATO gruppo $target: luogo $fid ($fname) non trovato o nome diverso\n"; $ok = false; }
	if ( ! $ok ) continue;
	foreach ( $from as $fid => $fname ) {
		$objs  = get_objects_in_term( $fid, $tax );
		$moved = 0;
		foreach ( (array) $objs as $oid ) { wp_set_object_terms( (int) $oid, array( $target ), $tax ); $moved++; }
		foreach ( array( 'ac_indirizzo', 'ac_citta', 'ac_arrivo', 'ac_maps', 'ac_img' ) as $k ) {
			if ( ! get_term_meta( $target, $k, true ) && get_term_meta( $fid, $k, true ) ) update_term_meta( $target, $k, get_term_meta( $fid, $k, true ) );
		}
		wp_delete_term( $fid, $tax );
		$tot += $moved;
		echo "UNITO: $fid ($fname) -> $target (" . html_entity_decode( $tt->name, ENT_QUOTES ) . "), concerti spostati: $moved\n";
	}
	clean_term_cache( $target, $tax );
	$t = get_term( $target, $tax );
	echo "   ora: " . html_entity_decode( $t->name, ENT_QUOTES ) . " = {$t->count} concerti · indirizzo: " . get_term_meta( $target, 'ac_indirizzo', true ) . "\n";
}
echo "Totale concerti spostati: $tot · luoghi ora: " . wp_count_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) ) . "\n";
