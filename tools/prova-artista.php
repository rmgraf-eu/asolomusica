<?php
// Sola lettura: prova "Importa dal sito" sui primi artisti con sito web, senza Gemini e senza salvare nulla.
if ( ! function_exists( 'ac_imp_get' ) ) require_once WP_PLUGIN_DIR . '/asolo-concerti/includes/artist-import.php';
$ids = get_posts( array( 'post_type' => 'ac_artista', 'numberposts' => 4, 'fields' => 'ids', 'meta_key' => '_ac_website', 'meta_compare' => '!=', 'meta_value' => '' ) );
$urls = array_map( function ( $id ) { return get_post_meta( $id, '_ac_website', true ); }, $ids );
array_unshift( $urls, 'https://www.francescosocal.com/ITA/' );
foreach ( array_unique( $urls ) as $url ) {
	echo "\n== $url\n";
	$html = ac_imp_get( $url );
	if ( is_wp_error( $html ) ) { echo 'Errore: ', $html->get_error_message(), "\n"; continue; }
	$dom = ac_imp_dom( $html );
	$bio = ac_imp_bio_link( $dom, $url );
	echo "Pagina bio: ", $bio ?: '—', "\n";
	$imgs = ac_imp_images( $dom, $url );
	$text = ac_imp_text( $dom );
	if ( $bio ) { $h = ac_imp_get( $bio ); if ( ! is_wp_error( $h ) ) { $d = ac_imp_dom( $h ); $imgs = array_merge( ac_imp_images( $d, $bio ), $imgs ); $text = ac_imp_text( $d ); } }
	echo "Immagini: ", count( $imgs ), ( $imgs ? ' (' . $imgs[0] . ')' : '' ), "\n";
	echo "Testo: ", mb_strlen( $text ), " caratteri: ", mb_substr( preg_replace( '/\s+/', ' ', $text ), 0, 300 ), "\n";
}
