<?php
// Sola lettura: prova "Importa dal sito" (senza Gemini, senza salvare nulla).
if ( ! function_exists( 'ac_imp_get' ) ) require_once WP_PLUGIN_DIR . '/asolo-concerti/includes/artist-import.php';
foreach ( array( 'https://www.francescosocal.com/ITA/index.html', 'https://www.francescosocal.com/ITA/index.htm' ) as $url ) {
	echo "\n== $url\n";
	$html = ac_imp_get( $url );
	if ( is_wp_error( $html ) ) { echo 'Errore: ', $html->get_error_message(), "\n"; continue; }
	$dom  = ac_imp_dom( $html );
	echo "Pagina bio: ", ac_imp_bio_link( $dom, $url ) ?: '—', "\n";
	echo "Immagini: ", implode( ' ', ac_imp_images( $dom, $url ) ), "\n";
	echo "Testo:\n", ac_imp_text( ac_imp_dom( $html ) ), "\n";
}
