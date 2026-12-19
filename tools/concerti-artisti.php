<?php
// Sola lettura: dettagli dei concerti collegati agli artisti senza biografia (titolo, data, luogo, testo).
foreach ( array( 5727, 6279, 6280, 6314, 6381, 6382, 6383, 6419, 6420, 6421, 6422, 6423, 6424, 6425, 6426 ) as $id ) {
	$p = get_post( $id );
	if ( ! $p ) continue;
	$ts = (int) get_post_meta( $id, '_ac_start_ts', true );
	$l  = wp_get_object_terms( $id, 'ac_luogo', array( 'fields' => 'names' ) );
	$r  = wp_get_object_terms( $id, 'ac_rassegna', array( 'fields' => 'names' ) );
	echo "\n### $id | ", gmdate( 'Y-m-d', $ts ), ' | ', $p->post_title, ' | ', get_post_meta( $id, '_ac_subtitle', true ), ' | ', implode( ',', $l ), ' | ', implode( ',', $r ), "\n";
	echo substr( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $p->post_content ) ), 0, 1500 ), "\n";
}
echo "\n### Media: esempio di foto artista\n";
$t = get_post_thumbnail_id( 7161 );
echo wp_get_attachment_url( $t ), ' ', json_encode( wp_get_attachment_metadata( $t )['width'] ?? '' ), "\n";
