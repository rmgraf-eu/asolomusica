<?php
$pct     = (float) am_mod( 'sup_percent' );
$amount  = (float) am_mod( 'sup_default' );
$credit  = '€ ' . number_format_i18n( round( $amount * $pct / 100 ) );
$result  = esc_html( am_mod( 'sup_result' ) );
$result  = str_replace( '{importo}', '<b id="credito">' . esc_html( $credit ) . '</b>', $result );
?>
<section class="support">
	<?php if ( am_mod( 'sup_image' ) ) : ?><img class="support-violin" src="<?php echo esc_url( am_mod( 'sup_image' ) ); ?>" alt="" aria-hidden="true" loading="lazy"><?php endif; ?>
	<div class="wrap support-inner reveal">
		<div>
			<?php if ( am_mod( 'sup_eyebrow' ) ) : ?><p class="eyebrow"><?php echo esc_html( am_mod( 'sup_eyebrow' ) ); ?></p><?php endif; ?>
			<h2><?php echo am_kses( am_mod( 'sup_title' ) ); ?></h2>
			<?php if ( am_mod( 'sup_text' ) ) : ?><p><?php echo nl2br( esc_html( am_mod( 'sup_text' ) ) ); ?></p><?php endif; ?>
		</div>
		<div class="support-box">
			<?php if ( am_mod( 'sup_calc' ) ) : ?>
			<div class="support-calc" data-percent="<?php echo esc_attr( $pct ); ?>">
				<label for="dono"><?php echo esc_html( am_mod( 'sup_label' ) ); ?></label>
				<div class="calc-row"><span>€</span><input id="dono" type="number" min="0" step="10" value="<?php echo esc_attr( $amount ); ?>" inputmode="numeric"></div>
				<p><?php echo $result; // costruito sopra con esc_html ?><?php if ( am_mod( 'sup_note' ) ) : ?><br><small><?php echo esc_html( am_mod( 'sup_note' ) ); ?></small><?php endif; ?></p>
			</div>
			<?php endif; ?>
			<?php am_button( am_mod( 'sup_btn1_text' ), am_mod( 'sup_btn1_url' ), 'btn btn-gold btn-block' ); ?>
			<?php am_button( am_mod( 'sup_btn2_text' ), am_mod( 'sup_btn2_url' ), 'btn btn-ghost btn-block' ); ?>
		</div>
	</div>
</section>
