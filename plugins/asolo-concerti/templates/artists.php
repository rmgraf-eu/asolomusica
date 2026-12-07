<?php
/**
 * Template di riserva: elenco artisti
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
$list = array_filter( array_map( 'ac_artist_data', get_posts( array( 'post_type' => AC_PT_ARTIST, 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) ) );
?>
<div class="ac-page"><div class="ac-wrap">
	<h1 class="ac-title">Artisti</h1>
	<?php ac_render_artists( $list, '' ); ?>
</div></div>
<?php
get_footer();
