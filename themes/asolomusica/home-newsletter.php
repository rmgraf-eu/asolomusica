<?php
$sc      = trim( (string) am_mod( 'nl_shortcode' ) );
$privacy = get_privacy_policy_url();
?>
<section class="newsletter" id="newsletter">
	<div class="wrap newsletter-inner reveal">
		<div>
			<?php if ( am_mod( 'nl_title' ) ) : ?><h2><?php echo esc_html( am_mod( 'nl_title' ) ); ?></h2><?php endif; ?>
			<?php if ( am_mod( 'nl_text' ) ) : ?><p><?php echo esc_html( am_mod( 'nl_text' ) ); ?></p><?php endif; ?>
		</div>
		<?php if ( $sc ) : ?>
			<div class="nl-plugin"><?php echo do_shortcode( $sc ); ?></div>
		<?php else : ?>
			<form class="nl-form" id="nl-form" method="post" novalidate<?php if ( am_mod( 'nl_action' ) ) : ?> action="<?php echo esc_url( am_mod( 'nl_action' ) ); ?>" data-real="1"<?php endif; ?>>
				<label class="sr-only" for="nl-email">Email</label>
				<input id="nl-email" name="<?php echo esc_attr( am_mod( 'nl_field' ) ? am_mod( 'nl_field' ) : 'email' ); ?>" type="email" placeholder="<?php echo esc_attr( am_mod( 'nl_placeholder' ) ); ?>" required>
				<button type="submit" class="btn btn-dark"><?php echo esc_html( am_mod( 'nl_button' ) ); ?></button>
				<label class="nl-privacy"><input type="checkbox" required> <span><?php echo esc_html( am_mod( 'nl_privacy' ) ); ?> <?php if ( $privacy ) : ?><a href="<?php echo esc_url( $privacy ); ?>"><?php echo esc_html( am_mod( 'nl_privacy_link' ) ); ?></a><?php else : echo esc_html( am_mod( 'nl_privacy_link' ) ); endif; ?></span></label>
				<p class="nl-msg" hidden></p>
				<?php if ( ! am_mod( 'nl_action' ) && current_user_can( 'edit_theme_options' ) ) : ?>
					<p class="admin-hint">Nota per l'amministratore (non visibile ai visitatori): il modulo non è ancora collegato. Imposta uno shortcode o un indirizzo di invio in Personalizza → Home: newsletter.</p>
				<?php endif; ?>
			</form>
		<?php endif; ?>
	</div>
</section>
