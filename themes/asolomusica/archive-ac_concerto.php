<?php
/**
 * Calendario completo (plugin Asolo Concerti)
 */
get_header();
am_page_hero( am_mod( 'archive_title' ), am_mod( 'cal_eyebrow' ), esc_html( am_mod( 'archive_intro' ) ) );
?>
<section class="calendar calendar-page">
	<div class="wrap">
		<?php am_events_browser( ac_get_concerts() ); ?>
		<div class="calendar-foot">
			<?php if ( am_mod( 'cal_pdf_url' ) ) am_button( am_mod( 'cal_pdf_text' ), am_mod( 'cal_pdf_url' ), 'link-arrow' ); ?>
			<?php echo do_shortcode( '[calendario_ics]' ); ?>
		</div>
	</div>
</section>
<?php
get_footer();
