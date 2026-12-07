<?php
/**
 * Elenco artisti (plugin Asolo Concerti)
 */
get_header();
am_page_hero( 'Artisti', am_mod( 'brand_name' ) );
$list = array_filter( array_map( 'ac_artist_data', get_posts( array( 'post_type' => AC_PT_ARTIST, 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) ) );
?>
<section class="listing">
	<div class="wrap"><?php ac_render_artists( $list, '' ); ?></div>
</section>
<?php
get_footer();
