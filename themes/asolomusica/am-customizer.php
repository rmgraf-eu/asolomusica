<?php
/**
 * Pannello Personalizza: generato da am_config()
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function am_sanitize_checkbox( $v ) { return ! empty( $v ) && 'false' !== $v ? true : false; }
function am_sanitize_number( $v ) { return is_numeric( $v ) ? $v + 0 : 0; }
function am_sanitize_richtext( $v ) { return am_kses( $v ); }
function am_sanitize_url_or_anchor( $v ) {
	$v = trim( (string) $v );
	if ( '' === $v ) return '';
	if ( 0 === strpos( $v, '#' ) ) return '#' . sanitize_title( substr( $v, 1 ) );
	if ( 0 === strpos( $v, 'mailto:' ) || 0 === strpos( $v, 'tel:' ) ) return esc_url_raw( $v, array( 'mailto', 'tel' ) );
	return esc_url_raw( $v );
}

add_action( 'customize_register', function ( WP_Customize_Manager $wp ) {

	$wp->add_panel( 'am_panel', array(
		'title'       => 'Tema Asolo Musica',
		'description' => 'Tutte le impostazioni del tema: colori, testi, immagini e sezioni della home.',
		'priority'    => 1,
	) );

	$cats = array( '0' => 'Tutte le categorie' );
	foreach ( get_categories( array( 'hide_empty' => false ) ) as $c ) $cats[ (string) $c->term_id ] = $c->name;

	$defaults = am_defaults();
	$prio     = 10;

	foreach ( am_config() as $sid => $section ) {
		$wp->add_section( $sid, array(
			'title'       => $section['title'],
			'description' => isset( $section['desc'] ) ? $section['desc'] : '',
			'panel'       => 'am_panel',
			'priority'    => $prio += 10,
		) );

		$fp = 0;
		foreach ( $section['fields'] as $key => $f ) {
			// Con il plugin Asolo Concerti etichette e pulsanti si gestiscono in Concerti → Impostazioni
			if ( 'am_events' === $sid && am_ac() && preg_match( '/^(lbl_|btn_|ev_)/', $key ) ) continue;
			$id   = 'am_' . $key;
			$type = $f['type'];
			$def  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';

			switch ( $type ) {
				case 'checkbox': $san = 'am_sanitize_checkbox'; break;
				case 'number':   $san = 'am_sanitize_number'; break;
				case 'color':    $san = 'sanitize_hex_color'; break;
				case 'url':      $san = 'am_sanitize_url_or_anchor'; break;
				case 'image':    $san = 'esc_url_raw'; break;
				case 'richtext': $san = 'am_sanitize_richtext'; break;
				case 'textarea': $san = 'sanitize_textarea_field'; break;
				default:         $san = 'sanitize_text_field';
			}

			$wp->add_setting( $id, array(
				'default'           => $def,
				'sanitize_callback' => $san,
				'transport'         => 'refresh',
			) );

			$args = array(
				'label'       => $f['label'],
				'description' => isset( $f['desc'] ) ? $f['desc'] : '',
				'section'     => $sid,
				'priority'    => $fp += 5,
			);

			if ( 'color' === $type ) {
				$wp->add_control( new WP_Customize_Color_Control( $wp, $id, $args ) );
			} elseif ( 'image' === $type ) {
				$wp->add_control( new WP_Customize_Image_Control( $wp, $id, $args ) );
			} else {
				if ( 'richtext' === $type ) {
					$args['type'] = 'textarea';
				} elseif ( 'url' === $type ) {
					$args['type'] = 'text';
					$args['input_attrs'] = array( 'placeholder' => 'https://… oppure #ancora' );
				} else {
					$args['type'] = $type;
				}
				if ( 'number' === $type ) {
					$args['input_attrs'] = array(
						'min'  => isset( $f['min'] ) ? $f['min'] : 0,
						'max'  => isset( $f['max'] ) ? $f['max'] : 9999,
						'step' => 1,
					);
				}
				if ( 'select' === $type ) {
					$args['choices'] = ( 'categories' === $f['choices'] ) ? $cats : $f['choices'];
				}
				$wp->add_control( $id, $args );
			}
		}
	}

	if ( am_ac() ) {
		$wp->get_section( 'am_events' )->description = 'I concerti arrivano dal plugin Asolo Concerti. Stati, etichette dei pulsanti e lista d\'attesa si impostano in <a href="' . esc_url( admin_url( 'edit.php?post_type=' . AC_PT . '&page=ac-settings' ) ) . '" target="_blank">Concerti → Impostazioni</a>.';
		$wp->get_section( 'am_festivals' )->description = 'Le rassegne si gestiscono in Concerti → Rassegne: lì imposti colore, immagine, testo, ordine e se mostrarle in home.<br><br><a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=' . AC_TAX_RASSEGNA . '&post_type=' . AC_PT ) ) . '" target="_blank">Gestisci le rassegne →</a>';
	} else {
		$wp->get_section( 'am_festivals' )->description .= '<br><br><a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=' . AM_EV_TAX . '&post_type=' . AM_EV_PT ) ) . '" target="_blank">Gestisci le rassegne →</a>';
	}
	// Collegamenti rapidi dentro il pannello
	$wp->get_section( 'am_header' )->description .= '<br><br><a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '" target="_blank">Gestisci i menu →</a>';
} );

/* Voce di menu Aspetto → Tema Asolo Musica */
add_action( 'admin_menu', function () {
	add_theme_page( 'Tema Asolo Musica', 'Tema Asolo Musica', 'edit_theme_options', 'customize.php?autofocus[panel]=am_panel' );
} );

/* Stile del pannello: textarea più comode */
add_action( 'customize_controls_print_styles', function () {
	echo '<style>#customize-theme-controls [id^="customize-control-am_"] textarea{min-height:80px}#accordion-panel-am_panel>h3{border-left:4px solid #b48f55}</style>';
} );
