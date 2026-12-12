<?php
// Sola lettura: struttura della pagina bio di un artista (per migliorare l'estrazione).
if ( ! function_exists( 'ac_imp_get' ) ) require_once WP_PLUGIN_DIR . '/asolo-concerti/includes/artist-import.php';
$url  = 'https://www.francescosocal.com/ITA/bio.html';
$html = ac_imp_get( $url );
if ( is_wp_error( $html ) ) { echo $html->get_error_message(), "\n"; return; }
echo strlen( $html ), " byte\n";
preg_match_all( '/<(iframe|frame|script)[^>]*src="([^"]+)"/i', $html, $m );
echo "src: ", implode( ' ', $m[2] ), "\n";
$t = preg_replace( '/\s+/', ' ', wp_strip_all_tags( preg_replace( '#<(script|style)[^>]*>.*?</\1>#si', '', $html ) ) );
echo "Testo totale: ", mb_strlen( $t ), "\n", mb_substr( $t, 0, 1500 ), "\n";
preg_match_all( '/<(div|td|span|section)[^>]*class="([^"]+)"/i', $html, $c );
echo "classi: ", implode( ' ', array_slice( array_unique( $c[2] ), 0, 40 ) ), "\n";
