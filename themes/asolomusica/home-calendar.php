<?php
$events = am_get_events( array( 'limit' => max( 1, (int) am_mod( 'cal_limit' ) ) ) );
$head   = '';
if ( am_mod( 'cal_eyebrow' ) ) $head .= '<p class="eyebrow dark">' . esc_html( am_mod( 'cal_eyebrow' ) ) . '</p>';
if ( am_mod( 'cal_title' ) )   $head .= '<h2>' . esc_html( am_mod( 'cal_title' ) ) . '</h2>';
$btn_url = am_mod( 'cal_btn_url' );
if ( ! $btn_url ) $btn_url = am_events_archive_url();
?>
<section class="calendar" id="calendario">
	<div class="wrap">
		<?php am_events_browser( $events, array( 'head' => $head ) ); ?>
		<?php if ( ( am_mod( 'cal_btn_text' ) && $btn_url ) || ( am_mod( 'cal_pdf_url' ) && am_mod( 'cal_pdf_text' ) ) ) : ?>
		<div class="calendar-foot reveal">
			<?php if ( $btn_url ) am_button( am_mod( 'cal_btn_text' ), $btn_url, 'btn btn-dark' ); ?>
			<?php if ( am_mod( 'cal_pdf_url' ) ) am_button( am_mod( 'cal_pdf_text' ), am_mod( 'cal_pdf_url' ), 'link-arrow' ); ?>
		</div>
		<?php endif; ?>
	</div>
</section>
