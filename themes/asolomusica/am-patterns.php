<?php
/**
 * Blocchi pronti (pattern) per l'editor: Inserisci (+) → Pattern → "Asolo Musica".
 * Il markup sta nei file pattern-*.html della cartella del tema
 * (generati da tools/build_pages.py nel repository).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'init', function () {
	if ( ! function_exists( 'register_block_pattern' ) ) return;

	register_block_pattern_category( 'asolomusica', array( 'label' => __( 'Asolo Musica', 'asolomusica' ) ) );
	register_block_pattern_category( 'asolomusica-concerti', array( 'label' => __( 'Asolo Musica · concerti', 'asolomusica' ) ) );

	$list = array(
		'apertura'                => array( __( 'Apertura con immagine', 'asolomusica' ), 'asolomusica', __( 'Occhiello, titolo, testo, pulsanti e immagine quadrata.', 'asolomusica' ) ),
		'apertura-senza-immagine' => array( __( 'Apertura senza immagine', 'asolomusica' ), 'asolomusica', '' ),
		'numeri'                  => array( __( 'Numeri chiave', 'asolomusica' ), 'asolomusica', __( 'Tre numeri grandi con descrizione.', 'asolomusica' ) ),
		'schede'                  => array( __( 'Schede in due colonne', 'asolomusica' ), 'asolomusica', '' ),
		'riquadro-scuro'          => array( __( 'Riquadro scuro (es. dati del bonifico)', 'asolomusica' ), 'asolomusica', '' ),
		'passaggi'                => array( __( 'Passaggi numerati', 'asolomusica' ), 'asolomusica', '' ),
		'prezzi'                  => array( __( 'Prezzi dei biglietti', 'asolomusica' ), 'asolomusica', '' ),
		'documenti'               => array( __( 'Elenco documenti (PDF)', 'asolomusica' ), 'asolomusica', '' ),
		'tabella-importi'         => array( __( 'Tabella importi', 'asolomusica' ), 'asolomusica', '' ),
		'persone'                 => array( __( 'Organigramma (ruoli e nomi)', 'asolomusica' ), 'asolomusica', '' ),
		'contatti'                => array( __( 'Riquadro contatti', 'asolomusica' ), 'asolomusica', '' ),
		'concerto-statico'        => array( __( 'Scheda concerto (scritta a mano)', 'asolomusica' ), 'asolomusica-concerti', '' ),
		'concerti-luogo'          => array( __( 'Prossimi concerti di un luogo (automatico)', 'asolomusica' ), 'asolomusica-concerti', __( 'Sostituisci SLUG-DEL-LUOGO con lo slug del luogo (Concerti → Luoghi).', 'asolomusica' ) ),
		'concerti-rassegna'       => array( __( 'Concerti di una rassegna (automatico)', 'asolomusica' ), 'asolomusica-concerti', __( 'Sostituisci SLUG-DELLA-RASSEGNA con lo slug della rassegna.', 'asolomusica' ) ),
		'prossimo-concerto'       => array( __( 'Prossimo concerto con conto alla rovescia (automatico)', 'asolomusica' ), 'asolomusica-concerti', '' ),
	);
	foreach ( $list as $slug => $def ) {
		$file = AM_DIR . '/pattern-' . $slug . '.html';
		if ( ! is_readable( $file ) ) continue;
		register_block_pattern( 'asolomusica/' . $slug, array(
			'title'       => $def[0],
			'categories'  => array( $def[1] ),
			'description' => $def[2],
			'content'     => file_get_contents( $file ), // phpcs:ignore
		) );
	}
} );
