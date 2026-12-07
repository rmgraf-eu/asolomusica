<?php
/**
 * Template Name: Larghezza piena (senza testata)
 * Per pagine costruite con WPBakery che hanno già una loro apertura.
 */
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<div class="header-spacer"></div>
	<article <?php post_class( 'page-body page-full' ); ?>>
		<div class="entry-content"><?php the_content(); ?></div>
	</article>
	<?php
endwhile;
get_footer();
