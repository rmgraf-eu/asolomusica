<?php
/**
 * Articoli (e altri tipi di contenuto)
 */
get_header();
while ( have_posts() ) :
	the_post();
	$eyebrow = '';
	if ( 'post' === get_post_type() && am_mod( 'blog_sidebar' ) ) {
		$eyebrow = esc_html( am_news_tag( get_post() ) ) . ' · ' . esc_html( get_the_date() );
	}
	am_page_hero( get_the_title(), $eyebrow, '', am_hero_image_for( get_the_ID() ) );
	?>
	<article <?php post_class( 'page-body' ); ?>>
		<div class="wrap entry-wrap">
			<?php if ( has_post_thumbnail() && 'post' === get_post_type() ) : ?>
				<figure class="entry-figure"><?php the_post_thumbnail( 'large' ); ?></figure>
			<?php endif; ?>
			<div class="entry-content">
				<?php the_content(); ?>
				<?php wp_link_pages( array( 'before' => '<nav class="pagination">', 'after' => '</nav>' ) ); ?>
			</div>
			<?php if ( 'post' === get_post_type() ) : ?>
			<nav class="post-nav">
				<div><?php previous_post_link( '%link', '← %title' ); ?></div>
				<div><?php next_post_link( '%link', '%title →' ); ?></div>
			</nav>
			<?php endif; ?>
			<?php if ( comments_open() || get_comments_number() ) comments_template(); ?>
		</div>
	</article>
	<?php
endwhile;
get_footer();
