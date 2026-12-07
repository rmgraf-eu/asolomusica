<?php
if ( post_password_required() ) return;
?>
<section class="comments" id="comments">
	<?php if ( have_comments() ) : ?>
		<h3><?php echo (int) get_comments_number(); ?> commenti</h3>
		<ol class="comment-list"><?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'avatar_size' => 40 ) ); ?></ol>
		<?php the_comments_navigation(); ?>
	<?php endif; ?>
	<?php comment_form(); ?>
</section>
