<?php
/**
 * Definizione di tutte le opzioni del pannello "Personalizza".
 * Ogni campo: type, label, default, (choices), (desc).
 * Nei default "{uploads}" viene sostituito con l'URL della cartella uploads.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function am_home_sections() {
	return array(
		'hero'       => 'Apertura (hero)',
		'marquee'    => 'Striscia date',
		'numbers'    => 'Numeri',
		'calendar'   => 'Calendario',
		'festivals'  => 'Rassegne',
		'focus'      => 'Focus luogo',
		'news'       => 'News',
		'support'    => 'Sostienici / Art Bonus',
		'newsletter' => 'Newsletter',
	);
}

function am_font_choices() {
	return array(
		'serif' => array(
			'Cormorant Garamond' => 'ital,wght@0,400;0,500;0,600;1,400;1,500',
			'Playfair Display'   => 'ital,wght@0,400;0,500;0,600;1,400;1,500',
			'EB Garamond'        => 'ital,wght@0,400;0,500;0,600;1,400;1,500',
			'Libre Baskerville'  => 'ital,wght@0,400;0,700;1,400',
			'Lora'               => 'ital,wght@0,400;0,500;0,600;1,400;1,500',
		),
		'sans' => array(
			'Inter'          => 'wght@300;400;500;600',
			'Lato'           => 'wght@300;400;700',
			'Source Sans 3'  => 'wght@300;400;500;600',
			'Work Sans'      => 'wght@300;400;500;600',
			'DM Sans'        => 'wght@300;400;500;600',
		),
	);
}

function am_config() {
	static $cfg = null;
	if ( null !== $cfg ) return $cfg;

	$fonts  = am_font_choices();
	$serif  = array_combine( array_keys( $fonts['serif'] ), array_keys( $fonts['serif'] ) );
	$sans   = array_combine( array_keys( $fonts['sans'] ), array_keys( $fonts['sans'] ) );
	$status = array(
		''            => '— Nessuno —',
		'disponibile' => 'Biglietti disponibili',
		'pochi'       => 'Ultimi posti',
		'soldout'     => 'Sold out',
		'gratuito'    => 'Ingresso libero',
		'annullato'   => 'Annullato',
	);

	$cfg = array();

	/* ---------------- Generale ---------------- */
	$cfg['am_general'] = array(
		'title'  => 'Generale e identità',
		'desc'   => 'Nome, logo e barra avvisi. Il logo caricato in "Identità del sito" ha la precedenza su quello indicato qui.',
		'fields' => array(
			'brand_name'      => array( 'type' => 'text', 'label' => 'Nome', 'default' => 'Asolo Musica' ),
			'brand_sub'       => array( 'type' => 'text', 'label' => 'Sottotitolo accanto al logo', 'default' => 'Veneto Musica' ),
			'show_brand_text' => array( 'type' => 'checkbox', 'label' => 'Mostra nome e sottotitolo accanto al logo', 'default' => true ),
			'logo_url'        => array( 'type' => 'image', 'label' => 'Logo (se non usi quello di Identità del sito)', 'default' => '{uploads}2026/01/Logo_ASOLOMUSICA-50.png' ),
			'logo_white'      => array( 'type' => 'checkbox', 'label' => 'Rendi bianco il logo su header e footer scuri', 'default' => true ),
			'logo_height'     => array( 'type' => 'number', 'label' => 'Altezza logo (px)', 'default' => 46, 'min' => 24, 'max' => 120 ),
			'topbar_show'     => array( 'type' => 'checkbox', 'label' => 'Mostra barra avvisi in cima', 'default' => false ),
			'topbar_text'     => array( 'type' => 'text', 'label' => 'Testo barra avvisi', 'default' => 'Aperte le prevendite per i concerti di gennaio' ),
			'topbar_url'      => array( 'type' => 'url', 'label' => 'Link barra avvisi', 'default' => '' ),
		),
	);

	/* ---------------- Colori ---------------- */
	$cfg['am_colors'] = array(
		'title'  => 'Colori',
		'desc'   => 'La palette di tutto il sito. I colori delle singole rassegne si impostano in Eventi → categorie (rassegne).',
		'fields' => array(
			'c_ink'      => array( 'type' => 'color', 'label' => 'Inchiostro (sfondi scuri, testi)', 'default' => '#15171d' ),
			'c_ink2'     => array( 'type' => 'color', 'label' => 'Inchiostro secondario', 'default' => '#22252e' ),
			'c_paper'    => array( 'type' => 'color', 'label' => 'Carta (sfondo pagina)', 'default' => '#fbf8f2' ),
			'c_ivory'    => array( 'type' => 'color', 'label' => 'Avorio (sezioni chiare)', 'default' => '#f7f2e8' ),
			'c_line'     => array( 'type' => 'color', 'label' => 'Linee e bordi', 'default' => '#e4dccb' ),
			'c_muted'    => array( 'type' => 'color', 'label' => 'Testo secondario', 'default' => '#6f6a60' ),
			'c_gold'     => array( 'type' => 'color', 'label' => 'Ottone (pulsanti)', 'default' => '#b48f55' ),
			'c_gold2'    => array( 'type' => 'color', 'label' => 'Ottone chiaro (dettagli)', 'default' => '#cfae76' ),
			'c_bordeaux' => array( 'type' => 'color', 'label' => 'Bordeaux (accento)', 'default' => '#7a1f2d' ),
			'c_ok'       => array( 'type' => 'color', 'label' => 'Stato "disponibile"', 'default' => '#2f7a4f' ),
			'c_warn'     => array( 'type' => 'color', 'label' => 'Stato "ultimi posti"', 'default' => '#c27a17' ),
		),
	);

	/* ---------------- Tipografia ---------------- */
	$cfg['am_type'] = array(
		'title'  => 'Tipografia e forme',
		'fields' => array(
			'font_serif'   => array( 'type' => 'select', 'label' => 'Font titoli', 'default' => 'Cormorant Garamond', 'choices' => $serif ),
			'font_sans'    => array( 'type' => 'select', 'label' => 'Font testo', 'default' => 'Inter', 'choices' => $sans ),
			'google_fonts' => array( 'type' => 'checkbox', 'label' => 'Carica i font da Google Fonts', 'default' => true, 'desc' => 'Se disattivi, vengono usati font di sistema.' ),
			'base_size'    => array( 'type' => 'number', 'label' => 'Dimensione testo base (px)', 'default' => 16, 'min' => 13, 'max' => 22 ),
			'radius'       => array( 'type' => 'number', 'label' => 'Arrotondamento angoli (px)', 'default' => 14, 'min' => 0, 'max' => 40 ),
			'animations'   => array( 'type' => 'checkbox', 'label' => 'Animazioni di comparsa allo scorrimento', 'default' => true ),
		),
	);

	/* ---------------- Header ---------------- */
	$cfg['am_header'] = array(
		'title'  => 'Header e menu',
		'desc'   => 'Il menu si gestisce in Aspetto → Menu (posizione "Menu principale").',
		'fields' => array(
			'header_cta_text' => array( 'type' => 'text', 'label' => 'Pulsante header: testo', 'default' => 'Biglietti' ),
			'header_cta_url'  => array( 'type' => 'url', 'label' => 'Pulsante header: link', 'default' => '#calendario', 'desc' => 'Vuoto = pulsante nascosto. "#calendario" porta al calendario della home.' ),
			'lang_show'       => array( 'type' => 'checkbox', 'label' => 'Mostra selettore lingua', 'default' => true ),
			'lang_current'    => array( 'type' => 'text', 'label' => 'Lingua attuale', 'default' => 'IT' ),
			'lang_other'      => array( 'type' => 'text', 'label' => 'Altra lingua', 'default' => 'EN' ),
			'lang_other_url'  => array( 'type' => 'url', 'label' => 'Link versione in altra lingua', 'default' => '' ),
		),
	);

	/* ---------------- Home: ordine ---------------- */
	$order_fields = array(
		'front_content' => array( 'type' => 'checkbox', 'label' => 'Mostra anche il contenuto della pagina impostata come home (in fondo)', 'default' => false ),
	);
	$i = 1;
	foreach ( am_home_sections() as $key => $label ) {
		$order_fields[ 'show_' . $key ]  = array( 'type' => 'checkbox', 'label' => 'Mostra: ' . $label, 'default' => true );
		$order_fields[ 'order_' . $key ] = array( 'type' => 'number', 'label' => 'Posizione: ' . $label, 'default' => $i * 10, 'min' => 0, 'max' => 999 );
		$i++;
	}
	$cfg['am_home_order'] = array(
		'title'  => 'Home: sezioni e ordine',
		'desc'   => 'Accendi o spegni le sezioni della home e scegli l\'ordine (numero più basso = più in alto).',
		'fields' => $order_fields,
	);

	/* ---------------- Hero ---------------- */
	$cfg['am_hero'] = array(
		'title'  => 'Home: apertura',
		'fields' => array(
			'hero_eyebrow'   => array( 'type' => 'text', 'label' => 'Occhiello', 'default' => 'Associazione Amici della Musica · dal 1976' ),
			'hero_title'     => array( 'type' => 'richtext', 'label' => 'Titolo', 'default' => "Cinquant'anni<br>di <em>musica da camera</em><br>tra Asolo e Venezia", 'desc' => 'Puoi usare &lt;em&gt; per il corsivo dorato e &lt;br&gt; per andare a capo.' ),
			'hero_lead'      => array( 'type' => 'textarea', 'label' => 'Testo introduttivo', 'default' => "Concerti, festival e rassegne tutto l'anno: dalla Chiesa di San Gottardo ad Asolo all'Auditorium Lo Squero sull'Isola di San Giorgio Maggiore." ),
			'hero_cta1_text' => array( 'type' => 'text', 'label' => 'Pulsante 1: testo', 'default' => 'Scopri il calendario' ),
			'hero_cta1_url'  => array( 'type' => 'url', 'label' => 'Pulsante 1: link', 'default' => '#calendario' ),
			'hero_cta2_text' => array( 'type' => 'text', 'label' => 'Pulsante 2: testo', 'default' => 'La stagione 2026' ),
			'hero_cta2_url'  => array( 'type' => 'url', 'label' => 'Pulsante 2: link', 'default' => '' ),
			'hero_bg'        => array( 'type' => 'image', 'label' => 'Immagine di sfondo unica (opzionale)', 'default' => '', 'desc' => 'Se la imposti, sostituisce i tre livelli qui sotto.' ),
			'hero_layer1'    => array( 'type' => 'image', 'label' => 'Livello 1: cielo', 'default' => '{uploads}2017/08/cielo-intro.png' ),
			'hero_layer2'    => array( 'type' => 'image', 'label' => 'Livello 2: colline', 'default' => '{uploads}2017/08/monti-intro2.png' ),
			'hero_layer3'    => array( 'type' => 'image', 'label' => 'Livello 3: Rocca', 'default' => '{uploads}2017/08/rocca2-intro.png' ),
			'hero_parallax'  => array( 'type' => 'checkbox', 'label' => 'Effetto parallasse', 'default' => true ),
			'hero_veil'      => array( 'type' => 'number', 'label' => 'Scurimento sfondo (%)', 'default' => 85, 'min' => 0, 'max' => 100 ),
			'hero_scroll'    => array( 'type' => 'checkbox', 'label' => 'Mostra indicatore "scorri"', 'default' => true ),
			'next_show'      => array( 'type' => 'checkbox', 'label' => 'Mostra la scheda "Prossimo concerto"', 'default' => true ),
			'next_label'     => array( 'type' => 'text', 'label' => 'Etichetta scheda', 'default' => 'Prossimo concerto' ),
			'next_btn'       => array( 'type' => 'text', 'label' => 'Pulsante acquisto', 'default' => 'Acquista i biglietti' ),
			'next_countdown' => array( 'type' => 'checkbox', 'label' => 'Mostra conto alla rovescia', 'default' => true ),
			'ics_label'      => array( 'type' => 'text', 'label' => 'Pulsante calendario', 'default' => 'Aggiungi al calendario' ),
		),
	);

	/* ---------------- Marquee ---------------- */
	$cfg['am_marquee'] = array(
		'title'  => 'Home: striscia date',
		'fields' => array(
			'marquee_count' => array( 'type' => 'number', 'label' => 'Quanti concerti mostrare', 'default' => 6, 'min' => 1, 'max' => 20 ),
			'marquee_speed' => array( 'type' => 'number', 'label' => 'Durata di un giro (secondi)', 'default' => 40, 'min' => 10, 'max' => 200 ),
		),
	);

	/* ---------------- Numeri ---------------- */
	$nums = array(
		1 => array( '50', '', 'anni di attività<br>dal 1976' ),
		2 => array( '60', '+', 'concerti<br>ogni anno' ),
		3 => array( '4', '', 'festival<br>e rassegne' ),
		4 => array( '15', '+', 'luoghi in Veneto<br>tra chiese e auditorium' ),
	);
	$nf = array();
	foreach ( $nums as $n => $v ) {
		$nf[ "num{$n}_value" ]  = array( 'type' => 'number', 'label' => "Numero {$n}: valore", 'default' => (int) $v[0], 'min' => 0, 'max' => 999999 );
		$nf[ "num{$n}_suffix" ] = array( 'type' => 'text', 'label' => "Numero {$n}: suffisso (es. +)", 'default' => $v[1] );
		$nf[ "num{$n}_label" ]  = array( 'type' => 'richtext', 'label' => "Numero {$n}: descrizione", 'default' => $v[2] );
	}
	$nf['num_animate'] = array( 'type' => 'checkbox', 'label' => 'Anima il conteggio', 'default' => true );
	$cfg['am_numbers'] = array( 'title' => 'Home: numeri', 'desc' => 'Lascia vuota la descrizione per nascondere un numero.', 'fields' => $nf );

	/* ---------------- Calendario ---------------- */
	$cfg['am_calendar'] = array(
		'title'  => 'Home: calendario',
		'fields' => array(
			'cal_eyebrow'  => array( 'type' => 'text', 'label' => 'Occhiello', 'default' => 'Calendario' ),
			'cal_title'    => array( 'type' => 'text', 'label' => 'Titolo', 'default' => 'Tutti i concerti' ),
			'cal_limit'    => array( 'type' => 'number', 'label' => 'Quanti concerti mostrare in home', 'default' => 12, 'min' => 1, 'max' => 100 ),
			'cal_view'     => array( 'type' => 'select', 'label' => 'Vista iniziale', 'default' => 'grid', 'choices' => array( 'grid' => 'Griglia', 'list' => 'Elenco' ) ),
			'cal_toggle'   => array( 'type' => 'checkbox', 'label' => 'Mostra selettore griglia/elenco', 'default' => true ),
			'cal_months'   => array( 'type' => 'checkbox', 'label' => 'Mostra filtro per mese', 'default' => true ),
			'cal_chips'    => array( 'type' => 'checkbox', 'label' => 'Mostra filtro per rassegna', 'default' => true ),
			'cal_btn_text' => array( 'type' => 'text', 'label' => 'Pulsante: testo', 'default' => 'Calendario completo' ),
			'cal_btn_url'  => array( 'type' => 'url', 'label' => 'Pulsante: link', 'default' => '', 'desc' => 'Vuoto = archivio eventi.' ),
			'cal_pdf_text' => array( 'type' => 'text', 'label' => 'Link programma: testo', 'default' => 'Scarica il programma della stagione (PDF) →' ),
			'cal_pdf_url'  => array( 'type' => 'url', 'label' => 'Link programma: file/URL', 'default' => '', 'desc' => 'Vuoto = link nascosto.' ),
			'cal_empty'    => array( 'type' => 'text', 'label' => 'Testo se non ci sono concerti', 'default' => 'Nessun concerto per questa selezione.' ),
		),
	);

	/* ---------------- Rassegne ---------------- */
	$cfg['am_festivals'] = array(
		'title'  => 'Home: rassegne',
		'desc'   => 'Le rassegne sono le categorie degli eventi (Eventi → categorie). Lì imposti colore, immagine, testo, ordine e se mostrarle in home.',
		'fields' => array(
			'fest_eyebrow' => array( 'type' => 'text', 'label' => 'Occhiello', 'default' => 'Le nostre rassegne' ),
			'fest_title'   => array( 'type' => 'text', 'label' => 'Titolo', 'default' => 'Un anno intero di musica' ),
			'fest_intro'   => array( 'type' => 'textarea', 'label' => 'Introduzione', 'default' => "Quattro progetti, un'unica idea: portare la grande musica da camera nei luoghi più belli del Veneto." ),
			'fest_max'     => array( 'type' => 'number', 'label' => 'Numero massimo di rassegne', 'default' => 4, 'min' => 1, 'max' => 12 ),
		),
	);

	/* ---------------- Focus ---------------- */
	$cfg['am_focus'] = array(
		'title'  => 'Home: focus luogo',
		'fields' => array(
			'focus_image'    => array( 'type' => 'image', 'label' => 'Immagine', 'default' => '{uploads}2018/10/Squero_2018_slide.jpg' ),
			'focus_tag'      => array( 'type' => 'text', 'label' => 'Etichetta sull\'immagine', 'default' => 'Venezia · Isola di San Giorgio Maggiore' ),
			'focus_reverse'  => array( 'type' => 'checkbox', 'label' => 'Immagine a destra', 'default' => false ),
			'focus_eyebrow'  => array( 'type' => 'text', 'label' => 'Occhiello', 'default' => 'Il luogo' ),
			'focus_title'    => array( 'type' => 'richtext', 'label' => 'Titolo', 'default' => 'Lo Squero,<br><em>dove la musica guarda la laguna</em>' ),
			'focus_text'     => array( 'type' => 'textarea', 'label' => 'Testo', 'default' => "Un antico cantiere per gondole restaurato dalla Fondazione Giorgio Cini: una sala raccolta, con la grande vetrata aperta sull'acqua. Qui, da undici edizioni, i migliori interpreti della musica da camera suonano a pochi metri dal pubblico." ),
			'focus_l1_label' => array( 'type' => 'text', 'label' => 'Riga 1: titolo', 'default' => 'Sabato pomeriggio' ),
			'focus_l1_value' => array( 'type' => 'text', 'label' => 'Riga 1: dettaglio', 'default' => 'concerti alle 16:30' ),
			'focus_l2_label' => array( 'type' => 'text', 'label' => 'Riga 2: titolo', 'default' => 'Posti limitati' ),
			'focus_l2_value' => array( 'type' => 'text', 'label' => 'Riga 2: dettaglio', 'default' => 'molti concerti vanno sold out' ),
			'focus_l3_label' => array( 'type' => 'text', 'label' => 'Riga 3: titolo', 'default' => 'Come arrivare' ),
			'focus_l3_value' => array( 'type' => 'text', 'label' => 'Riga 3: dettaglio', 'default' => 'vaporetto linea 2, fermata San Giorgio' ),
			'focus_btn_text' => array( 'type' => 'text', 'label' => 'Pulsante: testo', 'default' => 'La stagione allo Squero' ),
			'focus_btn_url'  => array( 'type' => 'url', 'label' => 'Pulsante: link', 'default' => '' ),
		),
	);

	/* ---------------- News ---------------- */
	$cfg['am_news'] = array(
		'title'  => 'Home: news',
		'desc'   => 'Mostra gli ultimi articoli. Il primo, in evidenza, usa l\'immagine in evidenza dell\'articolo.',
		'fields' => array(
			'news_eyebrow'   => array( 'type' => 'text', 'label' => 'Occhiello', 'default' => 'News' ),
			'news_title'     => array( 'type' => 'text', 'label' => 'Titolo', 'default' => 'Dalla nostra associazione' ),
			'news_cat'       => array( 'type' => 'select', 'label' => 'Categoria', 'default' => '0', 'choices' => 'categories' ),
			'news_count'     => array( 'type' => 'number', 'label' => 'Numero di articoli', 'default' => 4, 'min' => 1, 'max' => 12 ),
			'news_link_text' => array( 'type' => 'text', 'label' => 'Link: testo', 'default' => 'Tutte le news →' ),
			'news_link_url'  => array( 'type' => 'url', 'label' => 'Link: indirizzo', 'default' => '', 'desc' => 'Vuoto = pagina degli articoli o della categoria scelta.' ),
		),
	);

	/* ---------------- Sostienici ---------------- */
	$cfg['am_support'] = array(
		'title'  => 'Home: sostienici',
		'fields' => array(
			'sup_eyebrow'   => array( 'type' => 'text', 'label' => 'Occhiello', 'default' => "Sostienici con l'Art Bonus" ),
			'sup_title'     => array( 'type' => 'richtext', 'label' => 'Titolo', 'default' => "Fai suonare<br><em>i prossimi cinquant'anni</em>" ),
			'sup_text'      => array( 'type' => 'textarea', 'label' => 'Testo', 'default' => "Con l'Art Bonus le erogazioni liberali a sostegno della cultura danno diritto a un credito d'imposta del 65%. Ogni contributo diventa un concerto in più." ),
			'sup_calc'      => array( 'type' => 'checkbox', 'label' => 'Mostra calcolatore', 'default' => true ),
			'sup_percent'   => array( 'type' => 'number', 'label' => 'Percentuale credito d\'imposta', 'default' => 65, 'min' => 0, 'max' => 100 ),
			'sup_default'   => array( 'type' => 'number', 'label' => 'Importo di esempio (€)', 'default' => 500, 'min' => 0, 'max' => 1000000 ),
			'sup_label'     => array( 'type' => 'text', 'label' => 'Etichetta importo', 'default' => 'Se doni' ),
			'sup_result'    => array( 'type' => 'text', 'label' => 'Testo risultato', 'default' => "recuperi {importo} di credito d'imposta", 'desc' => '{importo} viene sostituito con la cifra calcolata.' ),
			'sup_note'      => array( 'type' => 'text', 'label' => 'Nota', 'default' => '(in tre quote annuali)' ),
			'sup_btn1_text' => array( 'type' => 'text', 'label' => 'Pulsante 1: testo', 'default' => 'Dona con Art Bonus' ),
			'sup_btn1_url'  => array( 'type' => 'url', 'label' => 'Pulsante 1: link', 'default' => '' ),
			'sup_btn2_text' => array( 'type' => 'text', 'label' => 'Pulsante 2: testo', 'default' => 'Diventa socio' ),
			'sup_btn2_url'  => array( 'type' => 'url', 'label' => 'Pulsante 2: link', 'default' => '' ),
			'sup_image'     => array( 'type' => 'image', 'label' => 'Immagine decorativa', 'default' => '{uploads}2017/08/violino.png' ),
		),
	);

	/* ---------------- Newsletter ---------------- */
	$cfg['am_newsletter'] = array(
		'title'  => 'Home: newsletter',
		'desc'   => 'Puoi incollare lo shortcode del modulo del tuo plugin (es. Email Subscribers, MailUp, Brevo). Se lo lasci vuoto, viene usato il modulo del tema, inviato all\'indirizzo indicato.',
		'fields' => array(
			'nl_title'       => array( 'type' => 'text', 'label' => 'Titolo', 'default' => 'Non perdere il prossimo concerto' ),
			'nl_text'        => array( 'type' => 'textarea', 'label' => 'Testo', 'default' => "Un'email al mese con i nuovi concerti, le aperture delle prevendite e gli inviti riservati." ),
			'nl_shortcode'   => array( 'type' => 'text', 'label' => 'Shortcode del modulo (opzionale)', 'default' => '' ),
			'nl_action'      => array( 'type' => 'url', 'label' => 'Modulo del tema: indirizzo di invio', 'default' => '' ),
			'nl_field'       => array( 'type' => 'text', 'label' => 'Modulo del tema: nome del campo email', 'default' => 'email' ),
			'nl_placeholder' => array( 'type' => 'text', 'label' => 'Segnaposto email', 'default' => 'La tua email' ),
			'nl_button'      => array( 'type' => 'text', 'label' => 'Pulsante', 'default' => 'Iscriviti' ),
			'nl_privacy'     => array( 'type' => 'text', 'label' => 'Testo consenso', 'default' => 'Acconsento al trattamento dei dati secondo la' ),
			'nl_privacy_link'=> array( 'type' => 'text', 'label' => 'Testo link privacy', 'default' => 'privacy policy' ),
			'nl_ok'          => array( 'type' => 'text', 'label' => 'Messaggio di conferma', 'default' => "Grazie! Ti abbiamo inviato un'email di conferma." ),
		),
	);

	/* ---------------- Footer ---------------- */
	$ff = array(
		'foot_text'           => array( 'type' => 'richtext', 'label' => 'Testo sotto il logo', 'default' => 'Associazione Amici della Musica.<br>Dal 1976 promuoviamo la cultura musicale in Veneto.' ),
		'foot_contacts_title' => array( 'type' => 'text', 'label' => 'Titolo contatti', 'default' => 'Contatti' ),
		'foot_address'        => array( 'type' => 'richtext', 'label' => 'Indirizzo', 'default' => 'Via E. Fermi 14/E4<br>31011 Asolo (TV)' ),
		'foot_phone'          => array( 'type' => 'text', 'label' => 'Telefono', 'default' => '0423 950150' ),
		'foot_email'          => array( 'type' => 'text', 'label' => 'Email', 'default' => 'info@asolomusica.com' ),
		'foot_pec'            => array( 'type' => 'text', 'label' => 'PEC', 'default' => 'asolomusica@legalmail.it' ),
		'foot_menu1_title'    => array( 'type' => 'text', 'label' => 'Titolo colonna menu 1', 'default' => 'Esplora' ),
		'foot_menu2_title'    => array( 'type' => 'text', 'label' => 'Titolo colonna menu 2', 'default' => 'Associazione' ),
		'social_facebook'     => array( 'type' => 'url', 'label' => 'Facebook', 'default' => 'https://www.facebook.com/asolomusica' ),
		'social_instagram'    => array( 'type' => 'url', 'label' => 'Instagram', 'default' => '' ),
		'social_youtube'      => array( 'type' => 'url', 'label' => 'YouTube', 'default' => '' ),
		'social_spotify'      => array( 'type' => 'url', 'label' => 'Spotify', 'default' => '' ),
		'foot_partners_title' => array( 'type' => 'text', 'label' => 'Titolo sostenitori', 'default' => 'Con il sostegno di' ),
	);
	for ( $p = 1; $p <= 6; $p++ ) {
		$ff[ "partner{$p}_img" ] = array( 'type' => 'image', 'label' => "Sostenitore {$p}: logo", 'default' => 1 === $p ? '{uploads}2025/06/TrevisoBelluno2-marchio-colore-2.jpg' : '' );
		$ff[ "partner{$p}_url" ] = array( 'type' => 'url', 'label' => "Sostenitore {$p}: link", 'default' => '' );
	}
	$ff['foot_copy']  = array( 'type' => 'text', 'label' => 'Copyright', 'default' => '© {anno} Asolo Musica · Veneto Musica', 'desc' => '{anno} = anno corrente.' );
	$ff['foot_totop'] = array( 'type' => 'text', 'label' => 'Testo "torna su"', 'default' => 'Torna su ↑' );
	$cfg['am_footer'] = array(
		'title'  => 'Footer',
		'desc'   => 'I due menu del footer si gestiscono in Aspetto → Menu.',
		'fields' => $ff,
	);

	/* ---------------- Eventi ---------------- */
	$cfg['am_events'] = array(
		'title'  => 'Eventi e biglietti',
		'desc'   => 'Gli eventi arrivano da EventON. Lo stato dei biglietti e il link di acquisto si impostano in ogni evento, nel riquadro "Biglietti".',
		'fields' => array(
			'ev_default_status' => array( 'type' => 'select', 'label' => 'Stato se non indicato nell\'evento', 'default' => 'disponibile', 'choices' => $status ),
			'lbl_disponibile'   => array( 'type' => 'text', 'label' => 'Etichetta "disponibile"', 'default' => 'Biglietti disponibili' ),
			'lbl_pochi'         => array( 'type' => 'text', 'label' => 'Etichetta "ultimi posti"', 'default' => 'Ultimi posti' ),
			'lbl_soldout'       => array( 'type' => 'text', 'label' => 'Etichetta "sold out"', 'default' => 'Sold out' ),
			'lbl_gratuito'      => array( 'type' => 'text', 'label' => 'Etichetta "ingresso libero"', 'default' => 'Ingresso libero' ),
			'lbl_annullato'     => array( 'type' => 'text', 'label' => 'Etichetta "annullato"', 'default' => 'Annullato' ),
			'btn_tickets'       => array( 'type' => 'text', 'label' => 'Pulsante biglietti', 'default' => 'Biglietti' ),
			'btn_info'          => array( 'type' => 'text', 'label' => 'Pulsante dettagli (se non c\'è link biglietti)', 'default' => 'Dettagli' ),
			'btn_waitlist'      => array( 'type' => 'text', 'label' => 'Pulsante per i sold out', 'default' => "Lista d'attesa" ),
			'btn_waitlist_url'  => array( 'type' => 'url', 'label' => 'Link lista d\'attesa', 'default' => 'mailto:info@asolomusica.com', 'desc' => 'Vuoto = apre la pagina dell\'evento.' ),
			'ev_fallback_name'  => array( 'type' => 'text', 'label' => 'Nome per eventi senza rassegna', 'default' => 'Concerto' ),
			'ev_fallback_color' => array( 'type' => 'color', 'label' => 'Colore per eventi senza rassegna', 'default' => '#7a1f2d' ),
			'ev_use_evo_color'  => array( 'type' => 'checkbox', 'label' => 'Usa il colore dell\'evento EventON se la rassegna non ne ha uno', 'default' => true ),
			'ev_duration'       => array( 'type' => 'number', 'label' => 'Durata predefinita per il calendario (ore)', 'default' => 2, 'min' => 1, 'max' => 12 ),
			'single_related'    => array( 'type' => 'checkbox', 'label' => 'Pagina evento: mostra altri concerti della rassegna', 'default' => true ),
			'single_related_t'  => array( 'type' => 'text', 'label' => 'Titolo "altri concerti"', 'default' => 'Altri concerti della rassegna' ),
			'archive_title'     => array( 'type' => 'text', 'label' => 'Titolo pagina calendario', 'default' => 'Calendario dei concerti' ),
			'archive_intro'     => array( 'type' => 'textarea', 'label' => 'Introduzione pagina calendario', 'default' => 'Tutti i prossimi concerti di Asolo Musica e Veneto Musica.' ),
		),
	);

	/* ---------------- Pagine interne ---------------- */
	$cfg['am_inner'] = array(
		'title'  => 'Pagine interne',
		'fields' => array(
			'inner_bg'       => array( 'type' => 'image', 'label' => 'Immagine testata pagine (se manca quella in evidenza)', 'default' => '{uploads}2017/08/home_theater_section_bg2.jpg' ),
			'inner_featured' => array( 'type' => 'checkbox', 'label' => 'Usa l\'immagine in evidenza come sfondo della testata', 'default' => true ),
			'inner_width'    => array( 'type' => 'select', 'label' => 'Larghezza del testo', 'default' => 'normal', 'choices' => array( 'narrow' => 'Stretta', 'normal' => 'Normale', 'wide' => 'Larga (per pagine WPBakery)' ) ),
			'blog_sidebar'   => array( 'type' => 'checkbox', 'label' => 'Articoli: mostra data e categoria', 'default' => true ),
			'not_found_t'    => array( 'type' => 'text', 'label' => 'Pagina 404: titolo', 'default' => 'Pagina non trovata' ),
			'not_found_text' => array( 'type' => 'textarea', 'label' => 'Pagina 404: testo', 'default' => 'La pagina che cerchi non esiste o è stata spostata. Prova dal calendario dei concerti.' ),
		),
	);

	return $cfg;
}
