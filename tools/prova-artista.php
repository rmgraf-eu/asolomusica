<?php
// Sola lettura: prova "Importa dal sito" su un indirizzo, senza Gemini e senza salvare nulla.
if ( ! function_exists( 'ac_imp_get' ) ) require_once WP_PLUGIN_DIR . '/asolo-concerti/includes/artist-import.php';
$url  = 'https://www.francescosocal.com/ITA/';
$html = ac_imp_get( $url );
if ( is_wp_error( $html ) ) { echo 'Errore: ', $html->get_error_message(), "\n"; return; }
$dom = ac_imp_dom( $html );
$bio = ac_imp_bio_link( $dom, $url );
echo "Pagina bio: ", $bio ?: '—', "\n";
echo "Descrizione: ", ac_imp_meta( $dom, array( 'og:description', 'description' ) ), "\n";
echo "Immagini:\n  ", implode( "\n  ", ac_imp_images( $dom, $url ) ), "\n";
$text = ac_imp_text( $dom );
if ( $bio ) { $h = ac_imp_get( $bio ); if ( ! is_wp_error( $h ) ) { $d = ac_imp_dom( $h ); echo "Immagini bio:\n  ", implode( "\n  ", ac_imp_images( $d, $bio ) ), "\n"; $text = ac_imp_text( $d ); } }
echo "Testo (", mb_strlen( $text ), " caratteri):\n", mb_substr( $text, 0, 900 ), "\n";
echo "Gemini attivo: ", ( function_exists( 'ac_ai_enabled' ) || ( require_once WP_PLUGIN_DIR . '/asolo-concerti/includes/ai.php' ) ) && ac_ai_enabled() ? 'sì' : 'no', "\n";
