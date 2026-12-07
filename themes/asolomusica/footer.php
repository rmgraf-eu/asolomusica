</main>

<footer class="site-footer">
	<div class="wrap footer-grid">
		<div class="footer-brand">
			<?php if ( $logo = am_logo_url() ) : ?>
				<img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( am_mod( 'brand_name' ) ); ?>" class="footer-logo">
			<?php endif; ?>
			<?php if ( am_mod( 'foot_text' ) ) : ?><p><?php echo am_kses( am_mod( 'foot_text' ) ); ?></p><?php endif; ?>
			<?php
			$social = array(
				'social_facebook'  => array( 'fb', 'Facebook' ),
				'social_instagram' => array( 'ig', 'Instagram' ),
				'social_youtube'   => array( 'yt', 'YouTube' ),
				'social_spotify'   => array( 'sp', 'Spotify' ),
			);
			$has = array_filter( array_keys( $social ), function ( $k ) { return (bool) am_mod( $k ); } );
			if ( $has ) :
			?>
			<div class="social">
				<?php foreach ( $has as $k ) : ?>
					<a href="<?php echo esc_url( am_mod( $k ) ); ?>" aria-label="<?php echo esc_attr( $social[ $k ][1] ); ?>" target="_blank" rel="noopener"><?php echo am_icon( $social[ $k ][0] ); ?></a>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		</div>

		<div>
			<?php if ( am_mod( 'foot_contacts_title' ) ) : ?><h5><?php echo esc_html( am_mod( 'foot_contacts_title' ) ); ?></h5><?php endif; ?>
			<?php if ( am_mod( 'foot_address' ) ) : ?><p><?php echo am_kses( am_mod( 'foot_address' ) ); ?></p><?php endif; ?>
			<p>
				<?php if ( $tel = am_mod( 'foot_phone' ) ) : ?><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $tel ) ); ?>"><?php echo esc_html( $tel ); ?></a><br><?php endif; ?>
				<?php if ( $mail = am_mod( 'foot_email' ) ) : ?><a href="mailto:<?php echo esc_attr( antispambot( $mail ) ); ?>"><?php echo esc_html( antispambot( $mail ) ); ?></a><br><?php endif; ?>
				<?php if ( $pec = am_mod( 'foot_pec' ) ) : ?><small>PEC: <?php echo esc_html( antispambot( $pec ) ); ?></small><?php endif; ?>
			</p>
		</div>

		<?php foreach ( array( 1, 2 ) as $n ) : ?>
		<div>
			<?php if ( am_mod( "foot_menu{$n}_title" ) ) : ?><h5><?php echo esc_html( am_mod( "foot_menu{$n}_title" ) ); ?></h5><?php endif; ?>
			<?php
			if ( has_nav_menu( "footer{$n}" ) ) {
				wp_nav_menu( array( 'theme_location' => "footer{$n}", 'container' => false, 'depth' => 1, 'menu_class' => 'footer-menu' ) );
			} elseif ( current_user_can( 'edit_theme_options' ) ) {
				echo '<p class="footer-hint"><a href="' . esc_url( admin_url( 'nav-menus.php?action=locations' ) ) . '">Assegna un menu a "Footer: colonna ' . (int) $n . '"</a></p>';
			}
			?>
		</div>
		<?php endforeach; ?>

		<?php
		$partners = array();
		for ( $p = 1; $p <= 6; $p++ ) {
			if ( am_mod( "partner{$p}_img" ) ) $partners[] = array( am_mod( "partner{$p}_img" ), am_mod( "partner{$p}_url" ) );
		}
		if ( $partners ) :
		?>
		<div class="footer-partners">
			<?php if ( am_mod( 'foot_partners_title' ) ) : ?><h5><?php echo esc_html( am_mod( 'foot_partners_title' ) ); ?></h5><?php endif; ?>
			<div class="partners">
				<?php foreach ( $partners as $pt ) : ?>
					<?php if ( $pt[1] ) : ?><a href="<?php echo esc_url( $pt[1] ); ?>" target="_blank" rel="noopener"><?php endif; ?>
					<img src="<?php echo esc_url( $pt[0] ); ?>" alt="" loading="lazy">
					<?php if ( $pt[1] ) : ?></a><?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>
	</div>
	<div class="wrap footer-bottom">
		<span><?php echo esc_html( str_replace( '{anno}', gmdate( 'Y' ), am_mod( 'foot_copy' ) ) ); ?></span>
		<?php if ( am_mod( 'foot_totop' ) ) : ?><a href="#top" class="to-top"><?php echo esc_html( am_mod( 'foot_totop' ) ); ?></a><?php endif; ?>
	</div>
</footer>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
<?php wp_footer(); ?>
</body>
</html>
