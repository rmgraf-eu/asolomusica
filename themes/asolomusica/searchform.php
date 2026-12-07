<?php $am_sid = 's-' . wp_unique_id(); ?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="sr-only" for="<?php echo esc_attr( $am_sid ); ?>">Cerca</label>
	<input type="search" id="<?php echo esc_attr( $am_sid ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Cerca nel sito…">
	<button type="submit" class="btn btn-dark btn-sm"><?php echo am_icon( 'search' ); ?> Cerca</button>
</form>
