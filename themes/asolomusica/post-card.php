<article <?php post_class( 'post-card reveal' ); ?>>
	<a href="<?php the_permalink(); ?>" class="post-card-img">
		<?php if ( has_post_thumbnail() ) : the_post_thumbnail( 'am-card', array( 'loading' => 'lazy' ) ); else : ?>
			<span class="news-placeholder"><?php echo esc_html( mb_substr( get_the_title(), 0, 1 ) ); ?></span>
		<?php endif; ?>
	</a>
	<div class="post-card-body">
		<?php if ( 'post' === get_post_type() ) : ?><span class="tag"><?php echo esc_html( am_news_tag( get_post() ) ); ?></span><?php endif; ?>
		<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
		<?php if ( 'post' === get_post_type() ) : ?><span class="date"><?php echo esc_html( get_the_date() ); ?></span><?php endif; ?>
	</div>
</article>
