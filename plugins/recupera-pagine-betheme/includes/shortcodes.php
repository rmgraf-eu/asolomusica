<?php
/**
 * Shortcode di BeTheme rimasti nei testi delle pagine e degli articoli.
 * Senza BeTheme comparirebbero come testo tra parentesi quadre: qui li
 * mostriamo in forma semplice. Vengono registrati solo se nessun altro
 * tema o plugin li gestisce già.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'init', function () {
	$cols = array( 'one' => 100, 'one_second' => 50, 'one_third' => 33.33, 'two_third' => 66.66, 'one_fourth' => 25, 'three_fourth' => 75, 'one_fifth' => 20, 'two_fifth' => 40, 'three_fifth' => 60, 'four_fifth' => 80, 'one_sixth' => 16.66, 'five_sixth' => 83.33 );
	foreach ( $cols as $tag => $w ) {
		if ( shortcode_exists( $tag ) ) continue;
		add_shortcode( $tag, function ( $a, $c = '' ) use ( $w ) {
			return '<div class="am-mfn-col" style="display:inline-block;vertical-align:top;box-sizing:border-box;padding-right:2rem;width:' . esc_attr( $w ) . '%;min-width:260px;max-width:100%;">' . do_shortcode( wpautop( trim( (string) $c ) ) ) . '</div>';
		} );
	}

	$simple = array(
		'divider'   => function () { return '<hr />'; },
		'button'    => function ( $a, $c = '' ) {
			$a = shortcode_atts( array( 'title' => '', 'link' => '', 'target' => '' ), $a );
			$label = $a['title'] ? $a['title'] : wp_strip_all_tags( (string) $c );
			if ( ! $a['link'] ) return esc_html( $label );
			return '<a class="button am-btn" href="' . esc_url( $a['link'] ) . '"' . ( $a['target'] ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $label ) . '</a>';
		},
		'image'     => function ( $a ) {
			$a = shortcode_atts( array( 'src' => '', 'link' => '', 'alt' => '', 'caption' => '' ), $a );
			if ( ! $a['src'] ) return '';
			$img = '<img src="' . esc_url( $a['src'] ) . '" alt="' . esc_attr( $a['alt'] ) . '" loading="lazy" />';
			if ( $a['link'] ) $img = '<a href="' . esc_url( $a['link'] ) . '">' . $img . '</a>';
			return '<figure class="am-mfn-image">' . $img . ( $a['caption'] ? '<figcaption>' . esc_html( $a['caption'] ) . '</figcaption>' : '' ) . '</figure>';
		},
		'blockquote' => function ( $a, $c = '' ) {
			$a = shortcode_atts( array( 'author' => '' ), $a );
			return '<blockquote>' . do_shortcode( wpautop( (string) $c ) ) . ( $a['author'] ? '<cite>' . esc_html( $a['author'] ) . '</cite>' : '' ) . '</blockquote>';
		},
		'dropcap'   => function ( $a, $c = '' ) { return do_shortcode( (string) $c ); },
		'highlight' => function ( $a, $c = '' ) { return '<mark>' . do_shortcode( (string) $c ) . '</mark>'; },
		'tooltip'   => function ( $a, $c = '' ) { return do_shortcode( (string) $c ); },
		'alert'     => function ( $a, $c = '' ) { return '<div class="am-mfn-alert">' . do_shortcode( wpautop( (string) $c ) ) . '</div>'; },
		'icon'      => function () { return ''; },
		'icon_bar'  => function () { return ''; },
		'fancy_link' => function ( $a ) {
			$a = shortcode_atts( array( 'title' => '', 'link' => '' ), $a );
			return $a['link'] ? '<a href="' . esc_url( $a['link'] ) . '">' . esc_html( $a['title'] ) . '</a>' : esc_html( $a['title'] );
		},
	);
	foreach ( $simple as $tag => $cb ) {
		if ( ! shortcode_exists( $tag ) ) add_shortcode( $tag, $cb );
	}
}, 99 );
