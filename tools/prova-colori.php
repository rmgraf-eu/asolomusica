<?php
// Sola lettura: colori usati per i concerti (nessuna chiave stampata).
$o = (array) get_option( 'ac_settings', array() );
echo "fallback_color: " . ( $o['fallback_color'] ?? '(predefinito)' ) . "\n";
foreach ( get_terms( array( 'taxonomy' => 'ac_rassegna', 'hide_empty' => false ) ) as $t ) echo "rassegna {$t->slug}: " . get_term_meta( $t->term_id, 'ac_colore', true ) . "\n";
$ids = get_posts( array( 'post_type' => 'ac_concerto', 'post_status' => array( 'draft', 'publish' ), 'numberposts' => 8, 'orderby' => 'modified', 'fields' => 'ids' ) );
foreach ( $ids as $id ) echo "concerto $id (" . get_post_status( $id ) . ", mod " . get_post_field( 'post_modified', $id ) . "): colore=" . get_post_meta( $id, '_ac_color', true ) . " titolo=" . get_the_title( $id ) . "\n";
