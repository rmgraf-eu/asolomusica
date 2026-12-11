<?php
/**
 * Crea le rassegne trovate nei sottotitoli dei concerti, salva le regole
 * (visibili in Concerti → Strumenti) e le applica ai concerti senza rassegna.
 * Si esegue con: wp eval-file tools/rassegne.php   (rilanciarlo non crea doppioni)
 */
if ( ! defined( 'ABSPATH' ) || ! defined( 'AC_TAX_RASSEGNA' ) ) { echo "Plugin Asolo Concerti non attivo\n"; return; }

if ( ! function_exists( 'ac_rules_match' ) ) require_once WP_PLUGIN_DIR . '/asolo-concerti/includes/tools.php';

// nome => [ testo per sottotitolo, testo per titolo (vuoto = nessuna regola sul titolo) ]
$list = array(
	'Auditorium Lo Squero'                                => array( 'Squero', 'Squero' ),
	"Musica nell'Agordino"                                => array( 'Agordino', 'Agordino' ),
	'Festival Organistico Internazionale Città di Treviso' => array( 'Città di Treviso|Marca Trevigiana', '' ),
	'Festival Callido – Nacchini'                         => array( 'Callido|Nacchini|Concerti del Vespro', 'Callido|Nacchini' ),
	"MUSEd'estate"                                        => array( "MUSEd|MUSEI d|Musei d'|Musei d’", "MUSEd|MUSEI d'" ),
	'Incontri Asolani'                                    => array( 'Incontri Asolani|Festival Internazionale di Musica da Camera', 'Incontri Asolani' ),
	'Festival organistico del Pedemonte e del Canal di Brenta' => array( 'Pedemonte|Canal di Brenta', '' ),
	'Padova Urbs Organi'                                  => array( 'Urbs Organ', 'Urbs Organ' ),
	'Organi storici del Vicentino'                        => array( 'Organi storici del Vicentino', '' ),
	'Serenissime Dimore'                                  => array( 'Serenissime Dimore', 'Serenissime Dimore' ),
	'Antichi Organi del Polesine'                         => array( 'Polesine|AntichOrgan', '' ),
	'Festival chitarristico Castelnuovo-Tedesco'          => array( 'Chitarristico|Castelnuovo-Tedesco', '' ),
	'Schio Musica'                                        => array( 'Schio Musica|Schio Grande Teatro', '' ),
	'Associazione Musicale F. Venezze'                    => array( 'Venezze', '' ),
	'Natale a Zero'                                       => array( 'Natale a Zero', 'Natale a Zero' ),
	'Concerti in Villa Caldogno'                          => array( 'Caldogno', '' ),
	'Avvento in musica'                                   => array( 'Avvento in musica', '' ),
	'Gioie Musicali'                                      => array( 'Gioie Musical', '' ),
	'Matti per la musica!'                                => array( "Matti per la musica|Sant’Artemio|Sant'Artemio", '' ),
	'Cittadella Sacra'                                    => array( 'Cittadella Sacra', '' ),
	'Opitergium'                                          => array( 'Opitergium', '' ),
	'Organi storici in Cadore'                            => array( 'Cadore', '' ),
	'Stagione musicale Legnago'                           => array( 'Legnago|Teatro Salieri', '' ),
);

$ids = array();
$i   = 0;
foreach ( $list as $name => $r ) {
	$i++;
	$t = term_exists( $name, AC_TAX_RASSEGNA );
	if ( ! $t ) {
		$t = wp_insert_term( $name, AC_TAX_RASSEGNA );
		if ( is_wp_error( $t ) ) { echo "Errore: $name: ", $t->get_error_message(), "\n"; continue; }
		update_term_meta( $t['term_id'], 'ac_order', $i * 10 );
		if ( $i <= 4 ) update_term_meta( $t['term_id'], 'ac_home', '1' ); // punto di partenza: le 4 più grandi
		echo "Creata: $name\n";
	}
	$ids[ $name ] = (int) $t['term_id'];
}

// Regole: prima tutti i sottotitoli, poi i titoli, infine il luogo dello Squero.
$rules = array();
foreach ( $list as $name => $r ) if ( $r[0] && isset( $ids[ $name ] ) ) $rules[] = array( 'campo' => 'sottotitolo', 'testo' => $r[0], 'rassegna' => $ids[ $name ] );
foreach ( $list as $name => $r ) if ( $r[1] && isset( $ids[ $name ] ) ) $rules[] = array( 'campo' => 'titolo', 'testo' => $r[1], 'rassegna' => $ids[ $name ] );
$rules[] = array( 'campo' => 'luogo', 'testo' => 'Squero', 'rassegna' => $ids['Auditorium Lo Squero'] );
update_option( 'ac_rules', $rules, false );
echo count( $rules ), " regole salvate\n";

// Applica ai concerti che non hanno ancora una rassegna.
$posts = get_posts( array( 'post_type' => AC_PT, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
$done  = 0;
$none  = 0;
foreach ( $posts as $pid ) {
	if ( wp_get_object_terms( $pid, AC_TAX_RASSEGNA, array( 'fields' => 'ids' ) ) ) continue;
	$rid = ac_rules_match( $pid, $rules );
	if ( $rid ) { wp_set_object_terms( $pid, array( $rid ), AC_TAX_RASSEGNA ); $done++; } else { $none++; }
}
echo "Concerti assegnati: $done · senza rassegna: $none\n";
foreach ( get_terms( array( 'taxonomy' => AC_TAX_RASSEGNA, 'hide_empty' => false ) ) as $t ) {
	echo $t->count, "\t", $t->name, ( '1' === get_term_meta( $t->term_id, 'ac_home', true ) ? "\t[home]" : '' ), "\n";
}
