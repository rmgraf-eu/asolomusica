<?php
// Sola lettura: pagina /rassegne/ e dati della mappa, compressi, per riprodurre la pagina in un browser di prova.
add_action( 'http_api_curl', function ( $h ) { curl_setopt( $h, CURLOPT_RESOLVE, array( 'staging2.asolomusica.com:443:35.214.193.120' ) ); } );
foreach ( array( 'PAGINA' => 'https://staging2.asolomusica.com/rassegne/', 'DATI' => 'https://staging2.asolomusica.com/wp-admin/admin-ajax.php?action=ac_map' ) as $k => $u ) {
	$r = wp_remote_get( $u, array( 'timeout' => 60, 'sslverify' => false ) );
	if ( is_wp_error( $r ) ) { echo "$k ERR\n"; continue; }
	echo "== $k\n", chunk_split( base64_encode( gzencode( wp_remote_retrieve_body( $r ), 9 ) ), 2000, "\n" ), "== FINE\n";
}
