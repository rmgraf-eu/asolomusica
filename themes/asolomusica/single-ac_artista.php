<?php
/**
 * Scheda artista (plugin Asolo Concerti)
 */
get_header();
while ( have_posts() ) :
	the_post();
	$a = ac_artist_data( get_the_ID() );
	am_page_hero( get_the_title(), $a['ruolo'] ? esc_html( $a['ruolo'] ) : 'Artista', '' );
	$future = ac_get_concerts( array( 'artista' => get_the_ID() ) );
	$past   = ac_get_concerts( array( 'artista' => get_the_ID(), 'past' => 'solo', 'limit' => 20 ) );
	?>
	<article <?php post_class( 'page-body' ); ?>>
		<div class="wrap artist-grid">
			<?php if ( $a['img'] ) : ?><figure class="artist-photo"><img src="<?php echo esc_url( get_the_post_thumbnail_url( get_the_ID(), 'large' ) ); ?>" alt="<?php echo esc_attr( $a['nome'] ); ?>"></figure><?php endif; ?>
			<div class="artist-main">
			<div class="entry-content">
				<?php the_content(); ?>
				<?php if ( $a['sito'] ) : ?><p><a class="link-arrow" href="<?php echo esc_url( $a['sito'] ); ?>" target="_blank" rel="noopener">Sito ufficiale →</a></p><?php endif; ?>
			</div>
				<?php if ( $future || $past ) : ?>
				<div class="artist-concerts">
					<?php if ( $future ) : ?>
						<div class="section-head"><div><p class="eyebrow dark">In programma</p><h2>Prossimi concerti</h2></div></div>
						<div class="events" data-view="list"><?php foreach ( $future as $ev ) ac_render_card( $ev ); ?></div>
					<?php endif; ?>
					<?php if ( $past ) : ?>
						<div class="section-head past-head"><div><p class="eyebrow dark">Archivio</p><h2>Ha suonato per noi</h2></div></div>
						<div class="events events-past" data-view="list"><?php foreach ( $past as $ev ) ac_render_card( $ev ); ?></div>
					<?php endif; ?>
				</div>
				<?php endif; ?>
			</div>
		</div>
	</article>
	<?php
endwhile;
get_footer();
