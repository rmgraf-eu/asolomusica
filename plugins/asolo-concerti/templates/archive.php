<?php
/**
 * Template di riserva: archivio concerti, rassegna, luogo, stagione
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
$obj  = get_queried_object();
$args = array();
$title = 'Concerti';
$intro = '';
if ( $obj instanceof WP_Term ) {
	$title = $obj->name;
	$intro = $obj->description;
	if ( AC_TAX_RASSEGNA === $obj->taxonomy ) $args['rassegna'] = $obj->slug;
	if ( AC_TAX_LUOGO === $obj->taxonomy ) $args['luogo'] = $obj->slug;
	if ( AC_TAX_STAGIONE === $obj->taxonomy ) { $args['stagione'] = $obj->slug; $args['past'] = 'si'; }
}
?>
<div class="ac-page">
	<div class="ac-wrap">
		<h1 class="ac-title"><?php echo esc_html( $title ); ?></h1>
		<?php if ( $intro ) : ?><div class="entry-content"><?php echo wp_kses_post( wpautop( $intro ) ); ?></div><?php endif; ?>
		<?php if ( $obj instanceof WP_Term && AC_TAX_LUOGO === $obj->taxonomy ) ac_render_venue( ac_luogo_data( $obj ) ); ?>
		<?php ac_render_browser( ac_get_concerts( $args ), array( 'chips' => ! isset( $args['rassegna'] ) ) ); ?>
	</div>
</div>
<?php
get_footer();
