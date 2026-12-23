<?php
/**
 * Campi in amministrazione: concerti, artisti, rassegne, luoghi.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* =========================================================
 * Concerto: sottotitolo sotto il titolo
 * ========================================================= */
add_action( 'edit_form_after_title', function ( $post ) {
	if ( AC_PT !== $post->post_type ) return;
	$v = get_post_meta( $post->ID, '_ac_subtitle', true );
	echo '<div class="ac-subtitle-wrap"><input type="text" name="ac_subtitle" value="' . esc_attr( $v ) . '" placeholder="Sottotitolo (es. Violoncello solo · Mozart, Brahms)" class="ac-subtitle" autocomplete="off"></div>';
} );

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'ac_when', 'Data e luogo', 'ac_box_when', AC_PT, 'normal', 'high' );
	add_meta_box( 'ac_artists', 'Interpreti', 'ac_box_artists', AC_PT, 'normal', 'default' );
	add_meta_box( 'ac_program', 'Programma musicale', 'ac_box_program', AC_PT, 'normal', 'default' );
	add_meta_box( 'ac_tickets', 'Biglietti', 'ac_box_tickets', AC_PT, 'side', 'high' );
	add_meta_box( 'ac_docs', 'Documenti (PDF)', 'ac_box_docs', AC_PT, 'side', 'default' );
	add_meta_box( 'ac_artist_info', 'Dettagli artista', 'ac_box_artist', AC_PT_ARTIST, 'side', 'default' );
	add_meta_box( 'ac_artist_concerts', 'Concerti di questo artista', 'ac_box_artist_concerts', AC_PT_ARTIST, 'normal', 'default' );
} );

function ac_box_when( $post ) {
	wp_nonce_field( 'ac_save_concert', 'ac_nonce' );
	$m = function ( $k ) use ( $post ) { return get_post_meta( $post->ID, $k, true ); };
	$luoghi = get_terms( array( 'taxonomy' => AC_TAX_LUOGO, 'hide_empty' => false, 'orderby' => 'name' ) );
	$cur    = wp_get_object_terms( $post->ID, AC_TAX_LUOGO, array( 'fields' => 'ids' ) );
	$cur    = $cur && ! is_wp_error( $cur ) ? (int) $cur[0] : 0;
	?>
	<div class="ac-grid">
		<p><label>Data *<br><input type="date" name="ac_date" value="<?php echo esc_attr( $m( '_ac_date' ) ); ?>" required></label></p>
		<p><label>Ora inizio<br><input type="time" name="ac_time" value="<?php echo esc_attr( $m( '_ac_time' ) ); ?>"></label></p>
		<p><label>Data fine <small>(se diversa)</small><br><input type="date" name="ac_end_date" value="<?php echo esc_attr( $m( '_ac_end_date' ) ); ?>"></label></p>
		<p><label>Ora fine<br><input type="time" name="ac_end_time" value="<?php echo esc_attr( $m( '_ac_end_time' ) ); ?>"></label></p>
	</div>
	<p><label><input type="checkbox" name="ac_allday" value="1" <?php checked( '1', (string) $m( '_ac_allday' ) ); ?>> Tutto il giorno (senza orario)</label></p>
	<hr>
	<div class="ac-grid">
		<p class="ac-span2"><label>Luogo<br>
			<select name="ac_luogo" class="ac-wide">
				<option value="0">— Nessuno —</option>
				<?php if ( ! is_wp_error( $luoghi ) ) foreach ( $luoghi as $t ) : ?>
					<option value="<?php echo (int) $t->term_id; ?>" <?php selected( $cur, $t->term_id ); ?>><?php echo esc_html( $t->name ); ?></option>
				<?php endforeach; ?>
			</select></label></p>
		<p class="ac-span2"><label>…oppure nuovo luogo<br><input type="text" name="ac_luogo_new" class="ac-wide" placeholder="Nome del nuovo luogo"></label></p>
	</div>
	<p class="description">Indirizzo, mappa e indicazioni dei luoghi si gestiscono in <a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . AC_TAX_LUOGO . '&post_type=' . AC_PT ) ); ?>" target="_blank">Concerti → Luoghi</a>.</p>
	<hr>
	<div class="ac-grid">
		<p><label><input type="checkbox" name="ac_featured" value="1" <?php checked( '1', (string) $m( '_ac_featured' ) ); ?>> In evidenza</label></p>
		<p class="ac-span3"><label>Colore personalizzato <small>(vuoto = colore della rassegna)</small><br><input type="text" name="ac_color" value="<?php echo esc_attr( ( in_array( $post->post_status, array( 'auto-draft', 'draft' ), true ) && ! $m( '_ac_color' ) ) ? AC_DEFAULT_COLOR : $m( '_ac_color' ) ); ?>" class="ac-color" data-default-color="<?php echo esc_attr( AC_DEFAULT_COLOR ); ?>"></label></p>
	</div>
	<?php
}

function ac_box_tickets( $post ) {
	$m     = function ( $k ) use ( $post ) { return get_post_meta( $post->ID, $k, true ); };
	$stato = (string) $m( '_ac_status' );
	$wl    = (string) $m( '_ac_waitlist' );
	$n     = ac_waitlist_count( $post->ID );
	?>
	<p><label><strong>Stato</strong><br><select name="ac_status" class="ac-wide">
		<option value="">— Predefinito (<?php echo esc_html( ac_statuses()[ ac_opt( 'default_status' ) ] ?? '' ); ?>) —</option>
		<?php foreach ( ac_statuses() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $stato, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
	</select></label></p>
	<p><label><strong>Link acquisto</strong><br><input type="url" name="ac_ticket_url" value="<?php echo esc_attr( $m( '_ac_ticket_url' ) ); ?>" class="ac-wide" placeholder="https://www.boxol.it/…"></label></p>
	<p><label><strong>Testo pulsante</strong><br><input type="text" name="ac_ticket_label" value="<?php echo esc_attr( $m( '_ac_ticket_label' ) ); ?>" class="ac-wide" placeholder="<?php echo esc_attr( ac_opt( 'btn_buy' ) ); ?>"></label></p>
	<p><label><strong>Prezzo</strong><br><input type="text" name="ac_price" value="<?php echo esc_attr( $m( '_ac_price' ) ); ?>" class="ac-wide" placeholder="es. € 20 / ridotto € 15"></label></p>
	<p><label><strong>Nota biglietti</strong><br><textarea name="ac_ticket_note" rows="2" class="ac-wide" placeholder="es. Prevendita da lunedì 10"><?php echo esc_textarea( $m( '_ac_ticket_note' ) ); ?></textarea></label></p>
	<p><label><strong>Lista d'attesa</strong><br><select name="ac_waitlist" class="ac-wide">
		<option value="" <?php selected( $wl, '' ); ?>>Automatica (quando è sold out)</option>
		<option value="on" <?php selected( $wl, 'on' ); ?>>Sempre aperta</option>
		<option value="off" <?php selected( $wl, 'off' ); ?>>Chiusa</option>
	</select></label></p>
	<?php if ( $n ) : ?>
		<p><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . AC_PT . '&page=ac-waitlist&concert=' . $post->ID ) ); ?>"><?php echo (int) $n; ?> richieste in lista d'attesa →</a></p>
	<?php endif; ?>
	<?php
}

function ac_box_docs( $post ) {
	foreach ( array( '_ac_poster_pdf' => array( 'ac_poster_pdf', 'Locandina' ), '_ac_program_pdf' => array( 'ac_program_pdf', 'Programma di sala' ) ) as $k => $f ) {
		$v = get_post_meta( $post->ID, $k, true );
		echo '<p class="ac-doc"><label><strong>' . esc_html( $f[1] ) . '</strong><br><input type="url" name="' . esc_attr( $f[0] ) . '" value="' . esc_attr( $v ) . '" class="ac-wide" placeholder="https://…pdf"></label>';
		echo '<button type="button" class="button button-small ac-doc-pick">Scegli dalla libreria</button>';
		if ( $v ) echo ' <a href="' . esc_url( $v ) . '" target="_blank" class="button button-small">Apri</a>';
		echo '</p>';
	}
	echo '<p class="description">Diventano i pulsanti "Scarica" in fondo alla pagina. La locandina mostrata a destra è l\'immagine in evidenza.</p>';
}

function ac_box_artists( $post ) {
	$rows    = get_post_meta( $post->ID, '_ac_artists', true );
	$rows    = is_array( $rows ) ? $rows : array();
	$artists = get_posts( array( 'post_type' => AC_PT_ARTIST, 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'post_status' => array( 'publish', 'draft' ) ) );
	$options = '<option value="0">— Scegli —</option>';
	foreach ( $artists as $a ) $options .= '<option value="' . (int) $a->ID . '">' . esc_html( $a->post_title ) . '</option>';
	?>
	<table class="widefat ac-rep" data-name="ac_artists">
		<thead><tr><th>Artista</th><th>Ruolo / strumento in questo concerto</th><th></th></tr></thead>
		<tbody>
		<?php foreach ( $rows as $i => $r ) : ?>
			<tr>
				<td><select name="ac_artists[<?php echo (int) $i; ?>][id]" class="ac-wide"><?php echo str_replace( 'value="' . (int) $r['id'] . '"', 'value="' . (int) $r['id'] . '" selected', $options ); // phpcs:ignore ?></select></td>
				<td><input type="text" name="ac_artists[<?php echo (int) $i; ?>][ruolo]" value="<?php echo esc_attr( $r['ruolo'] ?? '' ); ?>" class="ac-wide"></td>
				<td><button type="button" class="button-link ac-del" aria-label="Rimuovi">✕</button></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
		<template><tr>
			<td><select name="ac_artists[__i__][id]" class="ac-wide"><?php echo $options; // phpcs:ignore ?></select></td>
			<td><input type="text" name="ac_artists[__i__][ruolo]" class="ac-wide"></td>
			<td><button type="button" class="button-link ac-del" aria-label="Rimuovi">✕</button></td>
		</tr></template>
	</table>
	<p><button type="button" class="button ac-add">+ Aggiungi interprete</button></p>
	<p><label>Nuovi artisti <small>(uno per riga, formato "Nome | ruolo": vengono creati e collegati al salvataggio)</small><br>
		<textarea name="ac_artists_new" rows="2" class="ac-wide" placeholder="Mario Brunello | violoncello"></textarea></label></p>
	<?php
}

function ac_box_program( $post ) {
	$rows = get_post_meta( $post->ID, '_ac_program', true );
	$rows = is_array( $rows ) ? $rows : array();
	?>
	<p class="description">Una riga per brano. Una riga con solo il primo campo diventa un'intestazione (es. "Intervallo").</p>
	<table class="widefat ac-rep ac-sortable" data-name="ac_program">
		<thead><tr><th style="width:24px"></th><th>Compositore</th><th>Titolo</th><th>Note (interpreti, durata…)</th><th></th></tr></thead>
		<tbody>
		<?php foreach ( $rows as $i => $r ) : ?>
			<tr>
				<td class="ac-handle">⋮⋮</td>
				<td><input type="text" name="ac_program[<?php echo (int) $i; ?>][autore]" value="<?php echo esc_attr( $r['autore'] ?? '' ); ?>" class="ac-wide"></td>
				<td><input type="text" name="ac_program[<?php echo (int) $i; ?>][titolo]" value="<?php echo esc_attr( $r['titolo'] ?? '' ); ?>" class="ac-wide"></td>
				<td><input type="text" name="ac_program[<?php echo (int) $i; ?>][note]" value="<?php echo esc_attr( $r['note'] ?? '' ); ?>" class="ac-wide"></td>
				<td><button type="button" class="button-link ac-del" aria-label="Rimuovi">✕</button></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
		<template><tr>
			<td class="ac-handle">⋮⋮</td>
			<td><input type="text" name="ac_program[__i__][autore]" class="ac-wide"></td>
			<td><input type="text" name="ac_program[__i__][titolo]" class="ac-wide"></td>
			<td><input type="text" name="ac_program[__i__][note]" class="ac-wide"></td>
			<td><button type="button" class="button-link ac-del" aria-label="Rimuovi">✕</button></td>
		</tr></template>
	</table>
	<p><button type="button" class="button ac-add">+ Aggiungi brano</button></p>
	<?php
}

/*
 * Un concerto ancora senza titolo e senza testo (es. appena caricato il PDF del programma, da compilare dopo)
 * va salvato lo stesso: WordPress altrimenti scarta il salvataggio in silenzio e i campi si perdono.
 */
add_filter( 'wp_insert_post_empty_content', function ( $empty, $postarr ) {
	if ( $empty && isset( $postarr['post_type'] ) && AC_PT === $postarr['post_type'] && isset( $_POST['ac_nonce'] ) ) return false; // phpcs:ignore WordPress.Security.NonceVerification
	return $empty;
}, 10, 2 );

add_action( 'save_post_' . AC_PT, function ( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! isset( $_POST['ac_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ac_nonce'] ) ), 'ac_save_concert' ) ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;
	$p = wp_unslash( $_POST );

	$text = array( 'ac_subtitle' => '_ac_subtitle', 'ac_ticket_label' => '_ac_ticket_label', 'ac_price' => '_ac_price' );
	foreach ( $text as $f => $k ) update_post_meta( $post_id, $k, isset( $p[ $f ] ) ? sanitize_text_field( $p[ $f ] ) : '' );
	update_post_meta( $post_id, '_ac_ticket_note', isset( $p['ac_ticket_note'] ) ? sanitize_textarea_field( $p['ac_ticket_note'] ) : '' );
	update_post_meta( $post_id, '_ac_ticket_url', isset( $p['ac_ticket_url'] ) ? esc_url_raw( $p['ac_ticket_url'] ) : '' );
	update_post_meta( $post_id, '_ac_poster_pdf', isset( $p['ac_poster_pdf'] ) ? esc_url_raw( $p['ac_poster_pdf'] ) : '' );
	update_post_meta( $post_id, '_ac_program_pdf', isset( $p['ac_program_pdf'] ) ? esc_url_raw( $p['ac_program_pdf'] ) : '' );

	foreach ( array( 'ac_date' => '_ac_date', 'ac_end_date' => '_ac_end_date' ) as $f => $k ) {
		$v = isset( $p[ $f ] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $p[ $f ] ) ? $p[ $f ] : '';
		update_post_meta( $post_id, $k, $v );
	}
	foreach ( array( 'ac_time' => '_ac_time', 'ac_end_time' => '_ac_end_time' ) as $f => $k ) {
		$v = isset( $p[ $f ] ) && preg_match( '/^\d{2}:\d{2}$/', $p[ $f ] ) ? $p[ $f ] : '';
		update_post_meta( $post_id, $k, $v );
	}
	update_post_meta( $post_id, '_ac_allday', empty( $p['ac_allday'] ) ? '0' : '1' );
	update_post_meta( $post_id, '_ac_featured', empty( $p['ac_featured'] ) ? '0' : '1' );
	update_post_meta( $post_id, '_ac_color', isset( $p['ac_color'] ) ? (string) sanitize_hex_color( $p['ac_color'] ) : '' );

	$st = isset( $p['ac_status'] ) ? sanitize_key( $p['ac_status'] ) : '';
	update_post_meta( $post_id, '_ac_status', array_key_exists( $st, ac_statuses() ) ? $st : '' );
	$wl = isset( $p['ac_waitlist'] ) && in_array( $p['ac_waitlist'], array( 'on', 'off' ), true ) ? $p['ac_waitlist'] : '';
	update_post_meta( $post_id, '_ac_waitlist', $wl );

	// Luogo
	if ( ! empty( $p['ac_luogo_new'] ) ) {
		$name = sanitize_text_field( $p['ac_luogo_new'] );
		$ex   = term_exists( $name, AC_TAX_LUOGO );
		$t    = $ex ? $ex : wp_insert_term( $name, AC_TAX_LUOGO );
		if ( ! is_wp_error( $t ) ) wp_set_object_terms( $post_id, array( (int) $t['term_id'] ), AC_TAX_LUOGO );
	} else {
		$lid = isset( $p['ac_luogo'] ) ? absint( $p['ac_luogo'] ) : 0;
		wp_set_object_terms( $post_id, $lid ? array( $lid ) : array(), AC_TAX_LUOGO );
	}

	// Interpreti
	$arts = array();
	if ( ! empty( $p['ac_artists'] ) && is_array( $p['ac_artists'] ) ) {
		foreach ( $p['ac_artists'] as $r ) {
			$aid = isset( $r['id'] ) ? absint( $r['id'] ) : 0;
			if ( $aid ) $arts[] = array( 'id' => $aid, 'ruolo' => sanitize_text_field( $r['ruolo'] ?? '' ) );
		}
	}
	if ( ! empty( $p['ac_artists_new'] ) ) {
		foreach ( preg_split( '/\r?\n/', $p['ac_artists_new'] ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line ) );
			$name  = sanitize_text_field( $parts[0] ?? '' );
			if ( '' === $name ) continue;
			$found = get_posts( array( 'post_type' => AC_PT_ARTIST, 'title' => $name, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
			$aid   = $found ? (int) $found[0] : wp_insert_post( array( 'post_type' => AC_PT_ARTIST, 'post_title' => $name, 'post_status' => 'publish' ) );
			if ( $aid && ! is_wp_error( $aid ) ) {
				$role = sanitize_text_field( $parts[1] ?? '' );
				if ( $role && ! get_post_meta( $aid, '_ac_role', true ) ) update_post_meta( $aid, '_ac_role', $role );
				$arts[] = array( 'id' => (int) $aid, 'ruolo' => $role );
			}
		}
	}
	update_post_meta( $post_id, '_ac_artists', $arts );

	// Programma
	$prog = array();
	if ( ! empty( $p['ac_program'] ) && is_array( $p['ac_program'] ) ) {
		foreach ( $p['ac_program'] as $r ) {
			$row = array(
				'autore' => sanitize_text_field( $r['autore'] ?? '' ),
				'titolo' => sanitize_text_field( $r['titolo'] ?? '' ),
				'note'   => sanitize_text_field( $r['note'] ?? '' ),
			);
			if ( $row['autore'] || $row['titolo'] ) $prog[] = $row;
		}
	}
	update_post_meta( $post_id, '_ac_program', $prog );

	ac_refresh_derived( $post_id );
} );

/* =========================================================
 * Artista
 * ========================================================= */
function ac_box_artist( $post ) {
	wp_nonce_field( 'ac_save_artist', 'ac_nonce_a' );
	?>
	<p><label><strong>Strumento / ruolo</strong><br><input type="text" name="ac_role" value="<?php echo esc_attr( get_post_meta( $post->ID, '_ac_role', true ) ); ?>" class="ac-wide" placeholder="es. violoncello, soprano, quartetto"></label></p>
	<p><label><strong>Sito web</strong><br><input type="url" name="ac_website" value="<?php echo esc_attr( get_post_meta( $post->ID, '_ac_website', true ) ); ?>" class="ac-wide"></label></p>
	<p class="description">La foto è l'immagine in evidenza; il riassunto è la biografia breve.</p>
	<?php
	if ( function_exists( 'ac_artist_import_ui' ) ) ac_artist_import_ui( $post );
}

function ac_box_artist_concerts( $post ) {
	$list = ac_get_concerts( array( 'artista' => $post->ID, 'past' => 'si', 'order' => 'desc' ) );
	if ( ! $list ) { echo '<p>Nessun concerto collegato.</p>'; return; }
	echo '<ul>';
	foreach ( $list as $ev ) {
		echo '<li><a href="' . esc_url( get_edit_post_link( $ev['id'] ) ) . '">' . esc_html( ac_human_date( $ev['start'], false ) . ' — ' . $ev['titolo'] ) . '</a></li>';
	}
	echo '</ul>';
}

add_action( 'save_post_' . AC_PT_ARTIST, function ( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! isset( $_POST['ac_nonce_a'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ac_nonce_a'] ) ), 'ac_save_artist' ) ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;
	$p = wp_unslash( $_POST );
	update_post_meta( $post_id, '_ac_role', sanitize_text_field( $p['ac_role'] ?? '' ) );
	update_post_meta( $post_id, '_ac_website', esc_url_raw( $p['ac_website'] ?? '' ) );
} );

/* =========================================================
 * Rassegne e luoghi: campi aggiuntivi
 * ========================================================= */
function ac_term_fields() {
	return array(
		AC_TAX_RASSEGNA => array(
			'ac_colore' => array( 'color', 'Colore della rassegna', '' ),
			'ac_breve'  => array( 'text', 'Nome breve', 'Usato nei filtri del calendario (es. "Lo Squero").' ),
			'ac_meta'   => array( 'text', 'Riga informativa', 'Es. "XI Edizione · Venezia".' ),
			'ac_testo'  => array( 'textarea', 'Testo per la home', 'Vuoto = usa la descrizione.' ),
			'ac_img'    => array( 'image', 'Immagine', 'Senza immagine viene usato uno sfondo grafico con l\'iniziale.' ),
			'ac_home'   => array( 'checkbox', 'Mostra in home', 'Mostra questa rassegna nella sezione "Rassegne" della home.' ),
			'ac_order'  => array( 'number', 'Ordine', 'Numero più basso = più in alto.' ),
			'ac_url'    => array( 'url', 'Link della scheda', 'Vuoto = pagina della rassegna con i suoi concerti.' ),
		),
		AC_TAX_LUOGO => array(
			'ac_indirizzo' => array( 'text', 'Indirizzo', 'Es. Isola di San Giorgio Maggiore' ),
			'ac_citta'     => array( 'text', 'Città', 'Es. Venezia' ),
			'ac_arrivo'    => array( 'textarea', 'Come arrivare', 'Es. Vaporetto linea 2, fermata San Giorgio' ),
			'ac_maps'      => array( 'url', 'Link Google Maps', 'Vuoto = generato dall\'indirizzo.' ),
			'ac_lat'       => array( 'text', 'Latitudine', 'Per la mappa dei luoghi, es. 45.4315 (si trova con Concerti → Mappa luoghi).' ),
			'ac_lng'       => array( 'text', 'Longitudine', 'Es. 12.3436' ),
			'ac_img'       => array( 'image', 'Immagine', '' ),
		),
	);
}

function ac_term_field_html( $key, $f, $val ) {
	switch ( $f[0] ) {
		case 'color':
			return '<input type="text" name="' . $key . '" value="' . esc_attr( $val ) . '" class="ac-color" data-default-color="#7a1f2d">';
		case 'textarea':
			return '<textarea name="' . $key . '" rows="3" class="large-text">' . esc_textarea( $val ) . '</textarea>';
		case 'checkbox':
			return '<label><input type="checkbox" name="' . $key . '" value="1"' . checked( '1', (string) $val, false ) . '> ' . esc_html( $f[2] ) . '</label>';
		case 'number':
			return '<input type="number" name="' . $key . '" value="' . esc_attr( (string) $val ) . '" class="small-text">';
		case 'url':
			return '<input type="url" name="' . $key . '" value="' . esc_attr( $val ) . '" class="regular-text">';
		case 'image':
			$src = $val ? wp_get_attachment_image_url( (int) $val, 'medium' ) : '';
			return '<div class="ac-media"><input type="hidden" name="' . $key . '" value="' . esc_attr( $val ) . '"><div class="ac-media-preview">' . ( $src ? '<img src="' . esc_url( $src ) . '">' : '' ) . '</div><button type="button" class="button ac-media-pick">Scegli immagine</button> <button type="button" class="button-link ac-media-clear">Rimuovi</button></div>';
		default:
			return '<input type="text" name="' . $key . '" value="' . esc_attr( $val ) . '" class="regular-text">';
	}
}

add_action( 'init', function () {
	foreach ( ac_term_fields() as $tax => $fields ) {
		add_action( $tax . '_add_form_fields', function () use ( $fields, $tax ) {
			wp_nonce_field( 'ac_term', 'ac_term_nonce' );
			foreach ( $fields as $k => $f ) {
				echo '<div class="form-field"><label>' . esc_html( $f[1] ) . '</label>' . ac_term_field_html( $k, $f, '' ); // phpcs:ignore
				if ( $f[2] && 'checkbox' !== $f[0] ) echo '<p>' . esc_html( $f[2] ) . '</p>';
				echo '</div>';
			}
		} );
		add_action( $tax . '_edit_form_fields', function ( $term ) use ( $fields ) {
			wp_nonce_field( 'ac_term', 'ac_term_nonce' );
			foreach ( $fields as $k => $f ) {
				echo '<tr class="form-field"><th scope="row"><label>' . esc_html( $f[1] ) . '</label></th><td>' . ac_term_field_html( $k, $f, get_term_meta( $term->term_id, $k, true ) ); // phpcs:ignore
				if ( $f[2] && 'checkbox' !== $f[0] ) echo '<p class="description">' . esc_html( $f[2] ) . '</p>';
				echo '</td></tr>';
			}
		} );
		$save = function ( $term_id ) use ( $fields ) {
			if ( ! isset( $_POST['ac_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ac_term_nonce'] ) ), 'ac_term' ) ) return;
			$p = wp_unslash( $_POST );
			foreach ( $fields as $k => $f ) {
				$v = $p[ $k ] ?? '';
				switch ( $f[0] ) {
					case 'color':    $v = (string) sanitize_hex_color( $v ); break;
					case 'textarea': $v = sanitize_textarea_field( $v ); break;
					case 'checkbox': $v = empty( $v ) ? '0' : '1'; break;
					case 'number':   $v = (int) $v; break;
					case 'image':    $v = absint( $v ); break;
					case 'url':      $v = esc_url_raw( $v ); break;
					default:         $v = sanitize_text_field( $v );
				}
				update_term_meta( $term_id, $k, $v );
			}
		};
		add_action( 'created_' . $tax, $save );
		add_action( 'edited_' . $tax, $save );
	}

	// Colonne nell'elenco rassegne
	add_filter( 'manage_edit-' . AC_TAX_RASSEGNA . '_columns', function ( $c ) {
		$new = array();
		foreach ( $c as $k => $v ) {
			if ( 'name' === $k ) $new['ac_col'] = '';
			$new[ $k ] = $v;
		}
		$new['ac_home'] = 'Home';
		return $new;
	} );
	add_filter( 'manage_' . AC_TAX_RASSEGNA . '_custom_column', function ( $out, $col, $term_id ) {
		if ( 'ac_col' === $col ) {
			$c = get_term_meta( $term_id, 'ac_colore', true );
			return $c ? '<span class="ac-dot" style="background:' . esc_attr( $c ) . '"></span>' : '';
		}
		if ( 'ac_home' === $col ) return '1' === (string) get_term_meta( $term_id, 'ac_home', true ) ? '✓ (' . (int) get_term_meta( $term_id, 'ac_order', true ) . ')' : '—';
		return $out;
	}, 10, 3 );
}, 20 );
