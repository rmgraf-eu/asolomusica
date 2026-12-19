<?php
// Sola lettura: righe del blocco "focus" nella home inglese.
// Il server non risolve il proprio nome: si collega all'IP pubblico dello staging.
add_action( 'http_api_curl', function ( $h ) { curl_setopt( $h, CURLOPT_RESOLVE, array( 'staging2.asolomusica.com:443:35.214.193.120' ) ); } );
$r = wp_remote_get( home_url( '/en/?nc=' . time() ), array( 'timeout' => 90, 'sslverify' => false ) );
if ( is_wp_error( $r ) ) { echo $r->get_error_message(), "\n"; return; }
$h = wp_remote_retrieve_body( $r );
if ( preg_match( '#<ul class="focus-list">(.*?)</ul>#s', $h, $m ) ) echo trim( preg_replace( '/\s+/', ' ', $m[1] ) ), "\n"; else echo "focus-list non trovato (", strlen( $h ), " byte)\n";
