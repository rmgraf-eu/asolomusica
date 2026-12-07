<?php
$cat   = (int) am_mod( 'news_cat' );
$posts = get_posts( array(
	'post_type'           => 'post',
	'posts_per_page'      => max( 1, (int) am_mod( 'news_count' ) ),
	'cat'                 => $cat,
	'ignore_sticky_posts' => false,
	'no_found_rows'       => true,
) );
if ( ! $posts ) return;

$link = am_mod( 'news_link_url' );
if ( ! $link ) {
	if ( $cat ) {
		$l = get_category_link( $cat );
		$link = is_wp_error( $l ) ? '' : $l;
	} elseif ( get_option( 'page_for_posts' ) ) {
		$link = get_permalink( get_option( 'page_for_posts' ) );
	}
}
$feature = array_shift( $posts );

?>
<section class="news">
	<div class="wrap">
		<div class="section-head reveal">
			<div>
				<?php if ( am_mod( 'news_eyebrow' ) ) : ?><p class="eyebrow dark"><?php echo esc_html( am_mod( 'news_eyebrow' ) ); ?></p><?php endif; ?>
				<?php if ( am_mod( 'news_title' ) ) : ?><h2><?php echo esc_html( am_mod( 'news_title' ) ); ?></h2><?php endif; ?>
			</div>
			<?php if ( $link ) am_button( am_mod( 'news_link_text' ), $link, 'link-arrow' ); ?>
		</div>

		<div class="news-grid<?php echo $posts ? '' : ' is-single'; ?>">
			<a href="<?php echo esc_url( get_permalink( $feature ) ); ?>" class="news-feature reveal">
				<div class="news-feature-img">
					<?php if ( has_post_thumbnail( $feature ) ) : echo get_the_post_thumbnail( $feature, 'am-wide' ); else : ?>
						<span class="news-placeholder"><?php echo esc_html( mb_substr( get_the_title( $feature ), 0, 1 ) ); ?></span>
					<?php endif; ?>
				</div>
				<div class="news-feature-body">
					<span class="tag"><?php echo esc_html( am_news_tag( $feature ) ); ?></span>
					<h3><?php echo esc_html( get_the_title( $feature ) ); ?></h3>
					<p><?php echo esc_html( wp_trim_words( get_the_excerpt( $feature ), 32 ) ); ?></p>
					<span class="date"><?php echo esc_html( am_news_date( $feature ) ); ?></span>
				</div>
			</a>
			<?php if ( $posts ) : ?>
			<div class="news-list">
				<?php foreach ( $posts as $p ) : ?>
				<a href="<?php echo esc_url( get_permalink( $p ) ); ?>" class="news-item reveal">
					<span class="tag"><?php echo esc_html( am_news_tag( $p ) ); ?></span>
					<h4><?php echo esc_html( get_the_title( $p ) ); ?></h4>
					<span class="date"><?php echo esc_html( am_news_date( $p ) ); ?></span>
				</a>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		</div>
	</div>
</section>
