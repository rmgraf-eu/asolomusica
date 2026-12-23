<?php
// Sola lettura: controlla i dati e i file della mappa dei luoghi come li vede un visitatore.
add_action( 'http_api_curl', function ( $h ) { curl_setopt( $h, CURLOPT_RESOLVE, array( 'staging2.asolomusica.com:443:35.214.193.120' ) ); } );
$v = defined( 'AC_VERSION' ) ? AC_VERSION : '';
$urls = array(
	admin_url( 'admin-ajax.php?action=ac_map' ),
	plugins_url( 'asolo-concerti/assets/leaflet/leaflet.js' ) . '?ver=' . $v,
	plugins_url( 'asolo-concerti/assets/leaflet/leaflet.css' ) . '?ver=' . $v,
	plugins_url( 'asolo-concerti/assets/leaflet/leaflet.markercluster.js' ) . '?ver=' . $v,
	plugins_url( 'asolo-concerti/assets/leaflet/MarkerCluster.css' ) . '?ver=' . $v,
	plugins_url( 'asolo-concerti/assets/leaflet/MarkerCluster.Default.css' ) . '?ver=' . $v,
	home_url( '/rassegne/' ),
);
foreach ( $urls as $u ) {
	$r = wp_remote_get( $u, array( 'timeout' => 60, 'sslverify' => false ) );
	if ( is_wp_error( $r ) ) { echo "ERR $u: ", $r->get_error_message(), "\n"; continue; }
	$b = wp_remote_retrieve_body( $r );
	echo wp_remote_retrieve_response_code( $r ), ' ', strlen( $b ), ' ', wp_remote_retrieve_header( $r, 'content-type' ), ' ', $u, "\n";
	if ( false !== strpos( $u, 'ac_map' ) ) echo '   ', substr( $b, 0, 400 ), "\n";
	if ( false !== strpos( $u, 'rassegne' ) ) {
		echo '   script mappa nel footer: ', false !== strpos( $b, "querySelectorAll('.ac-map')" ) ? 'sì' : 'NO', "\n";
		preg_match_all( '#<script[^>]*(type="[^"]+"|data-[a-z-]+="[^"]*")[^>]*>#', $b, $m ); echo '   attributi script: ', implode( ' | ', array_slice( array_unique( $m[1] ), 0, 8 ) ), "\n";
	}
}
