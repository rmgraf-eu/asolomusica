<?php
$evs = am_get_events( array( 'limit' => max( 1, (int) am_mod( 'marquee_count' ) ) ) );
if ( ! $evs ) return;
$mb = am_months( true );
?>
<div class="marquee" aria-hidden="true">
	<div class="marquee-track">
		<?php for ( $k = 0; $k < 2; $k++ ) : foreach ( $evs as $ev ) : ?>
			<span><b><?php echo (int) $ev['g']; ?> <?php echo esc_html( $mb[ $ev['m'] ] ); ?></b> <?php echo esc_html( $ev['titolo'] ); ?> <i>·</i></span>
		<?php endforeach; endfor; ?>
	</div>
</div>
