<?php
/**
 * Template di riserva: scheda artista
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
while ( have_posts() ) :
	the_post();
	$a = ac_artist_data( get_the_ID() );
	?>
	<div class="ac-page">
		<div class="ac-wrap ac-artist-page">
			<?php if ( $a['img'] ) : ?><img class="ac-artist-photo" src="<?php echo esc_url( $a['img'] ); ?>" alt="<?php echo esc_attr( $a['nome'] ); ?>"><?php endif; ?>
			<div>
				<?php if ( $a['ruolo'] ) : ?><p class="eyebrow dark"><?php echo esc_html( $a['ruolo'] ); ?></p><?php endif; ?>
				<h1 class="ac-title"><?php the_title(); ?></h1>
				<div class="entry-content"><?php the_content(); ?></div>
				<?php if ( $a['sito'] ) : ?><p><a class="link-arrow" href="<?php echo esc_url( $a['sito'] ); ?>" target="_blank" rel="noopener">Sito ufficiale →</a></p><?php endif; ?>
			</div>
		</div>
		<div class="ac-wrap">
			<?php ac_render_browser( ac_get_concerts( array( 'artista' => get_the_ID() ) ), array( 'head' => '<h2>Prossimi concerti</h2>', 'months' => false, 'chips' => false, 'toggle' => false, 'empty' => 'Nessun concerto in programma.' ) ); ?>
		</div>
	</div>
	<?php
endwhile;
get_footer();
