<?php
/**
 * Singolo concerto (plugin Asolo Concerti)
 * Sinistra: testo, programma, interpreti, lista d'attesa, pulsanti PDF.
 * Destra: locandina, biglietti; sotto: luogo con mappa.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$ev  = ac_build( get_the_ID() );
	// La locandina va nella colonna destra: in testata usiamo l'immagine della rassegna (o quella predefinita)
	$bg  = $ev['rassegna'] && $ev['rassegna']['img'] ? $ev['rassegna']['img'] : '';
	$eye = $ev['rassegna'] ? '<a href="' . esc_url( $ev['rassegna']['url'] ) . '">' . esc_html( $ev['rnome'] ) . '</a>' : esc_html( $ev['rnome'] );
	am_page_hero( get_the_title(), $eye, esc_html( $ev['sotto'] ), $bg, $ev['colore'] );
	?>
	<article <?php post_class( 'event-single' ); ?> style="--accent: <?php echo esc_attr( $ev['colore'] ); ?>">
		<div class="wrap ev-layout">
			<aside class="ev-side-top">
				<?php ac_render_poster( $ev ); ?>
				<?php ac_render_ticket_box( $ev ); ?>
			</aside>

			<div class="ev-main">
				<?php if ( in_array( $ev['stato'], array( 'annullato', 'rinviato' ), true ) ) : ?>
					<p class="ac-alert-state">Questo concerto è <strong><?php echo esc_html( strtolower( ac_statuses()[ $ev['stato'] ] ) ); ?></strong>.</p>
				<?php endif; ?>
				<?php if ( has_excerpt() ) : ?><p class="ev-lead"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
				<div class="entry-content"><?php the_content(); ?></div>
				<?php ac_render_program( $ev ); ?>
				<?php ac_render_artists( $ev['artisti'] ); ?>
				<?php ac_render_waitlist_form( $ev ); ?>
				<?php ac_render_documents( $ev ); ?>
			</div>

			<aside class="ev-side-bottom ac-side">
				<?php ac_render_venue( $ev['luogo_data'] ); ?>
			</aside>
		</div>
	</article>
	<?php
	if ( am_mod( 'single_related' ) && $ev['rassegna'] ) :
		$rel = ac_get_concerts( array( 'rassegna' => $ev['rassegna']['key'], 'exclude' => get_the_ID(), 'limit' => 3 ) );
		if ( $rel ) :
			?>
			<section class="calendar related">
				<div class="wrap">
					<div class="section-head"><div><p class="eyebrow dark"><?php echo esc_html( $ev['rnome'] ); ?></p><h2><?php echo esc_html( am_mod( 'single_related_t' ) ); ?></h2></div>
					<?php am_button( 'Tutta la rassegna →', $ev['rassegna']['url'], 'link-arrow' ); ?></div>
					<div class="events" data-view="grid"><?php foreach ( $rel as $r ) ac_render_card( $r ); ?></div>
				</div>
			</section>
			<?php
		endif;
	endif;
endwhile;
get_footer();
