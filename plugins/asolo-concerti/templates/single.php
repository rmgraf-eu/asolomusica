<?php
/**
 * Template di riserva: singolo concerto (usato se il tema non ha single-ac_concerto.php)
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
while ( have_posts() ) :
	the_post();
	$ev = ac_build( get_the_ID() );
	?>
	<div class="ac-page" style="--accent: <?php echo esc_attr( $ev['colore'] ); ?>">
		<div class="ac-wrap">
			<p class="eyebrow dark"><?php echo esc_html( $ev['rnome'] ); ?></p>
			<h1 class="ac-title"><?php the_title(); ?></h1>
			<?php if ( $ev['sotto'] ) : ?><p class="ac-subtitle-front"><?php echo esc_html( $ev['sotto'] ); ?></p><?php endif; ?>
			<div class="ac-single-grid">
				<aside class="ac-single-side-top"><?php ac_render_poster( $ev ); ac_render_ticket_box( $ev ); ?></aside>
				<div class="ac-single-main">
					<div class="entry-content"><?php the_content(); ?></div>
					<?php ac_render_program( $ev ); ?>
					<?php ac_render_artists( $ev['artisti'] ); ?>
					<?php ac_render_waitlist_form( $ev ); ?>
					<?php ac_render_documents( $ev ); ?>
				</div>
				<aside class="ac-single-side-bottom ac-side"><?php ac_render_venue( $ev['luogo_data'] ); ?></aside>
			</div>
		</div>
	</div>
	<?php
endwhile;
get_footer();
