<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link sr-only" href="#main">Vai al contenuto</a>

<?php if ( am_mod( 'topbar_show' ) && am_mod( 'topbar_text' ) ) : ?>
<div class="topbar">
	<div class="wrap">
		<?php if ( am_mod( 'topbar_url' ) ) : ?>
			<a href="<?php echo esc_url( am_url( am_mod( 'topbar_url' ) ) ); ?>"><?php echo esc_html( am_mod( 'topbar_text' ) ); ?> <?php echo am_icon( 'arrow' ); ?></a>
		<?php else : ?>
			<span><?php echo esc_html( am_mod( 'topbar_text' ) ); ?></span>
		<?php endif; ?>
	</div>
</div>
<?php endif; ?>

<header class="site-header" id="top">
	<div class="wrap header-inner">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="brand" rel="home">
			<?php if ( $logo = am_logo_url() ) : ?>
				<img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( am_mod( 'brand_name' ) ); ?>" class="brand-logo">
			<?php endif; ?>
			<?php if ( am_mod( 'show_brand_text' ) || ! $logo ) : ?>
				<span class="brand-text"><strong><?php echo esc_html( am_mod( 'brand_name' ) ); ?></strong><?php if ( am_mod( 'brand_sub' ) ) : ?><em><?php echo esc_html( am_mod( 'brand_sub' ) ); ?></em><?php endif; ?></span>
			<?php endif; ?>
		</a>

		<nav class="main-nav" id="main-nav" aria-label="Menu principale">
			<div class="main-nav-head">
				<span class="main-nav-title"><?php echo esc_html( am_mod( 'brand_name' ) ); ?></span>
				<button type="button" class="nav-close" aria-label="Chiudi menu"><?php echo am_icon( 'close' ); ?></button>
			</div>
			<?php
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'menu',
				'depth'          => 3,
				'fallback_cb'    => 'am_menu_fallback',
			) );
			?>
			<?php if ( am_mod( 'header_cta_url' ) ) : ?>
			<div class="main-nav-foot">
				<?php am_button( am_mod( 'header_cta_text' ), am_mod( 'header_cta_url' ), 'btn btn-gold btn-block' ); ?>
			</div>
			<?php endif; ?>
		</nav>

		<div class="header-actions">
			<?php if ( am_mod( 'lang_show' ) && function_exists( 'at_switcher' ) ) : ?>
				<?php echo at_switcher( 'lang' ); // phpcs:ignore -- HTML già escapato dal plugin Asolo Traduzioni ?>
			<?php elseif ( am_mod( 'lang_show' ) ) : ?>
				<span class="lang"><?php echo esc_html( am_mod( 'lang_current' ) ); ?><?php if ( am_mod( 'lang_other' ) ) : ?> <?php if ( am_mod( 'lang_other_url' ) ) : ?><a href="<?php echo esc_url( am_mod( 'lang_other_url' ) ); ?>" hreflang="<?php echo esc_attr( strtolower( am_mod( 'lang_other' ) ) ); ?>">/ <?php echo esc_html( am_mod( 'lang_other' ) ); ?></a><?php else : ?><span>/ <?php echo esc_html( am_mod( 'lang_other' ) ); ?></span><?php endif; ?><?php endif; ?></span>
			<?php endif; ?>
			<?php if ( am_mod( 'header_cta_url' ) ) am_button( am_mod( 'header_cta_text' ), am_mod( 'header_cta_url' ), 'btn btn-gold btn-sm header-cta' ); ?>
			<button class="burger" type="button" aria-label="Apri menu" aria-controls="main-nav" aria-expanded="false"><span></span><span></span></button>
		</div>
	</div>
</header>
<div class="nav-backdrop" hidden></div>

<main id="main" class="site-main">
