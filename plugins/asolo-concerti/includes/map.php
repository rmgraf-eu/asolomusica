<?php
/**
 * Mappa interattiva dei luoghi: [mappa_luoghi].
 * Leggera: la libreria (Leaflet, nel plugin) e le mappe OpenStreetMap si caricano
 * solo quando il visitatore preme "Apri la mappa". Sono mostrati solo i luoghi con coordinate.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Coordinate di un luogo (o null). */
function ac_venue_coords( $term_id ) {
	$lat = get_term_meta( $term_id, 'ac_lat', true );
	$lng = get_term_meta( $term_id, 'ac_lng', true );
	if ( '' === (string) $lat || '' === (string) $lng || ! is_numeric( $lat ) || ! is_numeric( $lng ) ) return null;
	return array( (float) $lat, (float) $lng );
}

/** Dati per la mappa: luoghi con coordinate e concerti, rassegne, prossimi concerti. Salvati per 6 ore. */
function ac_map_data() {
	$cached = get_transient( 'ac_map_data' );
	if ( is_array( $cached ) ) return $cached;
	global $wpdb;
	$now   = ac_now();
	$terms = get_terms( array( 'taxonomy' => AC_TAX_LUOGO, 'hide_empty' => true ) );
	$out   = array( 'luoghi' => array(), 'rassegne' => array() );
	if ( is_wp_error( $terms ) ) return $out;
	$rass_names = array();
	foreach ( $terms as $t ) {
		$c = ac_venue_coords( $t->term_id );
		if ( ! $c ) continue;
		// Concerti pubblicati del luogo: rassegne e prossimi appuntamenti.
		$ids = get_posts( array(
			'post_type' => AC_PT, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids',
			'tax_query' => array( array( 'taxonomy' => AC_TAX_LUOGO, 'field' => 'term_id', 'terms' => $t->term_id ) ),
		) );
		if ( ! $ids ) continue;
		$rass = array();
		foreach ( wp_get_object_terms( $ids, AC_TAX_RASSEGNA ) as $r ) {
			$rass[ $r->slug ] = $r->name;
			$rass_names[ $r->slug ] = $r->name;
		}
		$next = array();
		foreach ( ac_get_concerts( array( 'luogo' => (string) $t->term_id, 'limit' => 3 ) ) as $ev ) {
			$next[] = array( 'd' => ac_human_date( $ev['start'], false ), 't' => wp_strip_all_tags( $ev['titolo'] ), 'u' => $ev['url'] );
		}
		$out['luoghi'][] = array(
			'n'  => ac_clean_text( $t->name ),
			'c'  => (string) get_term_meta( $t->term_id, 'ac_citta', true ),
			'la' => round( $c[0], 5 ),
			'lo' => round( $c[1], 5 ),
			'u'  => get_term_link( $t ),
			'k'  => count( $ids ),
			'r'  => array_keys( $rass ),
			'p'  => $next,
		);
	}
	asort( $rass_names );
	$out['rassegne'] = $rass_names;
	set_transient( 'ac_map_data', $out, 6 * HOUR_IN_SECONDS );
	return $out;
}

/* Dati aggiornati quando cambiano concerti o luoghi */
foreach ( array( 'save_post_' . AC_PT, 'edited_' . AC_TAX_LUOGO, 'created_' . AC_TAX_LUOGO, 'delete_' . AC_TAX_LUOGO ) as $hook ) {
	add_action( $hook, function () { delete_transient( 'ac_map_data' ); } );
}

add_action( 'wp_ajax_ac_map', 'ac_map_ajax' );
add_action( 'wp_ajax_nopriv_ac_map', 'ac_map_ajax' );
function ac_map_ajax() {
	nocache_headers();
	wp_send_json_success( ac_map_data() );
}

add_shortcode( 'mappa_luoghi', function ( $atts ) {
	$a = shortcode_atts( array(
		'titolo'   => '',
		'testo'    => 'Tutti i luoghi dei nostri concerti: avvicina la mappa, scegli una rassegna e scopri i prossimi appuntamenti.',
		'pulsante' => 'Apri la mappa',
		'altezza'  => 560,
		'aperta'   => 'no',
	), $atts, 'mappa_luoghi' );
	$cfg = array(
		'ajax' => admin_url( 'admin-ajax.php?action=ac_map' ),
		'css'  => array( AC_URL . 'assets/leaflet/leaflet.css', AC_URL . 'assets/leaflet/MarkerCluster.css', AC_URL . 'assets/leaflet/MarkerCluster.Default.css' ),
		'js'   => array( AC_URL . 'assets/leaflet/leaflet.js', AC_URL . 'assets/leaflet/leaflet.markercluster.js' ),
		'v'    => AC_VERSION,
	);
	ob_start();
	?>
	<div class="ac-map<?php echo ac_yes( $a['aperta'] ) ? ' is-auto' : ''; ?>" data-cfg="<?php echo esc_attr( wp_json_encode( $cfg ) ); ?>" style="--ac-map-h:<?php echo (int) $a['altezza']; ?>px">
		<?php if ( $a['titolo'] ) : ?><h2 class="ac-block-title"><?php echo esc_html( $a['titolo'] ); ?></h2><?php endif; ?>
		<div class="ac-map-cover">
			<?php if ( $a['testo'] ) : ?><p><?php echo esc_html( $a['testo'] ); ?></p><?php endif; ?>
			<button type="button" class="btn btn-dark ac-map-open"><?php echo esc_html( $a['pulsante'] ); ?></button>
			<p class="ac-map-note">La mappa usa OpenStreetMap e si carica solo se la apri.</p>
		</div>
		<div class="ac-map-ui" hidden>
			<label class="ac-map-filter"><span>Rassegna</span> <select><option value="">Tutte le rassegne</option></select></label>
			<span class="ac-map-count" aria-live="polite"></span>
		</div>
		<div class="ac-map-canvas" hidden></div>
	</div>
	<?php
	ac_map_assets();
	return ob_get_clean();
} );

/** Stile e script della mappa (piccoli, nel piè di pagina, una sola volta). */
function ac_map_assets() {
	static $done = false;
	if ( $done ) return;
	$done = true;
	add_action( 'wp_footer', function () {
		?>
		<style>
		.ac-map{margin:2rem 0}
		.ac-map.is-auto .ac-map-cover{min-height:var(--ac-map-h,560px);display:flex;flex-direction:column;align-items:center;justify-content:center}
		.ac-map.is-auto .ac-map-cover>*{display:none}
		.ac-map.is-auto .ac-map-cover::after{content:"Caricamento della mappa…";font-size:.9rem;opacity:.7}
		.ac-map [hidden]{display:none!important}
		.ac-map-cover{background:var(--ivory,#f6f1e7);border:1px solid var(--line,#e5dccb);border-radius:var(--radius,14px);padding:2.4rem;text-align:center}
		.ac-map-cover p{max-width:560px;margin:0 auto 1.2rem}
		.ac-map-note{font-size:.8rem;opacity:.7;margin-top:1rem!important}
		.ac-map-ui{display:flex;flex-wrap:wrap;gap:12px 24px;align-items:center;justify-content:space-between;margin-bottom:12px}
		.ac-map-filter{display:flex;gap:10px;align-items:center;font-size:.9rem}
		.ac-map-filter select{padding:8px 12px;border-radius:30px;border:1px solid var(--line,#ddd);background:#fff;max-width:70vw}
		.ac-map-count{font-size:.85rem;opacity:.75}
		.ac-map-canvas{height:var(--ac-map-h,560px);max-height:75vh;border-radius:var(--radius,14px);overflow:hidden;z-index:0}
		.ac-pin{width:22px;height:22px;border-radius:50%;background:var(--bordeaux,#7a1f2d);border:3px solid #fbf8f2;box-shadow:0 2px 6px rgba(0,0,0,.35)}
		.ac-map .leaflet-popup-content{margin:14px 16px;font-size:.88rem;line-height:1.45}
		.ac-map .leaflet-popup-content h3{font-size:1.15rem;margin:0 0 .2em}
		.ac-map .ac-pop-meta{font-size:.78rem;opacity:.75;margin:0 0 .6em}
		.ac-map .ac-pop-list{margin:.4em 0 .6em;padding:0;list-style:none}
		.ac-map .ac-pop-list li{margin:.25em 0}
		.ac-map .ac-pop-list b{font-weight:600}
		.ac-map .marker-cluster-small,.ac-map .marker-cluster-medium,.ac-map .marker-cluster-large{background:rgba(180,143,85,.35)}
		.ac-map .marker-cluster-small div,.ac-map .marker-cluster-medium div,.ac-map .marker-cluster-large div{background:var(--bordeaux,#7a1f2d);color:#fff;font-weight:600}
		</style>
		<script>
		(function(){
			function load(tag, attrs){ return new Promise(function(ok, ko){ var e = document.createElement(tag); for (var k in attrs) e[k] = attrs[k]; e.onload = ok; e.onerror = ko; document.head.appendChild(e); }); }
			function esc(s){ var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
			document.querySelectorAll('.ac-map').forEach(function(box){
				var cfg = JSON.parse(box.dataset.cfg || '{}'), btn = box.querySelector('.ac-map-open');
				btn.addEventListener('click', function(){
					btn.disabled = true; btn.textContent = '…';
					var assets = cfg.css.map(function(h){ return load('link', {rel:'stylesheet', href:h + '?ver=' + cfg.v}); });
					var lib = cfg.js.reduce(function(p, src){ return p.then(function(){ return window.L && (src.indexOf('markercluster') < 0 || L.markerClusterGroup) ? null : load('script', {src: src + '?ver=' + cfg.v}); }); }, Promise.resolve());
					Promise.all([lib, fetch(cfg.ajax).then(function(r){ return r.json(); })].concat(assets)).then(function(res){
						var data = res[1] && res[1].data ? res[1].data : {luoghi:[], rassegne:{}};
						box.querySelector('.ac-map-cover').hidden = true; box.classList.remove('is-auto');
						var ui = box.querySelector('.ac-map-ui'), canvas = box.querySelector('.ac-map-canvas'), sel = ui.querySelector('select'), count = ui.querySelector('.ac-map-count');
						ui.hidden = false; canvas.hidden = false;
						Object.keys(data.rassegne).forEach(function(k){ var o = document.createElement('option'); o.value = k; o.textContent = data.rassegne[k]; sel.appendChild(o); });
						var map = L.map(canvas, {scrollWheelZoom: false}).setView([45.65, 12.0], 8);
						L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 18, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'}).addTo(map);
						map.on('focus', function(){ map.scrollWheelZoom.enable(); });
						var icon = L.divIcon({className: '', html: '<div class="ac-pin"></div>', iconSize: [22, 22], iconAnchor: [11, 11], popupAnchor: [0, -10]});
						var group = L.markerClusterGroup({showCoverageOnHover: false, maxClusterRadius: 45});
						map.addLayer(group);
						function popup(l){
							var h = '<h3>' + esc(l.n) + '</h3>' + (l.c ? '<p class="ac-pop-meta">' + esc(l.c) + '</p>' : '');
							var rn = l.r.map(function(k){ return data.rassegne[k]; }).filter(Boolean);
							if (rn.length) h += '<p><b>Rassegne:</b> ' + esc(rn.join(', ')) + '</p>';
							if (l.p.length) { h += '<p><b>Prossimi concerti</b></p><ul class="ac-pop-list">' + l.p.map(function(e){ return '<li><a href="' + esc(e.u) + '">' + esc(e.d) + ' — ' + esc(e.t) + '</a></li>'; }).join('') + '</ul>'; }
							else h += '<p>' + l.k + (l.k === 1 ? ' concerto' : ' concerti') + ' in archivio.</p>';
							return h + '<p><a href="' + esc(l.u) + '">Tutti i concerti in questo luogo →</a></p>';
						}
						function draw(){
							group.clearLayers();
							var list = data.luoghi.filter(function(l){ return !sel.value || l.r.indexOf(sel.value) >= 0; });
							list.forEach(function(l){ group.addLayer(L.marker([l.la, l.lo], {icon: icon, title: l.n}).bindPopup(popup(l))); });
							count.textContent = list.length + (list.length === 1 ? ' luogo' : ' luoghi');
							if (list.length) map.fitBounds(group.getBounds(), {padding: [30, 30], maxZoom: 13});
						}
						sel.addEventListener('change', draw);
						draw();
					}).catch(function(e){ if (window.console) console.error('Mappa dei luoghi:', e); box.classList.remove('is-auto'); btn.disabled = false; btn.textContent = 'Riprova'; });
				});
				// Mappa già aperta: si carica dopo il resto della pagina, quando è visibile.
				if (box.classList.contains('is-auto')) {
					var start = function(){
						if (!('IntersectionObserver' in window)) { btn.click(); return; }
						var io = new IntersectionObserver(function(en){ if (en[0].isIntersecting) { io.disconnect(); btn.click(); } }, {rootMargin: '300px'});
						io.observe(box);
					};
					// Al caricamento completo della pagina, o comunque dopo un secondo e mezzo (alcuni servizi esterni lo ritardano).
					var started = false, once = function(){ if (!started) { started = true; start(); } };
					if (document.readyState === 'complete') once(); else { window.addEventListener('load', once); setTimeout(once, 1500); }
				}
			});
		})();
		</script>
		<?php
	}, 30 );
}
