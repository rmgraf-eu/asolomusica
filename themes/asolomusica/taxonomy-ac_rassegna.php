<?php
/**
 * Pagina di una rassegna (plugin Asolo Concerti)
 */
get_header();
$term = get_queried_object();
$r    = ac_rassegna_data( $term );
$col  = $r['colore'] ? $r['colore'] : ac_opt( 'fallback_color' );
am_page_hero( $r['nome'], $r['meta'] ? esc_html( $r['meta'] ) : 'Rassegna', esc_html( $r['testo'] ), $r['img'], $col );
$future = ac_get_concerts( array( 'rassegna' => $term->slug ) );
$past   = ac_get_concerts( array( 'rassegna' => $term->slug, 'past' => 'solo', 'limit' => 12 ) );
?>
<section class="calendar calendar-page" style="--accent: <?php echo esc_attr( $col ); ?>">
	<div class="wrap">
		<?php if ( $term->description && $r['testo'] !== wp_strip_all_tags( $term->description ) ) : ?>
			<div class="entry-content calendar-intro"><?php echo wp_kses_post( wpautop( $term->description ) ); ?></div>
		<?php endif; ?>
		<?php am_events_browser( $future, array( 'chips' => false, 'empty' => 'Al momento non ci sono concerti in programma per questa rassegna.' ) ); ?>
		<?php if ( $past ) : ?>
			<div class="section-head past-head"><div><p class="eyebrow dark">Archivio</p><h2>Concerti passati</h2></div></div>
			<div class="events events-past" data-view="list"><?php foreach ( $past as $ev ) ac_render_card( $ev ); ?></div>
		<?php endif; ?>
		<div class="calendar-foot"><?php am_button( am_mod( 'cal_btn_text' ), ac_archive_url(), 'btn btn-dark' ); ?></div>
	</div>
</section>
<?php
get_footer();
