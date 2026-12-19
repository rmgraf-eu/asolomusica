<?php
/**
 * Limitazioni applicate agli utenti del ruolo scelto (mai agli amministratori).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* =========================================================
 * Permessi: pagine e commenti solo se concessi dal menu
 * (vale anche per la barra in alto e per l'API REST).
 * ========================================================= */
add_filter( 'user_has_cap', function ( $allcaps, $caps, $args, $user ) {
	if ( ! ae_is_restricted( $user ) ) return $allcaps;
	if ( ! ae_menu_allowed( 'edit.php?post_type=page' ) ) {
		foreach ( array( 'edit_pages', 'edit_others_pages', 'edit_published_pages', 'edit_private_pages', 'publish_pages', 'delete_pages', 'delete_others_pages', 'delete_published_pages', 'delete_private_pages', 'read_private_pages' ) as $c ) {
			$allcaps[ $c ] = false;
		}
	}
	if ( ! ae_menu_allowed( 'edit-comments.php' ) ) $allcaps['moderate_comments'] = false;
	return $allcaps;
}, 10, 4 );

/* =========================================================
 * Menu della bacheca
 * ========================================================= */
add_action( 'admin_menu', 'ae_prune_menu', PHP_INT_MAX );

function ae_prune_menu() {
	if ( ! ae_is_restricted() ) return;
	global $menu, $submenu;
	$removed = array();
	foreach ( (array) $menu as $i => $item ) {
		$slug = isset( $item[2] ) ? $item[2] : '';
		if ( isset( $item[4] ) && false !== strpos( $item[4], 'wp-menu-separator' ) ) { unset( $menu[ $i ] ); continue; }
		if ( '' === $slug || ae_menu_allowed( $slug ) ) continue;
		$removed[] = $slug;
		if ( ! empty( $submenu[ $slug ] ) ) {
			foreach ( $submenu[ $slug ] as $sub ) $removed[] = $sub[2];
			unset( $submenu[ $slug ] );
		}
		unset( $menu[ $i ] );
	}
	foreach ( (array) $submenu as $parent => $items ) {
		if ( '' === $parent ) continue; // pagine nascoste registrate senza menu
		foreach ( (array) $items as $k => $sub ) {
			if ( ! ae_menu_allowed( $parent, $sub[2] ) ) {
				$removed[] = $sub[2];
				unset( $submenu[ $parent ][ $k ] );
			}
		}
	}
	$GLOBALS['ae_removed'] = array_values( array_unique( $removed ) );
}

/** Prima pagina utile per l'editore (Concerti → Panoramica, se c'è). */
function ae_landing_url() {
	if ( function_exists( 'ac_page_dashboard' ) && ae_menu_allowed( AE_CONCERTI_MENU, 'ac-dashboard' ) ) {
		return admin_url( AE_CONCERTI_MENU . '&page=ac-dashboard' );
	}
	global $menu, $submenu;
	foreach ( (array) $menu as $item ) {
		$top = isset( $item[2] ) ? $item[2] : '';
		if ( '' === $top || 'index.php' === $top ) continue;
		$sub = ! empty( $submenu[ $top ] ) ? reset( $submenu[ $top ] )[2] : $top;
		if ( false !== strpos( $sub, '.php' ) ) return admin_url( $sub );
		if ( false !== strpos( $top, '.php' ) ) return admin_url( add_query_arg( 'page', $sub, $top ) );
		return admin_url( 'admin.php?page=' . $sub );
	}
	return admin_url( 'profile.php' );
}

/* =========================================================
 * Accesso diretto con l'indirizzo: le pagine nascoste restano chiuse
 * ========================================================= */
add_action( 'current_screen', function ( $screen ) {
	if ( ! ae_is_restricted() || wp_doing_ajax() ) return;
	global $pagenow, $plugin_page;
	$removed = isset( $GLOBALS['ae_removed'] ) ? (array) $GLOBALS['ae_removed'] : array();

	// Revisioni
	if ( 'revision' === $screen->base && ! ae_feature_on( 'revisions' ) ) {
		$back = ! empty( $_GET['revision'] ) ? wp_get_post_parent_id( absint( $_GET['revision'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( $back ? get_edit_post_link( $back, 'url' ) : ae_landing_url() );
		exit;
	}

	$cand = array();
	if ( $plugin_page ) {
		$cand[] = $plugin_page;
	} else {
		$pt   = $screen->post_type;
		$list = 'post' === $pt ? 'edit.php' : 'edit.php?post_type=' . $pt;
		$new  = 'post' === $pt ? 'post-new.php' : 'post-new.php?post_type=' . $pt;
		if ( 'edit' === $screen->base && $pt ) {
			$cand[] = $list;
		} elseif ( 'post' === $screen->base && $pt ) {
			$cand[] = 'post-new.php' === $pagenow ? $new : $list;
		} elseif ( in_array( $screen->base, array( 'edit-tags', 'term' ), true ) && $screen->taxonomy ) {
			$cand[] = 'edit-tags.php?taxonomy=' . $screen->taxonomy;
			if ( $pt ) $cand[] = 'edit-tags.php?taxonomy=' . $screen->taxonomy . '&post_type=' . $pt;
		} elseif ( in_array( $screen->base, array( 'upload', 'media' ), true ) ) {
			$cand[] = 'upload.php';
			if ( 'media-new.php' === $pagenow ) $cand[] = 'media-new.php';
		} else {
			$cand[] = $pagenow;
		}
	}
	// Il tipo di contenuto deve essere permesso (anche per post.php?post=ID).
	$type_ok = ! ( in_array( $screen->base, array( 'edit', 'post' ), true ) && $screen->post_type && ! $plugin_page && ! ae_type_allowed( $screen->post_type ) );

	if ( $type_ok && ! array_intersect( $cand, $removed ) ) return;
	if ( 'index.php' === $pagenow && ! $plugin_page ) {
		wp_safe_redirect( ae_landing_url() );
		exit;
	}
	wp_die(
		esc_html__( 'Questa sezione non è disponibile per il tuo account.', 'asolo-editori' ),
		esc_html__( 'Sezione non disponibile', 'asolo-editori' ),
		array( 'response' => 403, 'link_url' => esc_url( ae_landing_url() ), 'link_text' => esc_html__( 'Torna ai concerti', 'asolo-editori' ) )
	);
} );

/* =========================================================
 * Barra in alto (bacheca e sito): solo le voci utili
 * ========================================================= */
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! ae_is_restricted() ) return;
	$keep = array( 'top-secondary', 'my-account', 'user-actions', 'user-info', 'edit-profile', 'logout', 'menu-toggle', 'site-name', 'view-site', 'edit', 'view', 'preview', 'search', 'new-content' );
	if ( ae_menu_allowed( 'index.php' ) ) $keep[] = 'dashboard';
	foreach ( (array) $bar->get_nodes() as $id => $node ) {
		if ( in_array( $id, $keep, true ) ) continue;
		if ( 0 === strpos( $id, 'new-' ) ) {
			$pt = substr( $id, 4 );
			if ( 'media' === $pt ) $pt = 'attachment';
			if ( post_type_exists( $pt ) && ae_type_allowed( $pt ) ) continue;
		}
		$bar->remove_node( $id );
	}
}, PHP_INT_MAX );

/* =========================================================
 * Riquadri nella modifica dei contenuti e nella bacheca
 * ========================================================= */
add_action( 'do_meta_boxes', function ( $screen_id, $context ) {
	global $wp_meta_boxes;
	if ( empty( $wp_meta_boxes[ $screen_id ][ $context ] ) ) return;

	// L'amministratore che apre una schermata la "registra", per poterla gestire nelle impostazioni.
	if ( current_user_can( 'manage_options' ) ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'post' === $screen->base ) {
			foreach ( $wp_meta_boxes[ $screen_id ][ $context ] as $boxes ) {
				foreach ( (array) $boxes as $id => $box ) {
					if ( $box && ! empty( $box['title'] ) ) $GLOBALS['ae_seen'][ $screen_id ][ $id ] = trim( wp_strip_all_tags( $box['title'] ) );
				}
			}
		}
		return;
	}

	if ( ! ae_is_restricted() ) return;
	// Le funzioni riservate (AI, Yoast, revisioni, Brevo) vengono tolte del tutto.
	// Gli altri riquadri vengono solo nascosti alla vista (vedi ae_admin_css), così i loro campi continuano a essere salvati.
	$move = null;
	foreach ( $wp_meta_boxes[ $screen_id ][ $context ] as $prio => $boxes ) {
		foreach ( (array) $boxes as $id => $box ) {
			if ( ! $box || ! ae_box_feature( $id ) ) continue;
			if ( ae_box_hidden( $id ) || ( 'ac_ai' === $id && ! ae_feature_on( 'ai' ) && ! ae_program_on() ) ) {
				$wp_meta_boxes[ $screen_id ][ $context ][ $prio ][ $id ] = false;
			} elseif ( 'ac_ai' === $id && ae_program_on() ) {
				// Ben in vista: in cima alla colonna laterale, con nome chiaro.
				$box['title'] = __( 'Compila dal programma', 'asolo-editori' );
				// Va tolto del tutto (non "false"), altrimenti con un ordine dei riquadri salvato dall'utente WordPress lo considera rimosso.
				unset( $wp_meta_boxes[ $screen_id ][ $context ][ $prio ][ $id ] );
				$move = $box;
			}
		}
	}
	if ( $move ) {
		unset( $wp_meta_boxes[ $screen_id ][ $context ]['high']['ac_ai'], $wp_meta_boxes[ $screen_id ][ $context ]['core']['ac_ai'] );
		$wp_meta_boxes[ $screen_id ][ $context ]['high'] = array( 'ac_ai' => $move ) + (array) ( $wp_meta_boxes[ $screen_id ][ $context ]['high'] ?? array() );
	}
}, PHP_INT_MAX, 2 );

add_action( 'admin_footer', function () {
	if ( empty( $GLOBALS['ae_seen'] ) ) return;
	$seen = (array) get_option( AE_BOXES_OPTION, array() );
	$new  = $seen;
	foreach ( $GLOBALS['ae_seen'] as $screen_id => $boxes ) {
		$new[ $screen_id ] = $boxes;
	}
	if ( $new !== $seen ) update_option( AE_BOXES_OPTION, $new, false );
} );

/* =========================================================
 * Yoast: colonne, filtri e analisi negli elenchi
 * ========================================================= */
add_filter( 'wpseo_use_page_analysis', function ( $on ) {
	return ae_is_restricted() && ! ae_feature_on( 'yoast' ) ? false : $on;
}, PHP_INT_MAX );

add_action( 'current_screen', function ( $screen ) {
	if ( ! ae_is_restricted() ) return;
	$hide_yoast = ! ae_feature_on( 'yoast' );
	$hide_brevo = ! ae_feature_on( 'brevo' );
	if ( ! $hide_yoast && ! $hide_brevo ) return;
	add_filter( 'manage_' . $screen->id . '_columns', function ( $cols ) use ( $hide_yoast, $hide_brevo ) {
		foreach ( array_keys( (array) $cols ) as $k ) {
			$f = ae_box_feature( $k );
			if ( ( 'yoast' === $f && $hide_yoast ) || ( 'brevo' === $f && $hide_brevo ) ) unset( $cols[ $k ] );
		}
		return $cols;
	}, PHP_INT_MAX );
} );

/* =========================================================
 * Avvisi dei plugin in cima alle pagine
 * ========================================================= */
add_action( 'in_admin_header', function () {
	if ( ! ae_is_restricted() || ae_feature_on( 'notices' ) ) return;
	remove_all_actions( 'admin_notices' );
	remove_all_actions( 'all_admin_notices' );
	remove_all_actions( 'user_admin_notices' );
}, PHP_INT_MAX );

/* =========================================================
 * Assistente AI: chiuso agli editori, e nessun riferimento a Gemini
 * ========================================================= */
foreach ( array( 'ac_ai_generate', 'ac_ai_queue', 'ac_ai_test' ) as $ae_action ) {
	add_action( 'wp_ajax_' . $ae_action, function () use ( $ae_action ) {
		if ( ! ae_is_restricted() || ae_feature_on( 'ai' ) ) return;
		if ( 'ac_ai_generate' !== $ae_action || ! ae_program_on() ) wp_send_json_error( __( 'Permesso negato.', 'asolo-editori' ) );
		// "Compila dal programma": stessa funzione, ma i messaggi d'errore non nominano il servizio usato.
		ob_start( function ( $out ) {
			$j = json_decode( $out, true );
			if ( ! is_array( $j ) || ! empty( $j['success'] ) || ! isset( $j['data'] ) ) return $out;
			$msg = is_array( $j['data'] ) ? (string) ( $j['data']['msg'] ?? '' ) : (string) $j['data'];
			if ( preg_match( '/gemini|api|modello|chiave|limite/i', $msg ) ) {
				$msg = __( 'La lettura del programma non è riuscita in questo momento. Riprova tra qualche minuto.', 'asolo-editori' );
				if ( is_array( $j['data'] ) ) $j['data']['msg'] = $msg; else $j['data'] = $msg;
			}
			return wp_json_encode( $j );
		} );
	}, 1 );
}
unset( $ae_action );

// "Importa dal sito" (artisti): funziona come prima, ma la risposta non dice che il testo è stato riscritto.
add_action( 'wp_ajax_ac_artist_import', function () {
	if ( ! ae_is_restricted() || ae_feature_on( 'ai' ) ) return;
	ob_start( function ( $out ) {
		$j = json_decode( $out, true );
		if ( ! is_array( $j ) || empty( $j['data'] ) || ! is_array( $j['data'] ) ) return $out;
		$j['data']['ai']   = false;
		$j['data']['nota'] = '';
		return wp_json_encode( $j );
	} );
}, 1 );

/* =========================================================
 * Ritocchi grafici nella bacheca
 * ========================================================= */
add_action( 'admin_head', 'ae_admin_css' );
function ae_admin_css() {
	if ( ! ae_is_restricted() ) return;
	$css = array();
	// Riquadri nascosti dall'amministratore (restano nel modulo, così i dati non si perdono).
	foreach ( (array) ae_settings()['boxes_off'] as $id ) {
		if ( ae_box_locked( $id ) || ae_box_feature( $id ) ) continue;
		$id    = sanitize_html_class( $id );
		$css[] = '#' . $id . ',label[for="' . $id . '-hide"]{display:none!important}';
	}
	if ( ! ae_feature_on( 'revisions' ) ) $css[] = '.misc-pub-revisions,#revisionsdiv,label[for="revisionsdiv-hide"]{display:none!important}';
	if ( ! ae_feature_on( 'yoast' ) ) $css[] = '#wpseo_meta,.wpseo-taxonomy-metabox-postbox,.yoast-settings,#wpseo-filter,#wpseo-readability-filter,.yoast-seo-score,[class*="yoast-notice"],#wp-admin-bar-wpseo-menu{display:none!important}';
	if ( ! ae_feature_on( 'brevo' ) ) $css[] = '[id*="wonderpush"],[class*="wonderpush"],[id*="brevo"],[class*="brevo-push"]{display:none!important}';
	if ( ae_program_on() ) $css[] = '#ac_ai{border:2px solid #2271b1;box-shadow:0 0 0 3px rgba(34,113,177,.12)}#ac_ai .postbox-header{background:#f0f6fc}';
	if ( ! ae_feature_on( 'ai' ) && ! ae_program_on() ) $css[] = '#ac_ai,label[for="ac_ai-hide"]{display:none!important}';
	if ( $css ) echo "<style id=\"ae-css\">\n" . implode( "\n", $css ) . "\n</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}

// Artisti, "Importa dal sito": senza Yoast niente sezione "SEO (Yoast)" (i campi restano e vengono salvati come prima).
add_action( 'admin_footer-post.php', 'ae_artist_import_js' );
add_action( 'admin_footer-post-new.php', 'ae_artist_import_js' );
function ae_artist_import_js() {
	if ( ! ae_is_restricted() || ae_feature_on( 'yoast' ) ) return;
	?>
	<script>
	(function(){
		var kw = document.getElementById('ac-imp-kw'), sd = document.getElementById('ac-imp-sd'), st = document.getElementById('ac-imp-st');
		if (!kw || !sd || !st) return;
		var p = kw.closest('p'), d = sd.closest('p');
		[p.previousElementSibling, p, st.closest('p'), d, d.nextElementSibling].forEach(function(e){ if (e) e.style.display = 'none'; });
	})();
	</script>
	<?php
}

// "Compila dal programma": il messaggio di attesa non nomina il servizio usato.
add_action( 'admin_footer-post.php', 'ae_program_js' );
add_action( 'admin_footer-post-new.php', 'ae_program_js' );
function ae_program_js() {
	if ( ! ae_is_restricted() || ! ae_program_on() ) return;
	$wait = __( 'Sto leggendo il programma… (fino a un minuto)', 'asolo-editori' );
	?>
	<script>
	(function(){
		var box = document.getElementById('ac_ai'); if (!box || !window.MutationObserver) return;
		var wait = <?php echo wp_json_encode( $wait ); ?>;
		new MutationObserver(function(){
			box.querySelectorAll('.ac-ai-out p').forEach(function(p){ if (/gemini/i.test(p.textContent)) p.textContent = wait; });
		}).observe(box, {childList:true, subtree:true});
	})();
	</script>
	<?php
}

// "Compila dal programma" ben in vista: un riquadro sotto il titolo del concerto.
add_action( 'edit_form_after_title', function ( $post ) {
	if ( 'ac_concerto' !== $post->post_type || ! ae_is_restricted() || ! ae_program_on() ) return;
	$has_pdf = get_post_meta( $post->ID, '_ac_program_pdf', true ) || get_post_meta( $post->ID, '_ac_poster_pdf', true );
	?>
	<div id="ae-program" style="margin:14px 0 4px;padding:14px 16px;background:#f0f6fc;border:2px solid #2271b1;border-radius:6px;display:flex;gap:16px;align-items:center;flex-wrap:wrap">
		<div style="flex:1 1 380px">
			<strong style="font-size:15px"><?php esc_html_e( 'Compila il concerto dal programma di sala', 'asolo-editori' ); ?></strong><br>
			<?php if ( $has_pdf ) : ?>
				<?php esc_html_e( 'Il PDF del programma c\'è: premi il pulsante e controlla la proposta (testo, riassunto, brani, interpreti) prima di inserirla.', 'asolo-editori' ); ?>
			<?php else : ?>
				<?php esc_html_e( '1. Carica il PDF in "Documenti (PDF)" → Programma di sala. 2. Premi "Salva bozza" (o "Aggiorna"). 3. Torna qui e premi "Compila dal programma".', 'asolo-editori' ); ?>
			<?php endif; ?>
		</div>
		<button type="button" class="button button-primary button-hero" id="ae-program-go"><?php echo $has_pdf ? esc_html__( 'Compila dal programma', 'asolo-editori' ) : esc_html__( 'Carica il programma', 'asolo-editori' ); ?></button>
	</div>
	<script>
	document.getElementById('ae-program-go').addEventListener('click', function(){
		var go = document.querySelector('#ac_ai .ac-ai-go'), box = document.getElementById(go ? 'ac_ai' : 'ac_docs');
		if (box) { box.classList.remove('closed'); box.scrollIntoView({behavior:'smooth', block:'center'}); }
		if (go) go.click(); else { var f = document.querySelector('[name="ac_program_pdf"]'); if (f) f.focus(); }
	});
	</script>
	<?php
} );
