<?php
$next  = am_mod( 'next_show' ) ? am_next_event() : null;
$mesi  = am_months();
$bg    = am_mod( 'hero_bg' );
$layers = array(
	array( 'layer-sky', 0.15, am_mod( 'hero_layer1' ) ),
	array( 'layer-hills', 0.3, am_mod( 'hero_layer2' ) ),
	array( 'layer-rocca', 0.5, am_mod( 'hero_layer3' ) ),
);
?>
<section class="hero<?php echo $next ? '' : ' hero-solo'; ?>" <?php echo am_mod( 'hero_parallax' ) ? 'data-parallax' : ''; ?>>
	<div class="hero-layers" aria-hidden="true">
		<?php if ( $bg ) : ?>
			<div class="layer layer-full" data-speed="0.25" style="background-image:url('<?php echo esc_url( $bg ); ?>')"></div>
		<?php else : foreach ( $layers as $l ) : if ( ! $l[2] ) continue; ?>
			<div class="layer <?php echo esc_attr( $l[0] ); ?>" data-speed="<?php echo esc_attr( $l[1] ); ?>" style="background-image:url('<?php echo esc_url( $l[2] ); ?>')"></div>
		<?php endforeach; endif; ?>
		<div class="hero-veil"></div>
	</div>

	<div class="wrap hero-inner">
		<div class="hero-copy reveal">
			<?php if ( am_mod( 'hero_eyebrow' ) ) : ?><p class="eyebrow"><?php echo esc_html( am_mod( 'hero_eyebrow' ) ); ?></p><?php endif; ?>
			<h1><?php echo am_kses( am_mod( 'hero_title' ) ); ?></h1>
			<?php if ( am_mod( 'hero_lead' ) ) : ?><p class="lead"><?php echo esc_html( am_mod( 'hero_lead' ) ); ?></p><?php endif; ?>
			<div class="hero-cta">
				<?php am_button( am_mod( 'hero_cta1_text' ), am_mod( 'hero_cta1_url' ), 'btn btn-gold' ); ?>
				<?php if ( am_mod( 'hero_cta2_url' ) ) am_button( am_mod( 'hero_cta2_text' ), am_mod( 'hero_cta2_url' ), 'btn btn-ghost' ); ?>
			</div>
		</div>

		<?php if ( $next && am_ac() ) :
			ac_render_next( $next, array(
				'label'     => am_mod( 'next_label' ),
				'countdown' => (bool) am_mod( 'next_countdown' ),
				'buy'       => am_mod( 'next_btn' ),
				'ics'       => (bool) am_mod( 'ics_label' ),
			) );
		elseif ( $next ) : ?>
		<aside class="next-card reveal" style="--accent: <?php echo esc_attr( $next['colore'] ); ?>">
			<div class="next-label"><span class="pulse"></span> <?php echo esc_html( am_mod( 'next_label' ) ); ?></div>
			<div class="next-date">
				<span class="d"><?php echo (int) $next['g']; ?></span>
				<span class="my"><?php echo esc_html( $mesi[ $next['m'] ] ); ?><br><?php echo (int) $next['y']; ?></span>
			</div>
			<h2 class="next-title"><a href="<?php echo esc_url( $next['url'] ); ?>"><?php echo esc_html( $next['titolo'] ); ?></a></h2>
			<?php if ( $next['sotto'] ) : ?><p class="next-sub"><?php echo esc_html( $next['sotto'] ); ?></p><?php endif; ?>
			<ul class="next-meta">
				<li><?php echo am_icon( 'clock' ); ?> <?php echo esc_html( ucfirst( $next['dow'] ) ); ?><?php echo $next['ora'] ? ', ore ' . esc_html( $next['ora'] ) : ''; ?></li>
				<?php if ( $next['luogo'] ) : ?><li><?php echo am_icon( 'pin' ); ?> <?php echo esc_html( $next['luogo'] ); ?></li><?php endif; ?>
				<li><?php echo am_icon( 'note' ); ?> <?php echo esc_html( $next['rnome'] ); ?></li>
			</ul>
			<?php if ( am_mod( 'next_countdown' ) ) : ?>
			<div class="countdown" data-target="<?php echo esc_attr( am_iso( $next['start'] ) ); ?>">
				<div><b data-cd="d">00</b><span>giorni</span></div>
				<div><b data-cd="h">00</b><span>ore</span></div>
				<div><b data-cd="m">00</b><span>min</span></div>
				<div><b data-cd="s">00</b><span>sec</span></div>
			</div>
			<?php endif; ?>
			<div class="next-actions">
				<?php
				if ( 'soldout' === $next['stato'] ) {
					$labels = am_status_labels();
					echo '<span class="status status-soldout next-status">' . esc_html( $labels['soldout'] ) . '</span>';
					am_button( am_mod( 'btn_info' ), $next['url'], 'btn btn-gold btn-block' );
				} elseif ( $next['ticket'] ) {
					am_button( $next['ticket_l'] ? $next['ticket_l'] : am_mod( 'next_btn' ), $next['ticket'], 'btn btn-gold btn-block' );
				} else {
					am_button( am_mod( 'btn_info' ), $next['url'], 'btn btn-gold btn-block' );
				}
				?>
				<?php if ( am_mod( 'ics_label' ) ) : ?>
				<button type="button" class="btn btn-line btn-block js-ics"<?php echo am_ics_attrs( $next ); ?>><?php echo am_icon( 'cal' ); ?> <?php echo esc_html( am_mod( 'ics_label' ) ); ?></button>
				<?php endif; ?>
			</div>
		</aside>
		<?php endif; ?>
	</div>

	<?php if ( am_mod( 'hero_scroll' ) ) : ?><a href="#dopo-hero" class="scroll-hint" aria-label="Scorri"><span></span></a><?php endif; ?>
</section>
<span id="dopo-hero"></span>
