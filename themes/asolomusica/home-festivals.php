<?php
$rassegne = am_get_rassegne( true, max( 1, (int) am_mod( 'fest_max' ) ) );
if ( ! $rassegne ) return;
$upcoming = am_get_events();
$counts   = array();
foreach ( $upcoming as $ev ) $counts[ $ev['rkey'] ] = ( isset( $counts[ $ev['rkey'] ] ) ? $counts[ $ev['rkey'] ] : 0 ) + 1;
// schema di larghezze a scacchiera: 7/5, 5/7 …
$spans = array( 7, 5, 5, 7 );
$total = count( $rassegne );
?>
<section class="festivals">
	<div class="wrap">
		<div class="section-head light reveal">
			<div>
				<?php if ( am_mod( 'fest_eyebrow' ) ) : ?><p class="eyebrow"><?php echo esc_html( am_mod( 'fest_eyebrow' ) ); ?></p><?php endif; ?>
				<?php if ( am_mod( 'fest_title' ) ) : ?><h2><?php echo esc_html( am_mod( 'fest_title' ) ); ?></h2><?php endif; ?>
			</div>
			<?php if ( am_mod( 'fest_intro' ) ) : ?><p class="section-intro"><?php echo esc_html( am_mod( 'fest_intro' ) ); ?></p><?php endif; ?>
		</div>
		<div class="fest-grid">
			<?php foreach ( $rassegne as $i => $r ) :
				$span = ( 1 === $total ) ? 12 : $spans[ $i % 4 ];
				if ( $total % 2 === 1 && $i === $total - 1 && $total > 1 ) $span = 12;
				$col  = $r['colore'] ? $r['colore'] : am_mod( 'ev_fallback_color' );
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
			<?php endforeach; ?>
		</div>
	</div>
</section>
