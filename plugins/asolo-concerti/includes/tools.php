<?php
/**
 * Concerti → Strumenti: lavori di massa su tutti i concerti.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function ac_all_concert_ids() {
	global $wpdb;
	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ('publish','draft','future','pending','private') ORDER BY ID", AC_PT ) ) );
}

/** Nome normalizzato per trovare i doppioni dei luoghi. */
function ac_norm_name( $s ) {
	$s = strtolower( remove_accents( ac_clean_text( $s ) ) );
	$s = preg_replace( '/\b(chiesa|auditorium|teatro|di|del|della|dei|de|san|santa|s|ss)\b/', ' ', $s );
	$s = preg_replace( '/[^a-z0-9]+/', ' ', $s );
	return trim( preg_replace( '/\s+/', ' ', $s ) );
}

/* =========================================================
 * Regole rassegne
 * ========================================================= */
function ac_rules() {
	$r = get_option( 'ac_rules', array() );
	return is_array( $r ) ? $r : array();
}

function ac_rule_fields() {
	return array( 'luogo' => 'Luogo', 'titolo' => 'Titolo', 'sottotitolo' => 'Sottotitolo', 'testo' => 'Testo', 'mese' => 'Mese (numero 1-12)' );
}

/** Rassegna suggerita dalle regole per un concerto (term_id o 0). */
function ac_rules_match( $post_id, $rules ) {
	$p   = get_post( $post_id );
	$lt  = get_the_terms( $post_id, AC_TAX_LUOGO );
	$val = array(
		'luogo'       => $lt && ! is_wp_error( $lt ) ? ac_clean_text( $lt[0]->name ) : '',
		'titolo'      => ac_clean_text( $p->post_title ),
		'sottotitolo' => ac_clean_text( get_post_meta( $post_id, '_ac_subtitle', true ) ),
		'testo'       => ac_clean_text( wp_strip_all_tags( $p->post_content ) ),
		'mese'        => gmdate( 'n', (int) get_post_meta( $post_id, '_ac_start_ts', true ) ),
	);
	foreach ( $rules as $r ) {
		if ( empty( $r['rassegna'] ) || '' === trim( (string) $r['testo'] ) || ! isset( $val[ $r['campo'] ] ) ) continue;
		if ( 'mese' === $r['campo'] ) {
			$mesi = array_map( 'intval', explode( ',', $r['testo'] ) );
			if ( in_array( (int) $val['mese'], $mesi, true ) ) return (int) $r['rassegna'];
			continue;
		}
		foreach ( array_map( 'trim', explode( '|', $r['testo'] ) ) as $needle ) {
			if ( '' !== $needle && false !== mb_stripos( $val[ $r['campo'] ], $needle ) ) return (int) $r['rassegna'];
		}
	}
	return 0;
}

add_action( 'admin_post_ac_save_rules', function () {
	check_admin_referer( 'ac_rules' );
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Permesso negato' );
	$rows  = isset( $_POST['rules'] ) && is_array( $_POST['rules'] ) ? wp_unslash( $_POST['rules'] ) : array(); // phpcs:ignore
	$clean = array();
	foreach ( $rows as $r ) {
		$c = array(
			'campo'    => isset( $r['campo'] ) && array_key_exists( $r['campo'], ac_rule_fields() ) ? $r['campo'] : 'luogo',
			'testo'    => sanitize_text_field( $r['testo'] ?? '' ),
			'rassegna' => absint( $r['rassegna'] ?? 0 ),
		);
		if ( $c['testo'] && $c['rassegna'] ) $clean[] = $c;
	}
	update_option( 'ac_rules', $clean, false );
	wp_safe_redirect( admin_url( AC_MENU . '&page=ac-tools&saved=1#regole' ) );
	exit;
} );

/* =========================================================
 * Unisci luoghi
 * ========================================================= */
add_action( 'admin_post_ac_merge_venues', function () {
	check_admin_referer( 'ac_merge' );
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Permesso negato' );
	$target = isset( $_POST['target'] ) ? absint( $_POST['target'] ) : 0;
	$from   = isset( $_POST['from'] ) ? array_map( 'absint', (array) $_POST['from'] ) : array();
	$from   = array_diff( $from, array( $target ) );
	$moved  = 0;
	if ( $target && $from && get_term( $target, AC_TAX_LUOGO ) ) {
		foreach ( $from as $tid ) {
			$objs = get_objects_in_term( $tid, AC_TAX_LUOGO );
			if ( is_wp_error( $objs ) ) continue;
			foreach ( $objs as $oid ) {
				wp_set_object_terms( (int) $oid, array( $target ), AC_TAX_LUOGO );
				$moved++;
			}
			// completa i dati mancanti del luogo di destinazione
			foreach ( array( 'ac_indirizzo', 'ac_citta', 'ac_arrivo', 'ac_maps', 'ac_img' ) as $k ) {
				if ( ! get_term_meta( $target, $k, true ) && get_term_meta( $tid, $k, true ) ) update_term_meta( $target, $k, get_term_meta( $tid, $k, true ) );
			}
			wp_delete_term( $tid, AC_TAX_LUOGO );
		}
	}
	wp_safe_redirect( admin_url( AC_MENU . '&page=ac-tools&merged=' . $moved . '#luoghi' ) );
	exit;
} );

/* =========================================================
 * Lavori a lotti (AJAX)
 * ========================================================= */
add_action( 'wp_ajax_ac_tool', function () {
	check_ajax_referer( 'ac_admin', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permesso negato.' );
	@set_time_limit( 120 ); // phpcs:ignore
	$job    = isset( $_POST['job'] ) ? sanitize_key( $_POST['job'] ) : '';
	$offset = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
	$ids    = ac_all_concert_ids();
	$batch  = array_slice( $ids, $offset, 40 );
	$n      = 0;
	$log    = '';

	if ( 'entities' === $job && 0 === $offset ) {
		foreach ( array( AC_TAX_LUOGO, AC_TAX_RASSEGNA, AC_TAX_STAGIONE ) as $tax ) {
			foreach ( get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) ) as $t ) {
				$clean = ac_clean_text( $t->name );
				if ( $clean !== $t->name ) { wp_update_term( $t->term_id, $tax, array( 'name' => $clean ) ); $log .= "• {$clean}\n"; }
				foreach ( array( 'ac_indirizzo', 'ac_citta' ) as $k ) {
					$v = get_term_meta( $t->term_id, $k, true );
					if ( $v && ac_clean_text( $v ) !== $v ) update_term_meta( $t->term_id, $k, ac_clean_text( $v ) );
				}
			}
		}
		foreach ( get_posts( array( 'post_type' => AC_PT_ARTIST, 'numberposts' => -1, 'post_status' => 'any' ) ) as $a ) {
			if ( ac_clean_text( $a->post_title ) !== $a->post_title ) wp_update_post( array( 'ID' => $a->ID, 'post_title' => ac_clean_text( $a->post_title ) ) );
		}
	}

	$rules = 'rules' === $job ? ac_rules() : array();
	$all   = ! empty( $_POST['all'] );

	foreach ( $batch as $id ) {
		switch ( $job ) {
			case 'pdf':
				if ( ac_apply_pdf_extraction( $id ) ) $n++;
				break;
			case 'entities':
				$p   = get_post( $id );
				$t   = ac_clean_text( $p->post_title );
				$sub = get_post_meta( $id, '_ac_subtitle', true );
				if ( $t !== $p->post_title ) { wp_update_post( array( 'ID' => $id, 'post_title' => $t ) ); $n++; }
				if ( $sub && ac_clean_text( $sub ) !== $sub ) update_post_meta( $id, '_ac_subtitle', ac_clean_text( $sub ) );
				break;
			case 'rules':
				$has = wp_get_object_terms( $id, AC_TAX_RASSEGNA, array( 'fields' => 'ids' ) );
				if ( ! $all && $has && ! is_wp_error( $has ) ) break;
				$rid = ac_rules_match( $id, $rules );
				if ( $rid ) {
					wp_set_object_terms( $id, array( $rid ), AC_TAX_RASSEGNA );
					$n++;
				}
				break;
		}
	}
	wp_send_json_success( array( 'done' => min( count( $ids ), $offset + count( $batch ) ), 'total' => count( $ids ), 'n' => $n, 'log' => $log ) );
} );

/* =========================================================
 * Pagina
 * ========================================================= */
function ac_page_tools() {
	$rules    = ac_rules();
	$rassegne = get_terms( array( 'taxonomy' => AC_TAX_RASSEGNA, 'hide_empty' => false, 'orderby' => 'name' ) );
	$luoghi   = get_terms( array( 'taxonomy' => AC_TAX_LUOGO, 'hide_empty' => false, 'orderby' => 'name' ) );
	$groups   = array();
	foreach ( $luoghi as $l ) $groups[ ac_norm_name( $l->name ) ][] = $l;
	$dups     = array_filter( $groups, function ( $g ) { return count( $g ) > 1; } );
	$rsel     = function ( $name, $cur ) use ( $rassegne ) {
		$o = '<select name="' . esc_attr( $name ) . '"><option value="0">— rassegna —</option>';
		foreach ( $rassegne as $r ) $o .= '<option value="' . (int) $r->term_id . '"' . selected( (int) $cur, $r->term_id, false ) . '>' . esc_html( $r->name ) . '</option>';
		return $o . '</select>';
	};
	$fsel = function ( $name, $cur ) {
		$o = '<select name="' . esc_attr( $name ) . '">';
		foreach ( ac_rule_fields() as $k => $l ) $o .= '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $l ) . '</option>';
		return $o . '</select>';
	};
	?>
	<div class="wrap ac-dash ac-tools">
		<h1>Strumenti</h1>
		<?php if ( isset( $_GET['saved'] ) ) : ?><div class="notice notice-success is-dismissible"><p>Regole salvate.</p></div><?php endif; // phpcs:ignore ?>
		<?php if ( isset( $_GET['merged'] ) ) : ?><div class="notice notice-success is-dismissible"><p>Luoghi uniti: <?php echo (int) $_GET['merged']; ?> concerti spostati.</p></div><?php endif; // phpcs:ignore ?>

		<!-- 1. PDF -->
		<div class="ac-panel ac-tool" data-job="pdf">
			<h2>1. Locandina e programma dai testi</h2>
			<p>Cerca nei testi dei concerti i link "Scarica la locandina" e "Scarica il programma", li sposta nei campi <em>Documenti</em> (diventano i pulsanti in fondo alla pagina) e li toglie dal testo.</p>
			<p><button class="button button-primary ac-tool-run">Esegui su tutti i concerti</button></p>
			<div class="ac-bar" hidden><span></span></div><p class="ac-tool-status"></p>
		</div>

		<!-- 2. Caratteri -->
		<div class="ac-panel ac-tool" data-job="entities">
			<h2>2. Correggi apostrofi e virgolette</h2>
			<p>Trasforma <code>&amp;#039;</code> e <code>&amp;quot;</code> nei caratteri veri in luoghi, rassegne, stagioni, artisti, titoli e sottotitoli.</p>
			<p><button class="button button-primary ac-tool-run">Correggi</button></p>
			<div class="ac-bar" hidden><span></span></div><p class="ac-tool-status"></p><pre class="ac-log" hidden></pre>
		</div>

		<!-- 3. Regole rassegne -->
		<div class="ac-panel" id="regole">
			<h2>3. Regole per assegnare le rassegne</h2>
			<?php if ( ! $rassegne ) : ?>
				<p><strong>Prima crea le rassegne</strong> in <a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . AC_TAX_RASSEGNA . '&post_type=' . AC_PT ) ); ?>">Concerti → Rassegne</a>.</p>
			<?php else : ?>
			<p>Ogni regola dice: "se il <em>campo</em> contiene questo testo, il concerto appartiene a questa rassegna". Più testi alternativi si separano con <code>|</code> (es. <code>Squero|San Giorgio</code>). Per il mese scrivi i numeri separati da virgola (es. <code>11,12</code>). Vale la prima regola che corrisponde.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ac_save_rules"><?php wp_nonce_field( 'ac_rules' ); ?>
				<table class="widefat ac-rep ac-sortable" data-name="rules">
					<thead><tr><th style="width:24px"></th><th>Se il campo</th><th>contiene</th><th>allora la rassegna è</th><th></th></tr></thead>
					<tbody>
					<?php foreach ( $rules as $i => $r ) : ?>
						<tr><td class="ac-handle">⋮⋮</td><td><?php echo $fsel( "rules[$i][campo]", $r['campo'] ); // phpcs:ignore ?></td><td><input type="text" name="rules[<?php echo (int) $i; ?>][testo]" value="<?php echo esc_attr( $r['testo'] ); ?>" class="ac-wide"></td><td><?php echo $rsel( "rules[$i][rassegna]", $r['rassegna'] ); // phpcs:ignore ?></td><td><button type="button" class="button-link ac-del">✕</button></td></tr>
					<?php endforeach; ?>
					</tbody>
					<template><tr><td class="ac-handle">⋮⋮</td><td><?php echo $fsel( 'rules[__i__][campo]', 'luogo' ); // phpcs:ignore ?></td><td><input type="text" name="rules[__i__][testo]" class="ac-wide"></td><td><?php echo $rsel( 'rules[__i__][rassegna]', 0 ); // phpcs:ignore ?></td><td><button type="button" class="button-link ac-del">✕</button></td></tr></template>
				</table>
				<p><button type="button" class="button ac-add">+ Aggiungi regola</button> <button class="button button-primary">Salva regole</button></p>
			</form>
			<?php if ( $rules ) : ?>
			<div class="ac-tool" data-job="rules">
				<p><label><input type="checkbox" class="ac-tool-all"> Applica anche ai concerti che hanno già una rassegna (la sostituisce)</label></p>
				<p><button class="button button-primary ac-tool-run">Applica le regole a tutti i concerti</button></p>
				<div class="ac-bar" hidden><span></span></div><p class="ac-tool-status"></p>
			</div>
			<?php endif; ?>
			<?php endif; ?>
		</div>

		<!-- 4. Unisci luoghi -->
		<div class="ac-panel" id="luoghi">
			<h2>4. Unisci luoghi doppi</h2>
			<p>Spunta i luoghi da unire e scegli (pallino) quello da tenere: i concerti passano tutti a quello, gli altri vengono eliminati. Per correggere un nome o un indirizzo clicca sul luogo.</p>
			<?php if ( $dups ) : ?><p><strong>Possibili doppioni trovati: <?php echo count( $dups ); ?></strong> (evidenziati in giallo).</p><?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ac-merge">
				<input type="hidden" name="action" value="ac_merge_venues"><?php wp_nonce_field( 'ac_merge' ); ?>
				<p><input type="search" class="ac-merge-filter regular-text" placeholder="Filtra i luoghi…"></p>
				<table class="widefat striped ac-table">
					<thead><tr><th>Unisci</th><th>Tieni</th><th>Luogo</th><th>Indirizzo</th><th>Concerti</th></tr></thead>
					<tbody>
					<?php foreach ( $luoghi as $l ) : $dup = isset( $dups[ ac_norm_name( $l->name ) ] ); ?>
						<tr class="<?php echo $dup ? 'ac-dup' : ''; ?>" data-name="<?php echo esc_attr( strtolower( ac_clean_text( $l->name ) ) ); ?>">
							<td><input type="checkbox" name="from[]" value="<?php echo (int) $l->term_id; ?>"></td>
							<td><input type="radio" name="target" value="<?php echo (int) $l->term_id; ?>"></td>
							<td><a href="<?php echo esc_url( get_edit_term_link( $l->term_id, AC_TAX_LUOGO, AC_PT ) ); ?>" target="_blank"><?php echo esc_html( ac_clean_text( $l->name ) ); ?></a></td>
							<td><small><?php echo esc_html( ac_clean_text( trim( get_term_meta( $l->term_id, 'ac_indirizzo', true ) . ' ' . get_term_meta( $l->term_id, 'ac_citta', true ) ) ) ); ?></small></td>
							<td><?php echo (int) $l->count; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p><button class="button button-primary" onclick="return confirm('Unire i luoghi selezionati? I luoghi uniti verranno eliminati.');">Unisci i selezionati nel luogo scelto</button></p>
			</form>
		</div>

		<!-- 5. AI -->
		<div class="ac-panel ac-ai-bulk" id="ai" data-delay="<?php echo (int) ac_opt( 'ai_delay' ); ?>">
			<h2>5. Testi dai programmi con Gemini</h2>
			<?php if ( ! ac_ai_enabled() ) : ?>
				<p>Inserisci prima la chiave API in <a href="<?php echo esc_url( admin_url( AC_MENU . '&page=ac-settings#ai' ) ); ?>">Impostazioni</a>.</p>
			<?php else : ?>
				<p>Legge il PDF del programma di ogni concerto e prepara testo, sottotitolo, riassunto, brani e interpreti. Si lavora un concerto alla volta, con una pausa di <?php echo (int) ac_opt( 'ai_delay' ); ?> secondi tra l'uno e l'altro: tieni la pagina aperta.</p>
				<p>
					<label><select class="ac-ai-scope"><option value="prossimi">Solo i concerti in programma</option><option value="tutti">Tutti i concerti (anche passati)</option></select></label>
					<label><input type="checkbox" class="ac-ai-apply" checked> Inserisci subito nei campi vuoti</label>
					<label><input type="checkbox" class="ac-ai-redo"> Rielabora anche quelli già fatti</label>
				</p>
				<p class="description">Senza "inserisci subito", le proposte restano salvate e le applichi tu da ogni concerto (riquadro "Assistente AI"). Con l'opzione attiva vengono riempiti solo i campi vuoti: niente viene sovrascritto.</p>
				<p><button class="button button-primary ac-ai-bulk-run">Avvia</button> <button class="button ac-ai-bulk-stop" hidden>Ferma</button></p>
				<div class="ac-bar" hidden><span></span></div><p class="ac-tool-status"></p><pre class="ac-log" hidden></pre>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
