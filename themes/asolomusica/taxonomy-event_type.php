<?php
/**
 * Pagina di una rassegna (categoria EventON)
 */
get_header();
$term = get_queried_object();
$r    = am_rassegna_data( $term );
$col  = $r && $r['colore'] ? $r['colore'] : am_mod( 'ev_fallback_color' );
am_page_hero( $r ? $r['nome'] : single_term_title( '', false ), $r && $r['meta'] ? esc_html( $r['meta'] ) : 'Rassegna', $r ? esc_html( $r['testo'] ) : '', $r && $r['img'] ? $r['img'] : '', $col );
?>
<section class="calendar calendar-page" style="--accent: <?php echo esc_attr( $col ); ?>">
	<div class="wrap">
		<?php if ( $term && $term->description && $r && $r['testo'] !== wp_strip_all_tags( $term->description ) ) : ?>
			<div class="entry-content calendar-intro"><?php echo wp_kses_post( wpautop( $term->description ) ); ?></div>
		<?php endif; ?>
		<?php am_events_browser( am_get_events( array( 'rassegna' => $term ? $term->slug : '' ) ), array( 'chips' => false ) ); ?>
		<div class="calendar-foot">
			<?php
			$all = am_events_archive_url();
			if ( $all ) am_button( am_mod( 'cal_btn_text' ), $all, 'btn btn-dark' );
			?>
		</div>
	</div>
</section>
<?php
get_footer();
