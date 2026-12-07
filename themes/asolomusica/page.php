<?php
/**
 * Pagine
 */
get_header();
while ( have_posts() ) :
	the_post();
	$parent = wp_get_post_parent_id( get_the_ID() );
	am_page_hero( get_the_title(), $parent ? get_the_title( $parent ) : '', has_excerpt() ? get_the_excerpt() : '', am_hero_image_for( get_the_ID() ) );
	?>
	<article <?php post_class( 'page-body' ); ?>>
		<div class="wrap entry-wrap">
			<div class="entry-content">
				<?php the_content(); ?>
				<?php wp_link_pages( array( 'before' => '<nav class="pagination">', 'after' => '</nav>' ) ); ?>
			</div>
		</div>
	</article>
	<?php
	if ( comments_open() || get_comments_number() ) {
		echo '<div class="wrap entry-wrap">';
		comments_template();
		echo '</div>';
	}
endwhile;
get_footer();
