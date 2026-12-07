<?php
/**
 * Pagina di un luogo (plugin Asolo Concerti)
 */
get_header();
$l = ac_luogo_data( get_queried_object() );
am_page_hero( $l['nome'], 'Luogo', esc_html( $l['completo'] ), $l['img'] );
?>
<section class="calendar calendar-page">
	<div class="wrap">
		<div class="venue-grid">
			<div class="entry-content">
				<?php if ( $l['testo'] ) echo wp_kses_post( wpautop( get_queried_object()->description ) ); ?>
				<?php ac_render_venue( $l ); ?>
			</div>
		</div>
		<?php am_events_browser( ac_get_concerts( array( 'luogo' => (string) $l['id'] ) ), array( 'head' => '<p class="eyebrow dark">In programma</p><h2>Prossimi concerti</h2>', 'empty' => 'Al momento non ci sono concerti in programma in questo luogo.' ) ); ?>
	</div>
</section>
<?php
get_footer();
