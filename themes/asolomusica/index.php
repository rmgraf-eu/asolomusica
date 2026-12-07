<?php
/**
 * Elenco articoli, archivi e ricerca
 */
get_header();

if ( is_search() ) {
	$title   = 'Risultati per “' . esc_html( get_search_query() ) . '”';
	$eyebrow = 'Ricerca';
} elseif ( is_archive() ) {
	$title   = get_the_archive_title();
	$eyebrow = is_category() ? 'Categoria' : ( is_tag() ? 'Tag' : 'Archivio' );
} elseif ( is_home() && get_option( 'page_for_posts' ) ) {
	$title   = get_the_title( get_option( 'page_for_posts' ) );
	$eyebrow = am_mod( 'news_eyebrow' );
} else {
	$title   = am_mod( 'news_title' );
	$eyebrow = am_mod( 'news_eyebrow' );
}
$img = am_mod( 'inner_bg' );
if ( is_home() && get_option( 'page_for_posts' ) ) $img = am_hero_image_for( (int) get_option( 'page_for_posts' ) );

am_page_hero( $title, $eyebrow, is_archive() ? get_the_archive_description() : '', $img );
?>
<section class="listing">
	<div class="wrap">
		<?php if ( is_search() ) : ?><div class="listing-search"><?php get_search_form(); ?></div><?php endif; ?>
		<?php if ( have_posts() ) : ?>
			<div class="post-grid">
				<?php while ( have_posts() ) : the_post(); get_template_part( 'post-card' ); endwhile; ?>
			</div>
			<nav class="pagination" aria-label="Pagine">
				<?php echo paginate_links( array( 'prev_text' => '←', 'next_text' => '→', 'mid_size' => 1 ) ); ?>
			</nav>
		<?php else : ?>
			<p class="empty-note">Non abbiamo trovato contenuti.</p>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
