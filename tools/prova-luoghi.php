<?php
// Sola lettura: elenco completo dei luoghi (per cercare doppioni).
foreach ( get_terms( array( 'taxonomy' => 'ac_luogo', 'hide_empty' => false, 'orderby' => 'name' ) ) as $t ) {
	echo 'LUOGO|' . $t->term_id . '|' . html_entity_decode( $t->name, ENT_QUOTES ) . '|' . $t->count . '|' . str_replace( array( "\n", '|' ), ' ', (string) get_term_meta( $t->term_id, 'ac_indirizzo', true ) ) . "\n";
}
