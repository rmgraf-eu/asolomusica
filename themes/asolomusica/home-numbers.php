<?php
$items = array();
for ( $n = 1; $n <= 4; $n++ ) {
	if ( '' === trim( (string) am_mod( "num{$n}_label" ) ) ) continue;
	$items[] = array( (int) am_mod( "num{$n}_value" ), am_mod( "num{$n}_suffix" ), am_mod( "num{$n}_label" ) );
}
if ( ! $items ) return;
$animate = am_mod( 'num_animate' );
?>
<section class="numbers" id="numeri">
	<div class="wrap numbers-grid" style="--cols: <?php echo count( $items ); ?>">
		<?php foreach ( $items as $it ) : ?>
		<div class="num reveal">
			<b<?php if ( $animate ) : ?> data-count="<?php echo (int) $it[0]; ?>" data-suffix="<?php echo esc_attr( $it[1] ); ?>"<?php endif; ?>><?php echo $animate ? '0' : esc_html( $it[0] . $it[1] ); ?></b>
			<span><?php echo am_kses( $it[2] ); ?></span>
		</div>
		<?php endforeach; ?>
	</div>
</section>
