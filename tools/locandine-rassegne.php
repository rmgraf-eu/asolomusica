<?php
// Immagine di ogni rassegna senza immagine: la locandina (immagine in evidenza) del concerto più recente della rassegna.
foreach ( get_terms( array( 'taxonomy' => 'ac_rassegna', 'hide_empty' => false, 'orderby' => 'name' ) ) as $t ) {
	if ( get_term_meta( $t->term_id, 'ac_img', true ) ) { echo "= ", $t->name, ": ha già un'immagine\n"; continue; }
	$ids = get_posts( array(
		'post_type' => 'ac_concerto', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids',
		'meta_key' => '_ac_start_ts', 'orderby' => 'meta_value_num', 'order' => 'DESC',
		'tax_query' => array( array( 'taxonomy' => 'ac_rassegna', 'field' => 'term_id', 'terms' => $t->term_id ) ),
		'meta_query' => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ),
	) );
	if ( ! $ids ) { echo "- ", $t->name, ": nessun concerto con locandina (resta l'iniziale)\n"; continue; }
	$img = (int) get_post_thumbnail_id( $ids[0] );
	update_term_meta( $t->term_id, 'ac_img', $img );
	echo "+ ", $t->name, ": locandina di \"", get_the_title( $ids[0] ), "\"\n";
}
