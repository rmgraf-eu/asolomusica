<?php
$rows = array();
for ( $n = 1; $n <= 3; $n++ ) {
	if ( am_mod( "focus_l{$n}_label" ) || am_mod( "focus_l{$n}_value" ) ) $rows[] = array( am_mod( "focus_l{$n}_label" ), am_mod( "focus_l{$n}_value" ) );
}
?>
<section class="focus<?php echo am_mod( 'focus_reverse' ) ? ' is-reverse' : ''; ?>">
	<div class="focus-media reveal"<?php if ( am_mod( 'focus_image' ) ) : ?> style="background-image:url('<?php echo esc_url( am_mod( 'focus_image' ) ); ?>')"<?php endif; ?>>
		<?php if ( am_mod( 'focus_tag' ) ) : ?><span class="focus-tag"><?php echo esc_html( am_mod( 'focus_tag' ) ); ?></span><?php endif; ?>
	</div>
	<div class="focus-copy reveal">
		<?php if ( am_mod( 'focus_eyebrow' ) ) : ?><p class="eyebrow dark"><?php echo esc_html( am_mod( 'focus_eyebrow' ) ); ?></p><?php endif; ?>
		<h2><?php echo am_kses( am_mod( 'focus_title' ) ); ?></h2>
		<?php if ( am_mod( 'focus_text' ) ) : ?><p><?php echo nl2br( esc_html( am_mod( 'focus_text' ) ) ); ?></p><?php endif; ?>
		<?php if ( $rows ) : ?>
		<ul class="focus-list">
			<?php foreach ( $rows as $r ) : ?><li><b><?php echo esc_html( $r[0] ); ?></b><span><?php echo esc_html( $r[1] ); ?></span></li><?php endforeach; ?>
		</ul>
		<?php endif; ?>
		<?php if ( am_mod( 'focus_btn_url' ) ) am_button( am_mod( 'focus_btn_text' ), am_mod( 'focus_btn_url' ), 'btn btn-dark' ); ?>
	</div>
</section>
