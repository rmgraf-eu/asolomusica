<?php
// Completa le schede artista con testi e foto raccolti dal web.
// Riempie SOLO i campi vuoti (biografia, riassunto, sito, foto): non sovrascrive nulla.
// Le foto vengono scaricate nei Media con l'indicazione della fonte nella didascalia.
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$quartetto = "Nel 2017 il Quartetto di Venezia è diventato «Quartetto in residenza» della Fondazione Giorgio Cini.";

$artisti = array(
	7222 => array(
		'bio' => "Nato a Castelfranco Veneto nel 1960, Mario Brunello ha studiato al Conservatorio di Venezia con Adriano Vendramelli e si è perfezionato con Antonio Janigro. Nel 1986 è stato il primo italiano a vincere il Concorso Čajkovskij di Mosca, il traguardo che ha avviato la sua carriera internazionale.\n\nDa allora suona come solista con orchestre come la London Philharmonic, la Royal Philharmonic, i Münchner Philharmoniker, la Philadelphia Orchestra, la Mahler Chamber Orchestra e la Filarmonica della Scala, sotto la direzione di Valery Gergiev, Antonio Pappano, Riccardo Muti, Riccardo Chailly e Claudio Abbado. Abbado lo ha invitato più volte a suonare con l'Orchestra del Festival di Lucerna e con l'Orchestra Mozart, sia come solista sia come direttore.\n\nNel 1994 ha fondato l'Orchestra d'Archi Italiana, che guida spesso nel doppio ruolo di solista e direttore. In musica da camera ha suonato con Martha Argerich, Gidon Kremer, Maurizio Pollini e Isabelle Faust. Accanto ai concerti porta avanti progetti che intrecciano la musica con letteratura, filosofia, scienza e teatro.\n\nSuona un violoncello Maggini del Seicento, appartenuto a Franco Rossi del Quartetto Italiano.",
		'exc' => "Violoncellista di Castelfranco Veneto, primo italiano a vincere il Concorso Čajkovskij di Mosca (1986), fondatore dell'Orchestra d'Archi Italiana.",
	),
	7154 => array(
		'bio' => "Il Quartetto di Venezia, formato da Andrea Vio e Alberto Battiston (violini), Mario Paladin (viola) e Angelo Zanin (violoncello), unisce due scuole quartettistiche: quella del Quartetto Italiano, attraverso Piero Farulli, e la tradizione mitteleuropea del Quartetto Végh, grazie allo studio con Sándor Végh e Paul Szabo.\n\nHa suonato in festival e sale di Europa, Stati Uniti, Asia, Medio Oriente e Sud America, tra cui la National Gallery di Washington e il Konzerthaus di Berlino, ha collaborato con Giorgio Strehler al Piccolo Teatro di Milano e si è esibito per Papa Giovanni Paolo II e per il Presidente della Repubblica. È stato quartetto in residenza alla Scuola Normale Superiore di Pisa. $quartetto\n\nHa inciso circa venti dischi per etichette come Decca e Naxos, tra cui i sei quartetti di Luigi Cherubini. L'incisione dei quartetti di Gian Francesco Malipiero ha ricevuto il Premio della Critica italiana come miglior disco cameristico, e il CD «Ritornello» con musiche di Curt Cacioppo è stato candidato ai Grammy Award.",
		'exc' => "Quartetto d'archi veneziano, dal 2017 in residenza alla Fondazione Giorgio Cini, erede delle scuole del Quartetto Italiano e del Quartetto Végh.",
		'img' => 'https://www.teatrocomunalemodena.it/wp-content/uploads/2024/07/Quartetto-di-Venezia-internet.jpg',
		'src' => 'teatrocomunalemodena.it',
	),
	7155 => array(
		'bio' => "Andrea Vio è il primo violino del Quartetto di Venezia, con cui suona in Italia e all'estero e ha inciso circa venti dischi per etichette come Decca e Naxos. $quartetto",
		'exc' => "Primo violino del Quartetto di Venezia.",
	),
	7156 => array(
		'bio' => "Alberto Battiston è il secondo violino del Quartetto di Venezia, con cui suona in Italia e all'estero e ha inciso circa venti dischi per etichette come Decca e Naxos. $quartetto",
		'exc' => "Secondo violino del Quartetto di Venezia.",
	),
	7157 => array(
		'bio' => "Mario Paladin è la viola del Quartetto di Venezia, con cui suona in Italia e all'estero e ha inciso circa venti dischi per etichette come Decca e Naxos. $quartetto",
		'exc' => "Viola del Quartetto di Venezia.",
	),
	7158 => array(
		'bio' => "Angelo Zanin è il violoncello del Quartetto di Venezia, con cui suona in Italia e all'estero e ha inciso circa venti dischi per etichette come Decca e Naxos. $quartetto",
		'exc' => "Violoncello del Quartetto di Venezia.",
	),
	7193 => array(
		'bio' => "Il Balkalà Trio riunisce Francesco Socal (clarinetti e sassofoni), Giulio Gavardi (chitarra e strumenti a corda) e Rita Brancato (batteria e percussioni). Il repertorio attinge alla musica klezmer, ai Balcani e alle tradizioni popolari del Mediterraneo.\n\nOltre ai concerti, il trio tiene laboratori di musica klezmer e popolare, come quello organizzato con l'Associazione Musikdrama insieme alla cantante Lavinia Mancusi, che porta nel progetto la tradizione musicale del Centro e Sud Italia.",
		'exc' => "Trio di musica klezmer e popolare con Francesco Socal, Giulio Gavardi e Rita Brancato.",
		'img' => 'https://musikdrama.it/wp-content/uploads/2025/03/1-1-1024x589.jpg',
		'src' => 'musikdrama.it',
	),
	7195 => array(
		'bio' => "Giulio Gavardi si è diplomato in chitarra classica al Conservatorio di Ferrara nel 2004, suonando nello stesso tempo in gruppi rock e folk. La passione per i viaggi e per le storie delle persone lo ha portato verso le musiche del mondo e le tradizioni popolari.\n\nHa fondato o fa parte di numerosi progetti: musica balcanica e dell'Europa orientale, brasiliana e latinoamericana, etno-jazz e mediterranea, manouche, fado, swing e canzone italiana, oltre a lavori di musica originale. Accanto alla chitarra suona saz turco, chitarra fretless, oud, bouzouki, ukulele, mandolino e sassofoni tenore e soprano.\n\nSi esibisce regolarmente in festival in Italia e all'estero, tra cui GitannekesFoor in Belgio, Mera Festival in Romania e Folkest.",
		'exc' => "Chitarrista e polistrumentista, dalle musiche dei Balcani al fado e al manouche; diplomato al Conservatorio di Ferrara.",
		'web' => 'https://www.giuliogavardi.com/',
		'img' => 'https://www.giuliogavardi.com/_astro/Singin_Woods_Giulio_solo.C60wKKRA_D9T7S.jpg',
		'src' => 'giuliogavardi.com',
	),
	7160 => array(
		'bio' => "Il Duo Éclat unisce il mandolino di Camilla Finardi e l'organo di Viviane Loriaut-Damiani, un abbinamento raro che mette in dialogo le corde pizzicate con il timbro degli organi storici.\n\nIl repertorio del duo va dalle pagine barocche di Uccellini, Corelli, Vivaldi e Bach al classicismo di Beethoven, fino al mandolinismo dell'Ottocento, con trascrizioni e programmi pensati per le chiese e gli strumenti che li ospitano.",
		'exc' => "Duo di mandolino e organo storico con Camilla Finardi e Viviane Loriaut-Damiani.",
	),
	7162 => array(
		'bio' => "Viviane Loriaut-Damiani ha studiato pianoforte e organo al Conservatorio di Marsiglia con Pierre Barbizet e Marie-Louise Jaquet-Langlais, perfezionandosi poi con Guy Bovet, Pierre Perdigon, Lionel Rogg e Michel Chapuis. È stata premiata ai concorsi internazionali di Wiesbaden (1979), Nimega (1980) e Toledo (1981).\n\nÈ stata titolare degli organi di Saint-Vincent-de-Paul a Marsiglia, di Aubenas e dell'organo storico di Cervione, e dell'organo Quoirin della cattedrale di Évreux. Ha insegnato organo nella sede di Bastia della Scuola nazionale di musica della Corsica e musica da camera al Conservatorio a rayonnement régional di Parigi. Dal 2020 vive in Corsica, dove guida l'associazione «Voci e Organu in Cervioni».\n\nHa suonato in recital in Francia e all'estero e come solista con le orchestre di Cannes, del Capitole di Tolosa e di Avignone. Tra le incisioni, «Les Grands Vénitiens» con l'ensemble Arabesco Stravagante, musiche di Rameau, di autori iberici e italiani dell'Ottocento, e i Sei quintetti con organo obbligato di Padre Antonio Soler.",
		'exc' => "Organista francese, allieva di Marie-Louise Jaquet-Langlais e Lionel Rogg; vive in Corsica, dove guida l'associazione «Voci e Organu in Cervioni».",
	),
	7258 => array(
		'bio' => "Francesco Erle si è diplomato in pianoforte con E. Mabilia e G. Gorini e in composizione, con lode, con Wolfango Dalla Vecchia e B. Coltro; ha studiato clavicembalo e basso continuo con B. Sachs. Insegna al Conservatorio di Venezia.\n\nDirige la Schola San Rocco di Vicenza, con cui da oltre quindici anni collabora con Sir András Schiff e la Cappella Andrea Barca per il festival al Teatro Olimpico. Studioso del repertorio veneziano, ha diretto prime esecuzioni moderne di opere di Legrenzi, Rovetta e Albinoni, quest'ultima per il Teatro La Fenice, oltre a musiche di Monteverdi, Lotti e Gluck. Nell'aprile 2026 ha diretto al Teatro Olimpico la prima esecuzione in tempi moderni di «Berenice vendicativa» di Domenico Freschi, di cui ha curato anche la revisione.\n\nHa inciso per Naxos, Brilliant, Tactus e Soul Note e ha composto musica da camera, per orchestra, per coro e per il teatro.",
		'exc' => "Direttore, clavicembalista e compositore, guida la Schola San Rocco di Vicenza; insegna al Conservatorio di Venezia.",
		'img' => 'https://www.veveglass.com/wp-content/uploads/2025/08/Francesco-Erle-and-Schola-San-Rocco.jpg',
		'src' => 'veveglass.com',
	),
	7257 => array(
		'bio' => "Roberto Cuppone, nato nel 1955, è autore, attore, regista e studioso di teatro. Come attore ha vinto nel 1981 il Premio Goldoni per la maschera di Brighella; come autore ha scritto una cinquantina di testi andati in scena.\n\nÈ tra i maggiori studiosi della Commedia dell'Arte, a cui ha dedicato saggi come «L'invenzione della Commedia dell'Arte» (1998), «CDA, sogno romantico» (2000), «Alessandro Fersen e la Commedia dell'Arte» (2009) e «Vito Pandolfi e la Commedia dell'Arte» (2014). Dal 2003 è direttore artistico del Laboratorio Olimpico al Teatro Olimpico di Vicenza ed è accademico olimpico.\n\nHa insegnato nelle università di Venezia, Trento, Torino e Genova, dove ha rifondato il teatro universitario «Il Falcone», e insegna all'Accademia teatrale «Carlo Goldoni» del Teatro Stabile del Veneto. Nel 2026 ha firmato la regia di «Berenice vendicativa» di Domenico Freschi al Teatro Olimpico.",
		'exc' => "Autore, attore e regista, studioso della Commedia dell'Arte e direttore artistico del Laboratorio Olimpico di Vicenza.",
	),
	7141 => array(
		'bio' => "Nato nel 1958 in provincia di Venezia, Ruggero Livieri ha studiato pianoforte e organo al Conservatorio di Padova con Amedeo Boccardo e Rino Rizzato, diplomandosi in Organo e composizione organistica nel 1981 con il massimo dei voti. Nel 1990 ha ottenuto il Prix de Virtuosité al Conservatorio di Ginevra nella classe di Lionel Rogg.\n\nDal 1978 suona come solista in festival in Italia, Francia, Austria, Germania, Danimarca e Norvegia, e ha vinto concorsi organistici a Roma e a Noale. Ha inciso per Phoenix e nel 2014 ha pubblicato il CD «Bach e i prebachiani».\n\nÈ docente di Organo e composizione organistica in conservatorio ed è organista titolare e direttore artistico della Cappella Universitaria del Collegio Don Nicola Mazza di Padova, dove ha registrato un DVD sull'organo Zanin.",
		'exc' => "Organista veneziano, Prix de Virtuosité a Ginevra con Lionel Rogg, organista della Cappella Universitaria del Collegio Don Mazza di Padova.",
	),
	7209 => array(
		'bio' => "Alice Bolla, soprano nata a Verona, è specializzata nel repertorio vocale del Seicento e del Settecento, che esegue in particolare insieme all'organo e agli strumenti storici.",
		'exc' => "Soprano veronese specializzata nel repertorio del Seicento e del Settecento.",
	),
	7275 => array(
		'bio' => "Marta Frigo dirige il Gruppo Vocale Gocce d'Armonia di Marostica, coro misto di dodici voci nato nel 2008. Con il gruppo ha vinto nel 2019 il primo premio «Fascia Oro» al Concorso «Franchino Gaffurio», ricevendo anche il premio «Monsignor Alfredo Bravi» per la direzione, e ha preso parte ai «Vespri a San Vitale» del Ravenna Festival.",
		'exc' => "Direttrice del Gruppo Vocale Gocce d'Armonia di Marostica.",
	),
);

// Interpreti di «Berenice vendicativa» (Teatro Olimpico, aprile 2026).
$berenice = "nella prima esecuzione in tempi moderni di «Berenice vendicativa» di Domenico Freschi, presentata al Teatro Olimpico di Vicenza nell'aprile 2026 con la direzione di Francesco Erle e la regia di Roberto Cuppone.";
foreach ( array(
	7259 => array( 'soprano', 'Berenice' ),
	7260 => array( 'mezzosoprano', 'Farnace' ),
	7261 => array( 'soprano', 'Nicomede' ),
	7262 => array( 'mezzosoprano', 'Creonte' ),
	7263 => array( 'soprano', 'Celinda' ),
	7264 => array( 'mezzosoprano', 'Osmano' ),
	7265 => array( 'soprano', 'Alceste' ),
) as $id => $v ) {
	$artisti[ $id ] = array(
		'bio' => ucfirst( $v[0] ) . ", ha interpretato il ruolo di " . $v[1] . ' ' . $berenice,
		'exc' => ucfirst( $v[0] ) . ", " . $v[1] . " in «Berenice vendicativa» di Domenico Freschi.",
	);
}

// Doppione della Schola Cantorum: stessa biografia e foto della scheda già completa.
$schola = get_post( 7225 );
if ( $schola ) {
	$artisti[7233] = array( 'bio' => $schola->post_content, 'exc' => $schola->post_excerpt, 'thumb' => get_post_thumbnail_id( 7225 ) );
}

foreach ( $artisti as $id => $a ) {
	$p = get_post( $id );
	if ( ! $p || 'ac_artista' !== $p->post_type ) { echo "$id: non trovato\n"; continue; }
	$fatto = array();
	$upd   = array( 'ID' => $id );
	if ( '' === trim( wp_strip_all_tags( $p->post_content ) ) && ! empty( $a['bio'] ) ) { $upd['post_content'] = $a['bio']; $fatto[] = 'biografia'; }
	if ( '' === trim( $p->post_excerpt ) && ! empty( $a['exc'] ) ) { $upd['post_excerpt'] = $a['exc']; $fatto[] = 'riassunto'; }
	if ( count( $upd ) > 1 ) wp_update_post( wp_slash( $upd ) );
	if ( ! empty( $a['web'] ) && ! get_post_meta( $id, '_ac_website', true ) ) { update_post_meta( $id, '_ac_website', esc_url_raw( $a['web'] ) ); $fatto[] = 'sito'; }
	if ( ! has_post_thumbnail( $id ) ) {
		if ( ! empty( $a['thumb'] ) ) {
			set_post_thumbnail( $id, (int) $a['thumb'] ); $fatto[] = 'foto';
		} elseif ( ! empty( $a['img'] ) ) {
			$att = media_sideload_image( $a['img'], $id, $p->post_title . ' (foto: ' . $a['src'] . ')', 'id' );
			if ( is_wp_error( $att ) ) $fatto[] = 'FOTO NON SCARICATA: ' . $att->get_error_message();
			else { set_post_thumbnail( $id, $att ); update_post_meta( $att, '_wp_attachment_image_alt', $p->post_title ); $fatto[] = 'foto'; }
		}
	}
	echo $id, ' ', $p->post_title, ': ', $fatto ? implode( ', ', $fatto ) : 'già completo', "\n";
}
