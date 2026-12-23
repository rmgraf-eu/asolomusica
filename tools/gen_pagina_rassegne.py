"""Genera tools/crea-pagina-rassegne.php con dentro il testo della pagina e la mappa
(lo script viene eseguito sullo staging con il workflow "Script sullo staging")."""
import base64, os
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
content = open(os.path.join(ROOT, "content/pages/rassegne.html"), encoding="utf-8").read()
image = base64.b64encode(open(os.path.join(ROOT, "content/media/mappa-rassegne.png"), "rb").read()).decode()
php = r'''<?php
// GENERATO da tools/gen_pagina_rassegne.py: crea la pagina "Rassegne" (se non esiste) con la mappa.
if ( get_page_by_path( 'rassegne' ) ) { echo "La pagina /rassegne/ esiste già: non la tocco.\n"; return; }
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$tmp = wp_tempnam( 'mappa-rassegne.png' );
file_put_contents( $tmp, base64_decode( '%IMG%' ) );
$att = media_handle_sideload( array( 'name' => 'mappa-rassegne.png', 'tmp_name' => $tmp ), 0, 'Mappa delle rassegne di Asolo Musica nel Veneto' );
if ( is_wp_error( $att ) ) { echo 'Errore immagine: ', $att->get_error_message(), "\n"; return; }
update_post_meta( $att, '_wp_attachment_image_alt', 'Mappa del Veneto con le città delle rassegne di Asolo Musica' );
$url = wp_get_attachment_image_url( $att, 'full' );
$content = str_replace( '{{MAPPA}}', $url, <<<'HTML'
%CONTENT%
HTML
);
kses_remove_filters(); // lo script è del repository: i blocchi restano come sono
$id = wp_insert_post( array(
	'post_type'    => 'page',
	'post_status'  => 'publish',
	'post_title'   => 'Rassegne',
	'post_name'    => 'rassegne',
	'post_excerpt' => 'Un anno di musica, in tutto il Veneto',
	'post_content' => $content,
	'post_author'  => 1,
), true );
if ( is_wp_error( $id ) ) { echo 'Errore pagina: ', $id->get_error_message(), "\n"; return; }
echo "Pagina creata: ", get_permalink( $id ), " (ID $id) · mappa: $url\n";
'''
php = php.replace("%IMG%", image).replace("%CONTENT%", content.rstrip())
open(os.path.join(ROOT, "tools/crea-pagina-rassegne.php"), "w", encoding="utf-8").write(php)
print("ok", len(php))
