<?php
/**
 * Pagina di una stagione / edizione (plugin Asolo Concerti): tutti i concerti, anche passati
 */
get_header();
$term = get_queried_object();
am_page_hero( $term->name, 'Stagione', esc_html( wp_strip_all_tags( $term->description ) ) );
?>
<section class="calendar calendar-page">
	<div class="wrap">
		<?php am_events_browser( ac_get_concerts( array( 'stagione' => $term->slug, 'past' => 'si' ) ), array( 'empty' => 'Nessun concerto in questa stagione.' ) ); ?>
	</div>
</section>
<?php
get_footer();
