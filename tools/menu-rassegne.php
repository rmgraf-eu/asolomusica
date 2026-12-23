<?php
// Aggiunge la pagina "Rassegne" al menu principale, dopo "Calendario" (se non c'è già).
$loc  = get_nav_menu_locations();
$menu = $loc['primary'] ?? 0;
if ( ! $menu ) { echo "Nessun menu assegnato alla posizione principale.\n"; return; }
$page = get_page_by_path( 'rassegne' );
if ( ! $page ) { echo "La pagina /rassegne/ non esiste.\n"; return; }
$items = wp_get_nav_menu_items( $menu );
$after = 0;
foreach ( $items as $it ) {
	if ( (int) $it->object_id === (int) $page->ID && 'page' === $it->object ) { echo "Già nel menu.\n"; return; }
	if ( ! $it->menu_item_parent && false !== stripos( $it->title, 'calendario' ) ) $after = (int) $it->menu_order;
}
if ( ! $after ) $after = count( $items );
foreach ( $items as $it ) { // fa spazio
	if ( (int) $it->menu_order > $after ) wp_update_post( array( 'ID' => $it->ID, 'menu_order' => $it->menu_order + 1 ) );
}
$id = wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object-id' => $page->ID, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-position' => $after + 1, 'menu-item-title' => 'Rassegne' ) );
echo is_wp_error( $id ) ? 'Errore: ' . $id->get_error_message() . "\n" : "Aggiunta al menu principale dopo Calendario.\n";
foreach ( wp_get_nav_menu_items( $menu ) as $it ) if ( ! $it->menu_item_parent ) echo ' - ', $it->title, "\n";
