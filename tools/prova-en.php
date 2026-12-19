<?php
// Sola lettura: righe del blocco "focus" nella home inglese.
$r = wp_remote_get( home_url( '/en/?nc=' . time() ), array( 'timeout' => 90, 'sslverify' => false ) );
if ( is_wp_error( $r ) ) { echo $r->get_error_message(), "\n"; return; }
$h = wp_remote_retrieve_body( $r );
if ( preg_match( '#<ul class="focus-list">(.*?)</ul>#s', $h, $m ) ) echo trim( preg_replace( '/\s+/', ' ', $m[1] ) ), "\n"; else echo "focus-list non trovato (", strlen( $h ), " byte)\n";
