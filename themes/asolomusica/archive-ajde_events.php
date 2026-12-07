<?php
/**
 * Archivio eventi EventON → calendario del tema
 */
get_header();
am_page_hero( am_mod( 'archive_title' ), am_mod( 'cal_eyebrow' ), esc_html( am_mod( 'archive_intro' ) ) );
?>
<section class="calendar calendar-page">
	<div class="wrap">
		<?php am_events_browser( am_get_events() ); ?>
		<?php if ( am_mod( 'cal_pdf_url' ) ) : ?><div class="calendar-foot"><?php am_button( am_mod( 'cal_pdf_text' ), am_mod( 'cal_pdf_url' ), 'link-arrow' ); ?></div><?php endif; ?>
	</div>
</section>
<?php
get_footer();
