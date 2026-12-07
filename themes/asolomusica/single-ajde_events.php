<?php
/**
 * Singolo evento EventON
 */
get_header();
while ( have_posts() ) :
	the_post();
	$post_id = get_the_ID();
	$ri      = am_current_ri();
	$times   = array( 'start' => (int) get_post_meta( $post_id, 'evcal_srow', true ), 'end' => (int) get_post_meta( $post_id, 'evcal_erow', true ) );
	$ints    = get_post_meta( $post_id, 'repeat_intervals', true );
	if ( $ri && is_array( $ints ) && isset( $ints[ $ri ][0] ) ) {
		$times = array( 'start' => (int) $ints[ $ri ][0], 'end' => (int) ( isset( $ints[ $ri ][1] ) ? $ints[ $ri ][1] : $ints[ $ri ][0] ) );
	}
	$ev     = am_build_event( get_post(), $times['start'], $times['end'], $ri );
	$labels = am_status_labels();
	$mesi   = am_months();
	$img    = has_post_thumbnail() ? get_the_post_thumbnail_url( $post_id, 'full' ) : ( $ev['rassegna'] && $ev['rassegna']['img'] ? $ev['rassegna']['img'] : '' );
	$past   = max( $ev['start'], $ev['end'] ) < am_local_now();
	?>
	<?php am_page_hero( get_the_title(), $ev['rassegna'] ? '<a href="' . esc_url( $ev['rassegna']['url'] ) . '">' . esc_html( $ev['rnome'] ) . '</a>' : esc_html( $ev['rnome'] ), esc_html( $ev['sotto'] ), $img, $ev['colore'] ); ?>

	<article <?php post_class( 'event-single' ); ?> style="--accent: <?php echo esc_attr( $ev['colore'] ); ?>">
		<div class="wrap event-single-grid">
			<div class="entry-content">
				<?php
				// Contenuto dell'evento: rimuoviamo i box automatici di EventON se presenti
				the_content();
				?>
				<?php if ( $ev['indirizzo'] ) : ?>
				<div class="event-map">
					<iframe title="Mappa" loading="lazy" src="https://maps.google.com/maps?q=<?php echo rawurlencode( $ev['luogo'] . ', ' . $ev['indirizzo'] ); ?>&output=embed"></iframe>
				</div>
				<?php endif; ?>
			</div>

			<aside class="event-aside">
				<div class="next-card event-card-side">
					<?php if ( $past ) : ?><div class="next-label">Concerto passato</div><?php elseif ( $ev['stato'] && ! empty( $labels[ $ev['stato'] ] ) ) : ?><span class="status status-<?php echo esc_attr( $ev['stato'] ); ?>"><?php echo esc_html( $labels[ $ev['stato'] ] ); ?></span><?php endif; ?>
					<div class="next-date">
						<span class="d"><?php echo (int) $ev['g']; ?></span>
						<span class="my"><?php echo esc_html( $mesi[ $ev['m'] ] ); ?><br><?php echo (int) $ev['y']; ?></span>
					</div>
					<ul class="next-meta">
						<li><?php echo am_icon( 'clock' ); ?> <?php echo esc_html( ucfirst( $ev['dow'] ) ); ?><?php echo $ev['ora'] ? ', ore ' . esc_html( $ev['ora'] ) : ''; ?></li>
						<?php if ( $ev['luogo'] ) : ?><li><?php echo am_icon( 'pin' ); ?> <span><?php echo esc_html( $ev['luogo'] ); ?><?php if ( $ev['indirizzo'] ) : ?><br><small><?php echo esc_html( $ev['indirizzo'] ); ?></small><?php endif; ?></span></li><?php endif; ?>
						<li><?php echo am_icon( 'note' ); ?> <?php echo esc_html( $ev['rnome'] ); ?></li>
					</ul>
					<?php if ( ! $past ) : ?>
					<div class="next-actions">
						<?php
						if ( 'soldout' === $ev['stato'] ) {
							$wl = am_mod( 'btn_waitlist_url' );
							if ( $wl ) am_button( am_mod( 'btn_waitlist' ), $wl, 'btn btn-line btn-block' );
						} elseif ( 'annullato' !== $ev['stato'] && $ev['ticket'] ) {
							am_button( $ev['ticket_l'] ? $ev['ticket_l'] : am_mod( 'next_btn' ), $ev['ticket'], 'btn btn-gold btn-block' );
						}
						?>
						<?php if ( 'annullato' !== $ev['stato'] ) : ?>
						<button type="button" class="btn btn-line btn-block js-ics"<?php echo am_ics_attrs( $ev ); ?>><?php echo am_icon( 'cal' ); ?> <?php echo esc_html( am_mod( 'ics_label' ) ); ?></button>
						<?php endif; ?>
					</div>
					<?php endif; ?>
				</div>
			</aside>
		</div>
	</article>

	<?php
	if ( am_mod( 'single_related' ) && $ev['rassegna'] ) :
		$rel = am_get_events( array( 'rassegna' => $ev['rassegna']['key'], 'exclude' => $post_id, 'limit' => 3 ) );
		if ( $rel ) :
			?>
			<section class="calendar related">
				<div class="wrap">
					<div class="section-head"><div><p class="eyebrow dark"><?php echo esc_html( $ev['rnome'] ); ?></p><h2><?php echo esc_html( am_mod( 'single_related_t' ) ); ?></h2></div>
					<?php am_button( 'Tutta la rassegna →', $ev['rassegna']['url'], 'link-arrow' ); ?></div>
					<div class="events" data-view="grid"><?php foreach ( $rel as $r ) am_event_card( $r ); ?></div>
				</div>
			</section>
			<?php
		endif;
	endif;
endwhile;
get_footer();
