<?php
/**
 * Template Name: Calendario concerti
 * Calendario completo: prossimi concerti e archivio per anno, con filtri per mese, rassegna e luogo.
 * Il contenuto della pagina appare sopra il calendario.
 */
get_header();
while ( have_posts() ) :
	the_post();
	am_page_hero( get_the_title(), am_mod( 'cal_eyebrow' ), has_excerpt() ? get_the_excerpt() : am_mod( 'archive_intro' ), am_hero_image_for( get_the_ID() ) );
	?>
	<section class="calendar calendar-page">
		<div class="wrap">
			<?php if ( '' !== trim( get_the_content() ) ) : ?><div class="entry-content calendar-intro"><?php the_content(); ?></div><?php endif; ?>
			<?php if ( am_ac() && function_exists( 'am_calendar_page' ) ) { am_calendar_page(); } else { am_events_browser( am_get_events() ); } ?>
			<?php if ( am_mod( 'cal_pdf_url' ) ) : ?><div class="calendar-foot"><?php am_button( am_mod( 'cal_pdf_text' ), am_mod( 'cal_pdf_url' ), 'link-arrow' ); ?></div><?php endif; ?>
		</div>
	</section>
	<?php
endwhile;
get_footer();
