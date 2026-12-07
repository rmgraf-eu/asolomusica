<?php
/**
 * Componenti HTML riutilizzati da shortcode, template e tema.
 * Le classi CSS sono le stesse del tema "Asolo Musica".
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Attributi per il file .ics generato nel browser. */
function ac_ics_attrs( $ev ) {
	$dur   = max( 1, (int) ac_opt( 'default_duration' ) ) * 3600;
	$end   = ( $ev['end'] > $ev['start'] ) ? $ev['end'] : $ev['start'] + $dur;
	$title = $ev['titolo'] . ( $ev['sotto'] ? ' — ' . $ev['sotto'] : '' );
	$loc   = trim( $ev['luogo'] . ( $ev['indirizzo'] ? ', ' . $ev['indirizzo'] : '' ), ', ' );
	return sprintf(
		' data-ics-title="%s" data-ics-start="%s" data-ics-end="%s" data-ics-allday="%s" data-ics-loc="%s" data-ics-desc="%s" data-ics-url="%s"',
		esc_attr( $title ),
		esc_attr( gmdate( 'Ymd\THis', $ev['start'] ) ),
		esc_attr( gmdate( 'Ymd\THis', $end ) ),
		$ev['allday'] ? '1' : '0',
		esc_attr( $loc ),
		esc_attr( $ev['rnome'] . ' — ' . ac_opt( 'organizer' ) ),
		esc_url( $ev['url'] )
	);
}

/** Pulsante principale di un concerto. */
function ac_event_button( $ev, $class = 'btn btn-dark btn-sm', $buy_label = '' ) {
	$past = max( $ev['start'], $ev['end'] ) < ac_now();
	if ( $past || in_array( $ev['stato'], array( 'annullato', 'rinviato' ), true ) ) {
		return ac_button( ac_opt( 'btn_info' ), $ev['url'], 'btn btn-line btn-sm', true );
	}
	if ( 'soldout' === $ev['stato'] ) {
		$url = $ev['waitlist'] ? $ev['url'] . '#lista-attesa' : $ev['url'];
		return ac_button( $ev['waitlist'] ? ac_opt( 'btn_waitlist' ) : ac_opt( 'btn_info' ), $url, 'btn btn-line btn-sm', true );
	}
	if ( $ev['ticket'] ) {
		return ac_button( $ev['ticket_l'] ? $ev['ticket_l'] : ( $buy_label ? $buy_label : ac_opt( 'btn_tickets' ) ), $ev['ticket'], $class, true );
	}
	return ac_button( ac_opt( 'btn_info' ), $ev['url'], $class, true );
}

/** Scheda concerto (griglia o elenco). */
function ac_render_card( $ev ) {
	$labels = ac_statuses();
	$mb     = ac_months( true );
	$cls    = in_array( $ev['stato'], array( 'annullato', 'rinviato' ), true ) ? ' is-cancelled' : '';
	?>
	<article class="event reveal<?php echo esc_attr( $cls ); ?>" data-rassegna="<?php echo esc_attr( $ev['rkey'] ); ?>" data-month="<?php echo esc_attr( $ev['mkey'] ); ?>" style="--accent: <?php echo esc_attr( $ev['colore'] ); ?>">
		<div class="event-date">
			<span class="dow"><?php echo esc_html( mb_substr( $ev['dow'], 0, 3 ) ); ?></span>
			<span class="day"><?php echo (int) $ev['g']; ?></span>
			<span class="mon"><?php echo esc_html( $mb[ $ev['m'] ] . ' ' . $ev['y'] ); ?></span>
			<?php ac_render_poster_thumb( $ev ); ?>
		</div>
		<div class="event-body">
			<p class="event-rassegna"><i></i><?php echo esc_html( $ev['rnome'] ); ?></p>
			<h3><a href="<?php echo esc_url( $ev['url'] ); ?>"><?php echo esc_html( $ev['titolo'] ); ?></a></h3>
			<?php if ( $ev['sotto'] ) : ?><p class="event-sub"><?php echo esc_html( $ev['sotto'] ); ?></p><?php endif; ?>
			<ul class="event-meta">
				<?php if ( $ev['ora'] ) : ?><li><?php echo ac_icon( 'clock' ); ?> Ore <?php echo esc_html( $ev['ora'] ); ?></li><?php endif; ?>
				<?php if ( $ev['luogo'] ) : ?><li><?php echo ac_icon( 'pin' ); ?> <?php echo esc_html( $ev['luogo'] ); ?></li><?php endif; ?>
				<?php if ( ! empty( $ev['prezzo'] ) ) : ?><li><?php echo ac_icon( 'euro' ); ?> <?php echo esc_html( $ev['prezzo'] ); ?></li><?php endif; ?>
			</ul>
		</div>
		<div class="event-actions">
			<?php if ( $ev['stato'] && ! empty( $labels[ $ev['stato'] ] ) ) : ?>
				<span class="status status-<?php echo esc_attr( $ev['stato'] ); ?>"><?php echo esc_html( $labels[ $ev['stato'] ] ); ?></span>
			<?php else : ?>
				<span class="status"></span>
			<?php endif; ?>
			<?php ac_event_button( $ev ); ?>
			<?php if ( ! in_array( $ev['stato'], array( 'annullato', 'rinviato' ), true ) ) : ?>
			<button type="button" class="icon-btn js-ics" title="<?php echo esc_attr( ac_opt( 'ics_label' ) ); ?>" aria-label="<?php echo esc_attr( ac_opt( 'ics_label' ) ); ?>"<?php echo ac_ics_attrs( $ev ); // phpcs:ignore ?>><?php echo ac_icon( 'cal' ); ?></button>
			<?php endif; ?>
		</div>
	</article>
	<?php
}

/** Calendario con filtri. */
function ac_render_browser( $events, $opts = array() ) {
	$o = wp_parse_args( $opts, array(
		'view'   => 'grid',
		'toggle' => true,
		'months' => true,
		'chips'  => true,
		'empty'  => 'Nessun concerto per questa selezione.',
		'head'   => '',
	) );
	$mesi = ac_months();
	?>
	<div class="events-browser">
		<?php if ( $o['head'] || ( $o['toggle'] && $events ) ) : ?>
		<div class="section-head reveal">
			<div><?php echo $o['head']; // phpcs:ignore -- costruito dal chiamante con esc_html ?></div>
			<?php if ( $o['toggle'] && $events ) : ?>
			<div class="view-toggle" role="group" aria-label="Vista">
				<button type="button" class="<?php echo 'list' !== $o['view'] ? 'is-active' : ''; ?>" data-view="grid"><?php echo ac_icon( 'grid' ); ?> Griglia</button>
				<button type="button" class="<?php echo 'list' === $o['view'] ? 'is-active' : ''; ?>" data-view="list"><?php echo ac_icon( 'list' ); ?> Elenco</button>
			</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<?php
		if ( $events && $o['months'] ) :
			$mc = array();
			foreach ( $events as $ev ) {
				if ( ! isset( $mc[ $ev['mkey'] ] ) ) $mc[ $ev['mkey'] ] = array( 'm' => $ev['m'], 'y' => $ev['y'], 'n' => 0 );
				$mc[ $ev['mkey'] ]['n']++;
			}
			if ( count( $mc ) > 1 ) :
		?>
		<div class="months reveal" role="group" aria-label="Filtra per mese">
			<button type="button" class="month is-active" data-month="all"><span>Tutti</span><small><?php echo count( $events ); ?> <?php echo 1 === count( $events ) ? 'concerto' : 'concerti'; ?></small></button>
			<?php foreach ( $mc as $key => $m ) : ?>
			<button type="button" class="month" data-month="<?php echo esc_attr( $key ); ?>"><span><?php echo esc_html( ucfirst( $mesi[ $m['m'] ] ) ); ?></span><small><?php echo (int) $m['y']; ?> · <?php echo (int) $m['n']; ?> <?php echo 1 === $m['n'] ? 'concerto' : 'concerti'; ?></small></button>
			<?php endforeach; ?>
		</div>
		<?php endif; endif; ?>

		<?php
		if ( $events && $o['chips'] ) :
			$rs = array();
			foreach ( $events as $ev ) {
				if ( ! isset( $rs[ $ev['rkey'] ] ) ) $rs[ $ev['rkey'] ] = array( 'nome' => $ev['rassegna'] ? $ev['rassegna']['breve'] : $ev['rnome'], 'colore' => $ev['colore'] );
			}
			if ( count( $rs ) > 1 ) :
		?>
		<div class="chips reveal" role="group" aria-label="Filtra per rassegna">
			<button type="button" class="chip is-active" data-filter="all">Tutte le rassegne</button>
			<?php foreach ( $rs as $key => $r ) : ?>
			<button type="button" class="chip" data-filter="<?php echo esc_attr( $key ); ?>" style="--c: <?php echo esc_attr( $r['colore'] ); ?>"><i></i><?php echo esc_html( $r['nome'] ); ?></button>
			<?php endforeach; ?>
		</div>
		<?php endif; endif; ?>

		<div class="events" data-view="<?php echo 'list' === $o['view'] ? 'list' : 'grid'; ?>">
			<?php foreach ( $events as $ev ) ac_render_card( $ev ); ?>
			<p class="events-empty"<?php echo $events ? ' hidden' : ''; ?>><?php echo esc_html( $o['empty'] ); ?></p>
		</div>
	</div>
	<?php
}

/** Scheda grande "prossimo concerto" (con conto alla rovescia). */
function ac_render_next( $ev, $opts = array() ) {
	$o = wp_parse_args( $opts, array( 'label' => 'Prossimo concerto', 'countdown' => true, 'buy' => ac_opt( 'btn_buy' ), 'ics' => true ) );
	if ( ! $ev ) return;
	$mesi   = ac_months();
	$labels = ac_statuses();
	?>
	<aside class="next-card reveal" style="--accent: <?php echo esc_attr( $ev['colore'] ); ?>">
		<?php if ( $o['label'] ) : ?><div class="next-label"><span class="pulse"></span> <?php echo esc_html( $o['label'] ); ?></div><?php endif; ?>
		<div class="next-date">
			<span class="d"><?php echo (int) $ev['g']; ?></span>
			<span class="my"><?php echo esc_html( $mesi[ $ev['m'] ] ); ?><br><?php echo (int) $ev['y']; ?></span>
		</div>
		<h2 class="next-title"><a href="<?php echo esc_url( $ev['url'] ); ?>"><?php echo esc_html( $ev['titolo'] ); ?></a></h2>
		<?php if ( $ev['sotto'] ) : ?><p class="next-sub"><?php echo esc_html( $ev['sotto'] ); ?></p><?php endif; ?>
		<ul class="next-meta">
			<li><?php echo ac_icon( 'clock' ); ?> <?php echo esc_html( ucfirst( $ev['dow'] ) ); ?><?php echo $ev['ora'] ? ', ore ' . esc_html( $ev['ora'] ) : ''; ?></li>
			<?php if ( $ev['luogo'] ) : ?><li><?php echo ac_icon( 'pin' ); ?> <?php echo esc_html( $ev['luogo'] ); ?></li><?php endif; ?>
			<li><?php echo ac_icon( 'note' ); ?> <?php echo esc_html( $ev['rnome'] ); ?></li>
		</ul>
		<?php if ( $o['countdown'] ) : ?>
		<div class="countdown" data-target="<?php echo esc_attr( ac_iso( $ev['start'] ) ); ?>">
			<div><b data-cd="d">00</b><span>giorni</span></div>
			<div><b data-cd="h">00</b><span>ore</span></div>
			<div><b data-cd="m">00</b><span>min</span></div>
			<div><b data-cd="s">00</b><span>sec</span></div>
		</div>
		<?php endif; ?>
		<div class="next-actions">
			<?php
			if ( 'soldout' === $ev['stato'] ) {
				echo '<span class="status status-soldout next-status">' . esc_html( $labels['soldout'] ) . '</span>';
				ac_button( $ev['waitlist'] ? ac_opt( 'btn_waitlist' ) : ac_opt( 'btn_info' ), $ev['url'] . ( $ev['waitlist'] ? '#lista-attesa' : '' ), 'btn btn-gold btn-block' );
			} elseif ( $ev['ticket'] ) {
				ac_button( $ev['ticket_l'] ? $ev['ticket_l'] : $o['buy'], $ev['ticket'], 'btn btn-gold btn-block' );
			} else {
				ac_button( ac_opt( 'btn_info' ), $ev['url'], 'btn btn-gold btn-block' );
			}
			?>
			<?php if ( $o['ics'] ) : ?>
			<button type="button" class="btn btn-line btn-block js-ics"<?php echo ac_ics_attrs( $ev ); // phpcs:ignore ?>><?php echo ac_icon( 'cal' ); ?> <?php echo esc_html( ac_opt( 'ics_label' ) ); ?></button>
			<?php endif; ?>
		</div>
	</aside>
	<?php
}

/** Griglia delle rassegne. */
function ac_render_rassegne( $rassegne, $counts = null ) {
	if ( ! $rassegne ) return;
	if ( null === $counts ) {
		$counts = array();
		foreach ( ac_get_concerts() as $ev ) $counts[ $ev['rkey'] ] = ( isset( $counts[ $ev['rkey'] ] ) ? $counts[ $ev['rkey'] ] : 0 ) + 1;
	}
	$spans = array( 7, 5, 5, 7 );
	$total = count( $rassegne );
	echo '<div class="fest-grid">';
	foreach ( $rassegne as $i => $r ) {
		$span = ( 1 === $total ) ? 12 : $spans[ $i % 4 ];
		if ( 1 === $total % 2 && $i === $total - 1 && $total > 1 ) $span = 12;
		$col  = $r['colore'] ? $r['colore'] : ac_opt( 'fallback_color' );
		$n    = isset( $counts[ $r['key'] ] ) ? $counts[ $r['key'] ] : 0;
		$init = mb_strtoupper( mb_substr( $r['breve'], 0, 1 ) );
		?>
		<a href="<?php echo esc_url( $r['url'] ); ?>" class="fest reveal <?php echo $r['img'] ? 'has-img' : 'no-img'; ?>" style="--accent: <?php echo esc_attr( $col ); ?>; --span: <?php echo (int) $span; ?>" data-initial="<?php echo esc_attr( $init ); ?>">
			<div class="fest-img"<?php if ( $r['img'] ) : ?> style="background-image:url('<?php echo esc_url( $r['img'] ); ?>')"<?php endif; ?>></div>
			<div class="fest-body">
				<?php if ( $r['meta'] ) : ?><p class="fest-meta"><?php echo esc_html( $r['meta'] ); ?></p><?php endif; ?>
				<h3><?php echo esc_html( $r['nome'] ); ?></h3>
				<?php if ( $r['testo'] ) : ?><p class="fest-text"><?php echo esc_html( $r['testo'] ); ?></p><?php endif; ?>
				<span class="fest-link"><?php echo $n ? esc_html( $n . ' ' . ( 1 === $n ? 'concerto in programma' : 'concerti in programma' ) ) : 'Scopri la rassegna'; ?> →</span>
			</div>
		</a>
		<?php
	}
	echo '</div>';
}

/** Programma musicale. */
function ac_render_program( $ev, $title = 'Programma' ) {
	if ( empty( $ev['programma'] ) ) return;
	echo '<section class="ac-program">';
	if ( $title ) echo '<h2 class="ac-block-title">' . esc_html( $title ) . '</h2>';
	echo '<ol class="ac-program-list">';
	foreach ( $ev['programma'] as $row ) {
		$aut = isset( $row['autore'] ) ? trim( $row['autore'] ) : '';
		$tit = isset( $row['titolo'] ) ? trim( $row['titolo'] ) : '';
		$not = isset( $row['note'] ) ? trim( $row['note'] ) : '';
		if ( '' === $aut && '' === $tit ) continue;
		if ( '' === $tit ) {
			// riga senza titolo = intestazione (es. "Intervallo", "Parte prima")
			echo '<li class="ac-program-sep">' . esc_html( $aut ) . '</li>';
			continue;
		}
		echo '<li><span class="ac-program-author">' . esc_html( $aut ) . '</span><span class="ac-program-work">' . esc_html( $tit ) . '</span>';
		if ( $not ) echo '<span class="ac-program-note">' . esc_html( $not ) . '</span>';
		echo '</li>';
	}
	echo '</ol></section>';
}

/** Interpreti di un concerto o elenco di artisti. */
function ac_render_artists( $artisti, $title = 'Interpreti' ) {
	if ( ! $artisti ) return;
	echo '<section class="ac-artists">';
	if ( $title ) echo '<h2 class="ac-block-title">' . esc_html( $title ) . '</h2>';
	echo '<div class="ac-artist-grid">';
	foreach ( $artisti as $a ) {
		echo '<a class="ac-artist" href="' . esc_url( $a['url'] ) . '">';
		echo '<span class="ac-artist-img">' . ( $a['img'] ? '<img src="' . esc_url( $a['img'] ) . '" alt="" loading="lazy">' : '<span>' . esc_html( mb_substr( $a['nome'], 0, 1 ) ) . '</span>' ) . '</span>';
		echo '<span class="ac-artist-name">' . esc_html( $a['nome'] ) . '</span>';
		if ( $a['ruolo'] ) echo '<span class="ac-artist-role">' . esc_html( $a['ruolo'] ) . '</span>';
		echo '</a>';
	}
	echo '</div></section>';
}

/** Riquadro luogo con indirizzo e mappa. */
function ac_render_venue( $l, $map = true ) {
	if ( ! $l ) return;
	echo '<section class="ac-venue">';
	echo '<h2 class="ac-block-title">' . esc_html( $l['nome'] ) . '</h2>';
	if ( $l['completo'] ) echo '<p class="ac-venue-address">' . ac_icon( 'pin' ) . ' ' . esc_html( $l['completo'] ) . '</p>'; // phpcs:ignore
	if ( $l['arrivo'] ) echo '<p class="ac-venue-howto"><strong>Come arrivare:</strong> ' . esc_html( $l['arrivo'] ) . '</p>';
	if ( $map ) {
		// Con l'indirizzo la mappa è precisa; senza, Google cerca il nome del luogo.
		$q = $l['completo'] ? $l['nome'] . ', ' . $l['completo'] : $l['nome'];
		echo '<div class="ac-map"><iframe title="Mappa" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://maps.google.com/maps?q=' . rawurlencode( $q ) . '&output=embed"></iframe></div>';
	}
	if ( $l['maps'] ) echo '<p><a class="link-arrow" href="' . esc_url( $l['maps'] ) . '" target="_blank" rel="noopener">Indicazioni stradali →</a></p>';
	echo '</section>';
}

/** Riquadro biglietti per la pagina del concerto. */
function ac_render_ticket_box( $ev ) {
	$labels = ac_statuses();
	$mesi   = ac_months();
	$past   = max( $ev['start'], $ev['end'] ) < ac_now();
	?>
	<div class="next-card event-card-side" style="--accent: <?php echo esc_attr( $ev['colore'] ); ?>">
		<?php if ( $past ) : ?>
			<div class="next-label">Concerto passato</div>
		<?php elseif ( $ev['stato'] && ! empty( $labels[ $ev['stato'] ] ) ) : ?>
			<span class="status status-<?php echo esc_attr( $ev['stato'] ); ?>"><?php echo esc_html( $labels[ $ev['stato'] ] ); ?></span>
		<?php endif; ?>
		<div class="next-date">
			<span class="d"><?php echo (int) $ev['g']; ?></span>
			<span class="my"><?php echo esc_html( $mesi[ $ev['m'] ] ); ?><br><?php echo (int) $ev['y']; ?></span>
		</div>
		<ul class="next-meta">
			<li><?php echo ac_icon( 'clock' ); ?> <?php echo esc_html( ucfirst( $ev['dow'] ) ); ?><?php echo $ev['ora'] ? ', ore ' . esc_html( $ev['ora'] ) : ''; ?></li>
			<?php if ( $ev['luogo'] ) : ?><li><?php echo ac_icon( 'pin' ); ?> <span><?php echo esc_html( $ev['luogo'] ); ?><?php if ( $ev['indirizzo'] ) : ?><br><small><?php echo esc_html( $ev['indirizzo'] ); ?></small><?php endif; ?></span></li><?php endif; ?>
			<li><?php echo ac_icon( 'note' ); ?> <?php echo esc_html( $ev['rnome'] ); ?><?php echo $ev['stagione'] ? ' · ' . esc_html( $ev['stagione'] ) : ''; ?></li>
			<?php if ( $ev['prezzo'] ) : ?><li><?php echo ac_icon( 'euro' ); ?> <?php echo esc_html( $ev['prezzo'] ); ?></li><?php endif; ?>
		</ul>
		<?php if ( $ev['nota'] && ! $past ) : ?><p class="ac-ticket-note"><?php echo esc_html( $ev['nota'] ); ?></p><?php endif; ?>
		<?php if ( ! $past && ! in_array( $ev['stato'], array( 'annullato' ), true ) ) : ?>
		<div class="next-actions">
			<?php
			if ( 'soldout' === $ev['stato'] ) {
				if ( $ev['waitlist'] ) ac_button( ac_opt( 'btn_waitlist' ), '#lista-attesa', 'btn btn-gold btn-block' );
			} elseif ( $ev['ticket'] && 'rinviato' !== $ev['stato'] ) {
				ac_button( $ev['ticket_l'] ? $ev['ticket_l'] : ac_opt( 'btn_buy' ), $ev['ticket'], 'btn btn-gold btn-block' );
			}
			?>
			<button type="button" class="btn btn-line btn-block js-ics"<?php echo ac_ics_attrs( $ev ); // phpcs:ignore ?>><?php echo ac_icon( 'cal' ); ?> <?php echo esc_html( ac_opt( 'ics_label' ) ); ?></button>
		</div>
		<?php endif; ?>
	</div>
	<?php
}

/** Elenco dei luoghi. */
function ac_render_venues( $ids = array() ) {
	$args = array( 'taxonomy' => AC_TAX_LUOGO, 'hide_empty' => false );
	if ( $ids ) $args['include'] = $ids;
	$terms = get_terms( $args );
	if ( is_wp_error( $terms ) || ! $terms ) return;
	echo '<div class="ac-venues">';
	foreach ( $terms as $t ) {
		$l = ac_luogo_data( $t );
		echo '<article class="ac-venue-card">';
		if ( $l['img'] ) echo '<a href="' . esc_url( $l['url'] ) . '" class="ac-venue-img" style="background-image:url(\'' . esc_url( $l['img'] ) . '\')"></a>';
		echo '<div class="ac-venue-body"><h3><a href="' . esc_url( $l['url'] ) . '">' . esc_html( $l['nome'] ) . '</a></h3>';
		if ( $l['completo'] ) echo '<p>' . esc_html( $l['completo'] ) . '</p>';
		if ( $l['maps'] ) echo '<a class="link-arrow" href="' . esc_url( $l['maps'] ) . '" target="_blank" rel="noopener">Mappa →</a>';
		echo '</div></article>';
	}
	echo '</div>';
}

/** Locandina (immagine in evidenza), cliccabile verso il PDF o l'immagine grande. */
function ac_render_poster( $ev ) {
	if ( empty( $ev['poster'] ) ) return;
	$href = $ev['poster_pdf'] ? $ev['poster_pdf'] : $ev['poster_full'];
	echo '<figure class="ac-poster">';
	echo '<a href="' . esc_url( $href ) . '" target="_blank" rel="noopener" class="js-ac-lightbox" data-full="' . esc_url( $ev['poster_full'] ) . '" data-pdf="' . esc_url( $ev['poster_pdf'] ) . '" data-title="' . esc_attr( $ev['titolo'] ) . '" aria-label="Apri la locandina">';
	echo '<img src="' . esc_url( $ev['poster'] ) . '" alt="' . esc_attr( 'Locandina: ' . $ev['titolo'] ) . '" loading="lazy">';
	echo '</a></figure>';
}

/** Pulsanti per scaricare locandina e programma. */
function ac_render_documents( $ev ) {
	if ( empty( $ev['poster_pdf'] ) && empty( $ev['program_pdf'] ) ) return;
	echo '<div class="ac-docs">';
	if ( $ev['poster_pdf'] ) echo '<a class="btn btn-dark" href="' . esc_url( $ev['poster_pdf'] ) . '" target="_blank" rel="noopener" download>' . ac_icon( 'down' ) . ' ' . esc_html( ac_opt( 'btn_poster' ) ) . '</a>'; // phpcs:ignore
	if ( $ev['program_pdf'] ) echo '<a class="btn btn-line" href="' . esc_url( $ev['program_pdf'] ) . '" target="_blank" rel="noopener" download>' . ac_icon( 'down' ) . ' ' . esc_html( ac_opt( 'btn_program' ) ) . '</a>'; // phpcs:ignore
	echo '</div>';
}

/** Miniatura della locandina nelle schede: si apre in un riquadro sopra la pagina. */
function ac_render_poster_thumb( $ev ) {
	if ( empty( $ev['poster_thumb'] ) ) return;
	printf(
		'<button type="button" class="ac-thumb js-ac-lightbox" data-full="%s" data-pdf="%s" data-title="%s" aria-label="%s"><img src="%s" alt="" loading="lazy"></button>',
		esc_url( $ev['poster_full'] ),
		esc_url( $ev['poster_pdf'] ),
		esc_attr( $ev['titolo'] ),
		esc_attr( 'Apri la locandina: ' . $ev['titolo'] ),
		esc_url( $ev['poster_thumb'] )
	);
}
