<?php
// Sola lettura: elenco degli artisti (stato di biografia, riassunto, foto, sito)
// e degli interpreti citati nei concerti che non hanno ancora una scheda artista.
$ids = get_posts( array( 'post_type' => 'ac_artista', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'title', 'order' => 'ASC' ) );
echo "== Artisti: ", count( $ids ), "\n";
echo "ID | stato | nome | ruolo | sito | bio (caratteri) | riassunto | foto | concerti\n";
$cnt = array();
foreach ( get_posts( array( 'post_type' => 'ac_concerto', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $cid ) {
	$rel = get_post_meta( $cid, '_ac_artists', true );
	if ( is_array( $rel ) ) foreach ( $rel as $r ) { $k = (int) ( $r['id'] ?? 0 ); $cnt[ $k ][] = $cid . ':' . ( $r['ruolo'] ?? '' ); }
}
foreach ( $ids as $id ) {
	$p = get_post( $id );
	echo $id, ' | ', $p->post_status, ' | ', $p->post_title, ' | ', get_post_meta( $id, '_ac_role', true ), ' | ', get_post_meta( $id, '_ac_website', true ), ' | ',
		strlen( wp_strip_all_tags( $p->post_content ) ), ' | ', strlen( $p->post_excerpt ), ' | ', has_post_thumbnail( $id ) ? 'si' : 'no', ' | ', implode( ',', $cnt[ $id ] ?? array() ), "\n";
}
echo "\n== Esempio di scheda completa\n";
foreach ( $ids as $id ) {
	$p = get_post( $id );
	if ( strlen( $p->post_content ) > 400 && has_post_thumbnail( $id ) ) {
		echo "ID $id ", $p->post_title, "\nRiassunto: ", $p->post_excerpt, "\nContenuto:\n", $p->post_content, "\n";
		break;
	}
}
echo "\n== Concerti 2026/2027 con interpreti (titolo | sottotitolo | interpreti)\n";
foreach ( get_posts( array( 'post_type' => 'ac_concerto', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_ac_start_ts', 'orderby' => 'meta_value_num', 'order' => 'ASC' ) ) as $cid ) {
	$ts = (int) get_post_meta( $cid, '_ac_start_ts', true );
	if ( $ts < strtotime( '2025-09-01' ) ) continue;
	$rel = get_post_meta( $cid, '_ac_artists', true );
	$n = array();
	if ( is_array( $rel ) ) foreach ( $rel as $r ) $n[] = get_the_title( (int) $r['id'] ) . ' (' . ( $r['ruolo'] ?? '' ) . ')';
	echo gmdate( 'Y-m-d', $ts ), ' | ', $cid, ' | ', get_the_title( $cid ), ' | ', get_post_meta( $cid, '_ac_subtitle', true ), ' | ', implode( '; ', $n ), "\n";
}
