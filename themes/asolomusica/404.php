<?php
get_header();
am_page_hero( am_mod( 'not_found_t' ), '404' );
?>
<section class="listing">
	<div class="wrap entry-wrap not-found">
		<p class="lead-dark"><?php echo esc_html( am_mod( 'not_found_text' ) ); ?></p>
		<?php get_search_form(); ?>
		<p class="not-found-actions">
			<?php am_button( 'Torna alla home', home_url( '/' ), 'btn btn-dark' ); ?>
			<?php if ( am_events_archive_url() ) am_button( am_mod( 'cal_btn_text' ), am_events_archive_url(), 'btn btn-line' ); ?>
		</p>
	</div>
</section>
<?php
get_footer();
