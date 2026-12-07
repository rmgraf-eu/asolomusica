<?php
/**
 * Impostazioni del tema, menu, script e stili
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'asolomusica', AM_DIR . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 300, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'customize-selective-refresh-widgets' );

	add_image_size( 'am-card', 900, 600, true );
	add_image_size( 'am-wide', 1600, 900, true );

	register_nav_menus( array(
		'primary' => 'Menu principale',
		'footer1' => 'Footer: colonna 1',
		'footer2' => 'Footer: colonna 2',
	) );
} );

add_action( 'widgets_init', function () {
	register_sidebar( array(
		'name'          => 'Barra laterale articoli',
		'id'            => 'sidebar-blog',
		'before_widget' => '<div id="%1$s" class="widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h4 class="widget-title">',
		'after_title'   => '</h4>',
	) );
} );

/** URL di Google Fonts in base alle scelte. */
function am_google_fonts_url() {
	$fonts = am_font_choices();
	$serif = am_mod( 'font_serif' );
	$sans  = am_mod( 'font_sans' );
	$fam   = array();
	if ( isset( $fonts['serif'][ $serif ] ) ) $fam[] = 'family=' . str_replace( ' ', '+', $serif ) . ':' . $fonts['serif'][ $serif ];
	if ( isset( $fonts['sans'][ $sans ] ) )   $fam[] = 'family=' . str_replace( ' ', '+', $sans ) . ':' . $fonts['sans'][ $sans ];
	if ( ! $fam ) return '';
	return 'https://fonts.googleapis.com/css2?' . implode( '&', $fam ) . '&display=swap';
}

add_action( 'wp_enqueue_scripts', function () {
	if ( am_mod( 'google_fonts' ) && ( $gf = am_google_fonts_url() ) ) {
		wp_enqueue_style( 'am-fonts', $gf, array(), null );
	}
	$css = AM_DIR . '/theme.css';
	wp_enqueue_style( 'am-theme', AM_URI . '/theme.css', array(), AM_VERSION . '.' . ( file_exists( $css ) ? filemtime( $css ) : 0 ) );
	wp_add_inline_style( 'am-theme', am_inline_css() );

	$js = AM_DIR . '/app.js';
	wp_enqueue_script( 'am-app', AM_URI . '/app.js', array(), AM_VERSION . '.' . ( file_exists( $js ) ? filemtime( $js ) : 0 ), true );
	wp_localize_script( 'am-app', 'AM', array(
		'tz'       => wp_timezone_string(),
		'percent'  => (float) am_mod( 'sup_percent' ),
		'nlOk'     => am_mod( 'nl_ok' ),
		'nlErrMail'=> 'Inserisci un indirizzo email valido.',
		'nlErrPriv'=> 'Per iscriverti devi accettare la privacy policy.',
		'icsToast' => 'Evento scaricato: apri il file per salvarlo nel tuo calendario',
		'site'     => get_bloginfo( 'name' ),
		'host'     => wp_parse_url( home_url(), PHP_URL_HOST ),
	) );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
} );

add_action( 'wp_head', function () {
	echo "<script>document.documentElement.classList.add('js');</script>\n";
	if ( am_mod( 'google_fonts' ) ) {
		echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
	}
}, 1 );

/** Variabili CSS dal pannello Personalizza. */
function am_inline_css() {
	$map = array(
		'--ink'      => 'c_ink',
		'--ink-2'    => 'c_ink2',
		'--paper'    => 'c_paper',
		'--ivory'    => 'c_ivory',
		'--line'     => 'c_line',
		'--muted'    => 'c_muted',
		'--gold'     => 'c_gold',
		'--gold-2'   => 'c_gold2',
		'--bordeaux' => 'c_bordeaux',
		'--ok'       => 'c_ok',
		'--warn'     => 'c_warn',
	);
	$out = ':root{';
	foreach ( $map as $var => $key ) {
		$v = sanitize_hex_color( am_mod( $key ) );
		if ( $v ) $out .= $var . ':' . $v . ';';
	}
	$out .= '--ink-rgb:' . am_rgb( am_mod( 'c_ink' ) ) . ';';
	$out .= '--bordeaux-rgb:' . am_rgb( am_mod( 'c_bordeaux' ) ) . ';';
	$out .= '--serif:"' . esc_attr( am_mod( 'font_serif' ) ) . '",Georgia,"Times New Roman",serif;';
	$out .= '--sans:"' . esc_attr( am_mod( 'font_sans' ) ) . '",system-ui,-apple-system,"Segoe UI",sans-serif;';
	$out .= '--radius:' . absint( am_mod( 'radius' ) ) . 'px;';
	$out .= '--base:' . absint( am_mod( 'base_size' ) ) . 'px;';
	$out .= '--logo-h:' . absint( am_mod( 'logo_height' ) ) . 'px;';
	$out .= '--veil:' . ( max( 0, min( 100, (int) am_mod( 'hero_veil' ) ) ) / 100 ) . ';';
	$out .= '--marquee-speed:' . max( 10, (int) am_mod( 'marquee_speed' ) ) . 's;';
	$out .= '}';
	if ( ! am_mod( 'logo_white' ) ) {
		$out .= '.brand-logo,.footer-logo{filter:none!important}';
	}
	return $out;
}

add_filter( 'body_class', function ( $c ) {
	if ( ! am_mod( 'animations' ) ) $c[] = 'no-reveal';
	if ( am_mod( 'topbar_show' ) && am_mod( 'topbar_text' ) ) $c[] = 'has-topbar';
	$c[] = 'width-' . sanitize_html_class( am_mod( 'inner_width' ) );
	return $c;
} );

add_filter( 'excerpt_length', function () { return 26; } );
add_filter( 'excerpt_more', function () { return '…'; } );

/** Menu di riserva: pagine principali. */
function am_menu_fallback( $args ) {
	$pages = get_pages( array( 'parent' => 0, 'sort_column' => 'menu_order,post_title', 'number' => 7 ) );
	if ( ! $pages ) return;
	$cls = ! empty( $args['menu_class'] ) ? $args['menu_class'] : 'menu';
	echo '<ul class="' . esc_attr( $cls ) . '">';
	foreach ( $pages as $p ) {
		printf( '<li class="menu-item"><a href="%s">%s</a></li>', esc_url( get_permalink( $p ) ), esc_html( get_the_title( $p ) ) );
	}
	echo '</ul>';
}

/** Pulsante apri/chiudi per i sottomenu (mobile). */
add_filter( 'walker_nav_menu_start_el', function ( $out, $item, $depth, $args ) {
	if ( isset( $args->theme_location ) && 'primary' === $args->theme_location && in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
		$out .= '<button type="button" class="sub-toggle" aria-expanded="false" aria-label="Apri sottomenu"><span></span></button>';
	}
	return $out;
}, 10, 4 );

/** Nessun "Categoria:" davanti ai titoli d'archivio. */
add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
