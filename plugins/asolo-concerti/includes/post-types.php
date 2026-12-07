<?php
/**
 * Tipi di contenuto e tassonomie
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function ac_register_types() {
	register_post_type( AC_PT, array(
		'labels' => array(
			'name'               => 'Concerti',
			'singular_name'      => 'Concerto',
			'menu_name'          => 'Concerti',
			'all_items'          => 'Tutti i concerti',
			'add_new'            => 'Nuovo concerto',
			'add_new_item'       => 'Nuovo concerto',
			'edit_item'          => 'Modifica concerto',
			'new_item'           => 'Nuovo concerto',
			'view_item'          => 'Vedi concerto',
			'search_items'       => 'Cerca concerti',
			'not_found'          => 'Nessun concerto trovato',
			'not_found_in_trash' => 'Nessun concerto nel cestino',
			'featured_image'     => 'Immagine del concerto',
			'set_featured_image' => 'Imposta immagine del concerto',
		),
		'public'        => true,
		'show_in_rest'  => true,
		'menu_icon'     => 'dashicons-tickets-alt',
		'menu_position' => 5,
		'has_archive'   => 'concerti',
		'rewrite'       => array( 'slug' => 'concerti', 'with_front' => false ),
		'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
	) );

	register_post_type( AC_PT_ARTIST, array(
		'labels' => array(
			'name'               => 'Artisti',
			'singular_name'      => 'Artista',
			'all_items'          => 'Artisti',
			'add_new'            => 'Nuovo artista',
			'add_new_item'       => 'Nuovo artista',
			'edit_item'          => 'Modifica artista',
			'search_items'       => 'Cerca artisti',
			'not_found'          => 'Nessun artista trovato',
			'featured_image'     => 'Foto',
			'set_featured_image' => 'Imposta foto',
		),
		'public'       => true,
		'show_in_rest' => true,
		'show_in_menu' => 'edit.php?post_type=' . AC_PT,
		'has_archive'  => 'artisti',
		'rewrite'      => array( 'slug' => 'artisti', 'with_front' => false ),
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
	) );

	register_taxonomy( AC_TAX_RASSEGNA, AC_PT, array(
		'labels' => array(
			'name'          => 'Rassegne',
			'singular_name' => 'Rassegna',
			'menu_name'     => 'Rassegne',
			'all_items'     => 'Tutte le rassegne',
			'edit_item'     => 'Modifica rassegna',
			'add_new_item'  => 'Nuova rassegna',
			'search_items'  => 'Cerca rassegne',
			'parent_item'   => 'Rassegna principale',
		),
		'hierarchical'      => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => 'rassegne', 'with_front' => false ),
	) );

	register_taxonomy( AC_TAX_LUOGO, AC_PT, array(
		'labels' => array(
			'name'          => 'Luoghi',
			'singular_name' => 'Luogo',
			'menu_name'     => 'Luoghi',
			'all_items'     => 'Tutti i luoghi',
			'edit_item'     => 'Modifica luogo',
			'add_new_item'  => 'Nuovo luogo',
			'search_items'  => 'Cerca luoghi',
		),
		'hierarchical'      => false,
		'show_admin_column' => false,
		'show_in_rest'      => true,
		'meta_box_cb'       => false, // gestito nel riquadro "Data e luogo"
		'rewrite'           => array( 'slug' => 'luoghi', 'with_front' => false ),
	) );

	register_taxonomy( AC_TAX_STAGIONE, AC_PT, array(
		'labels' => array(
			'name'          => 'Stagioni',
			'singular_name' => 'Stagione',
			'menu_name'     => 'Stagioni / edizioni',
			'all_items'     => 'Tutte le stagioni',
			'edit_item'     => 'Modifica stagione',
			'add_new_item'  => 'Nuova stagione',
		),
		'hierarchical'      => true,
		'show_admin_column' => false,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => 'stagioni', 'with_front' => false ),
	) );
}
add_action( 'init', 'ac_register_types', 5 );
