<?php
/**
 * Home: sezioni nell'ordine scelto in Personalizza → Home: sezioni e ordine
 */
if ( 'posts' === get_option( 'show_on_front' ) && is_home() && get_query_var( 'paged' ) > 1 ) {
	// pagina 2+ del blog in home: elenco articoli normale
	get_template_part( 'index' );
	return;
}

get_header();

$sections = array();
foreach ( am_home_sections() as $key => $label ) {
	if ( am_mod( 'show_' . $key ) ) $sections[ $key ] = (int) am_mod( 'order_' . $key );
}
asort( $sections );

foreach ( array_keys( $sections ) as $key ) {
	get_template_part( 'home-' . $key );
}

if ( am_mod( 'front_content' ) && 'page' === get_option( 'show_on_front' ) ) :
	while ( have_posts() ) : the_post();
		if ( '' !== trim( get_the_content() ) ) : ?>
		<section class="home-content">
			<div class="wrap entry-content"><?php the_content(); ?></div>
		</section>
		<?php endif;
	endwhile;
endif;

get_footer();
