"""Genera le pagine (content/pages/*.html) e i pattern del tema (pattern-*.html).

Uso:  python3 tools/build_pages.py
Le immagini e i PDF usano percorsi relativi (/wp-content/...), così funzionano
sia sullo staging sia sul sito vivo.
"""
import os
import sys

sys.path.insert(0, os.path.dirname(__file__))
from blocks import *  # noqa: E402,F401,F403

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PAGES = os.path.join(ROOT, "content", "pages")
THEME = os.path.join(ROOT, "themes", "asolomusica")

BOXOL = "https://www.boxol.it/AsoloMusica/it"
MAIL = '<a href="mailto:info@asolomusica.com">info@asolomusica.com</a>'


def concert(when, title, who, prog=""):
    return group(p(when, "eyebrow dark"), h(title, 3), p(who), *([p(prog, "am-note")] if prog else []), cls="am-card am-concert")


pages = {}

# ------------------------------------------------------------------ Art Bonus
pages["art-bonus"] = doc(
    intro("Art Bonus · erogazioni liberali",
          "Sostieni la musica dal vivo e recupera il 65% della tua donazione",
          "Con Art Bonus lo Stato ti restituisce il 65% di quanto doni ad Asolo Musica sotto forma di credito d'imposta. Un gesto concreto per la musica da camera in Veneto, che a te costa poco più di un terzo.",
          [button("Come donare", "#come-donare"), button("Scrivici", "mailto:info@asolomusica.com", outline=True)],
          "/wp-content/uploads/2022/12/logo-artbonus3.jpg", "Art Bonus"),
    section(h("Come funziona"),
            p("Art Bonus premia chi sostiene la cultura e lo spettacolo: cittadini, imprese e fondazioni ricevono un credito d'imposta pari al 65% della donazione, ripartito in tre quote annuali di pari importo."),
            stats([("65%", "di credito d'imposta sulla donazione"), ("3", "quote annuali di pari importo"), ("Per tutti", "cittadini, imprese e fondazioni")]),
            h("Quanto ti costa davvero", 3),
            table(["Donazione", "Risparmio fiscale", "Costo effettivo"],
                  [["50 €", "32,50 €", "17,50 €"], ["100 €", "65 €", "35 €"], ["250 €", "162,50 €", "87,50 €"], ["500 €", "325 €", "175 €"]]),
            p("Il credito spetta fino al 15% del reddito imponibile per persone fisiche ed enti non commerciali (lavoratori dipendenti, pensionati, professionisti) e fino al 5 per mille dei ricavi annui per le imprese.", "am-note")),
    section(h("Cosa sostieni con la tua donazione"),
            p("Oltre alla stagione concertistica, il tuo contributo finanzia quattro progetti che portano la musica dove di solito non arriva."),
            cards([("01", "Il biglietto sospeso", "Biglietti gratuiti per persone e famiglie che altrimenti non potrebbero permettersi un concerto, perché la musica dal vivo sia davvero di tutti."),
                   ("02", "Musica senza barriere", "Progetti musicali inclusivi che coinvolgono persone con disabilità e permettono loro di condividere l'esperienza artistica accanto a musicisti professionisti."),
                   ("03", "La musica viene da te", "Concerti dal vivo nelle residenze per anziani, nei centri diurni e nei luoghi di cura, con programmi pensati per ogni pubblico."),
                   ("04", "La musica entra a scuola", "Lezioni-concerto nelle scuole per far scoprire a bambini e ragazzi gli strumenti e l'emozione della musica dal vivo.")])),
    group(p("Come donare", "eyebrow"), h("Con un bonifico bancario", anchor="come-donare"),
          p("Intestato a<br><strong>ASOLO MUSICA – ASSOCIAZIONE AMICI DELLA MUSICA</strong>"),
          p("IBAN"), p("IT61N0874912001000000770297", "am-iban"),
          p("Causale<br><strong>Art Bonus – Asolo Musica – codice fiscale o partita IVA del mecenate – Sostegno attività 2026</strong>"),
          cls="am-section am-dark"),
    section(h("Come ottieni il credito d'imposta"),
            lst([f"Dopo il bonifico, invia la contabile a {MAIL} indicando nome e cognome o ragione sociale, indirizzo e-mail e se acconsenti a comparire nell'elenco pubblico dei mecenati Art Bonus.",
                 'In alternativa, scarica l\'autocertificazione dal <a href="https://artbonus.gov.it/verifica-mecenate.html" target="_blank" rel="noreferrer noopener">portale ufficiale Art Bonus</a>.',
                 "Nella dichiarazione dei redditi presenta la ricevuta o l'autocertificazione insieme alla contabile del bonifico."], ordered=True, cls="am-steps")),
    contact_box("Hai domande?", "Siamo a disposizione per aiutarti con la donazione e con i documenti per il credito d'imposta."),
)

# ------------------------------------------------------------------ Chi siamo
pages["chi-siamo"] = doc(
    intro("Associazione Amici della Musica · dal 1976",
          "Asolo Musica · Veneto Musica",
          "Da quasi cinquant'anni portiamo la grande musica da camera nei luoghi più belli del Veneto, con oltre 150 concerti ogni anno.",
          [button("Calendario dei concerti", "/calendario/"), button("Sostienici", "/art-bonus/", outline=True)]),
    img("/wp-content/uploads/2017/08/asolo2b.jpg", "Asolo", "am-wide-photo"),
    section(h("La nostra storia"),
            p("L'Associazione Amici della Musica nasce nel maggio 1976 e dal dicembre 1985 ha personalità giuridica di diritto privato. È un ente senza scopo di lucro, sostenuto dalla Regione del Veneto, dal Ministero della Cultura e da enti pubblici e privati, e opera su tutto il territorio regionale."),
            p("Il suo scopo è promuovere e diffondere la cultura musicale: concerti, conferenze, seminari, tavole rotonde, concorsi, corsi di perfezionamento, rassegne e festival."),
            p("Asolo Musica è anche uno strumento con cui la Regione valorizza un territorio di grande pregio culturale, storico e paesaggistico: dalle stagioni concertistiche in tante città venete fino a progetti di respiro nazionale e internazionale. Ogni anno dà spazio ai giovani musicisti del Veneto, ai vincitori dei principali concorsi e ai complessi da camera che hanno appena iniziato la loro carriera."),
            stats([("1976", "l'anno di fondazione"), ("150+", "concerti ogni anno"), ("XLVIII", "edizioni degli Incontri Asolani")])),
    section(h("I nostri progetti"),
            cards([("Asolo", "Incontri Asolani", 'Festival internazionale di musica da camera nella Chiesa di San Gottardo. Sul suo palco sono passati Mstislav Rostropovich, Yo-Yo Ma, Anne-Sophie Mutter, Gidon Kremer, Krystian Zimerman, Ian Bostridge, Mario Brunello e molti altri. <a href="/incontri-asolani-2026/">Scopri il festival</a>'),
                   ("Venezia", "Lo Squero", 'La stagione di musica da camera nell\'Auditorium Lo Squero della Fondazione Giorgio Cini, sull\'Isola di San Giorgio Maggiore. <a href="/lo-squero/">Scopri la stagione</a>'),
                   ("Veneto", "Cantantibus Organis", "Un itinerario tra le chiese delle province di Treviso, Belluno, Vicenza, Rovigo e Venezia per valorizzare gli organi meccanici del Settecento, dell'Ottocento e del Novecento."),
                   ("Treviso", "Festival Organistico Internazionale", 'Il festival "Città di Treviso e della Marca Trevigiana", che ospita i più grandi organisti della scena internazionale. <a href="https://www.festivalorganistico.com/" target="_blank" rel="noreferrer noopener">Visita il sito</a>')])),
    section(h("Organigramma"),
            people([("Presidente", "Maurizio Jacobi"), ("Presidente onorario", "Bruno Giuranna"), ("Direttore artistico", "Federico Pupo"),
                    ("Direzione e segreteria artistica", "Claudio Sartorato"), ("Organizzazione", "Gianfranco Spigolon Meneguzzo"),
                    ("Segreteria amministrativa", "Anna Lydia Dalla Rosa, Greta Dalla Valle, Giovanna Moscatelli"), ("Ufficio produzione", "Cinzia Puglisi"),
                    ("Consulente amministrativo", "Stefano Fibbia"),
                    ("Consiglio di amministrazione", "Maria Bortoletto, Maurizio Castro, Maurizio Jacobi (presidente), Francesco Pedoja, Michele Pedoja, Giorgio Pellegrino"),
                    ("Sindaco unico", "Monica Berna")])),
    group(h("Asolo Musica · Associazione Amici della Musica", 3),
          p("Via E. Fermi 14/E4 · 31011 Asolo (TV)<br>Codice fiscale 83004510265 · Partita IVA 00693830267"),
          p(f'Tel. <a href="tel:+390423950150">0423 950150</a> · {MAIL}'),
          cls="am-section am-card"),
)

# ------------------------------------------------------------------ Lo Squero
pages["lo-squero"] = doc(
    intro("Venezia · Isola di San Giorgio Maggiore",
          "Stagione concerti 2026",
          "Dal 14 marzo al 12 dicembre, la musica da camera nell'Auditorium Lo Squero della Fondazione Giorgio Cini, affacciato sulla laguna. Tutti i concerti iniziano alle 16:30.",
          [button("Acquista i biglietti", "https://www.boxol.it/auditoriumlosquero", blank=True),
           button("Programma (PDF)", "/wp-content/uploads/programmi/Calendario_Squero2026.pdf", outline=True, blank=True),
           button("Locandina (PDF)", "/wp-content/uploads/2026/01/A5_SQUERO_2026.pdf", outline=True, blank=True)],
          "/wp-content/uploads/2026/01/auditorium-lo-squero-2026.jpg", "Auditorium Lo Squero"),
    section(h("Prossimi concerti"),
            shortcode('[concerti luogo="auditorium-lo-squero" vista="elenco" filtri="no" selettore="no" vuoto="La stagione 2026 si è conclusa: il calendario della prossima stagione sarà pubblicato a breve."]')),
    section(h("Biglietti"),
            prices([("30 €", "Intero"), ("25 €", "Ridotto gruppi (minimo 10 persone)"), ("10 €", "Under 26 e studenti di conservatorio")]),
            buttons(button("Prevendite online", "https://www.boxol.it/auditoriumlosquero", blank=True))),
    contact_box("Per informazioni", "Asolo Musica risponde a tutte le domande su programma e biglietti."),
)

# ------------------------------------------------------------------ Trasparenza
U = "/wp-content/uploads"
pages["trasparenza-2-2"] = doc(
    intro("Amministrazione trasparente", "Contributi, organi e documenti",
          "Pubblichiamo i contributi pubblici e le erogazioni liberali ricevute, gli organi dell'associazione e i documenti previsti dalla legge."),
    section(h("Contributi percepiti nel 2026"),
            h("Regione del Veneto", 3),
            table(["Data", "Importo", "Causale"], [["30.01.2026", "€ 16.400,00", "Saldo contributo 2025 L.R. 49"], ["11.02.2026", "€ 30.000,00", "Saldo contributo 2026 L.R. 17"], ["25.02.2026", "€ 20.000,00", "Saldo Accordo di programma"]], cls="am-money"),
            h("Ministero della Cultura (MiC)", 3),
            table(["Data", "Importo", "Causale"], [["13.03.2026", "€ 16.935,11", "Saldo sovvenzione 2025 Progetto Speciale"], ["18.06.2026", "€ 20.300,68", "Saldo sovvenzione 2025 Prime Istanze \"Festival\""], ["14.07.2026", "€ 116.240,70", "Saldo sovvenzione 2025"], ["28.07.2026", "€ 178.238,80", "Acconto sovvenzione 2026"]], cls="am-money"),
            h("Camera di Commercio", 3),
            table(["Data", "Importo", "Causale"], [["02.03.2026", "€ 8.487,08", "Saldo Bando progetti e iniziative intersettoriali 2025"]], cls="am-money"),
            h("Art Bonus · erogazioni a sostegno dell'attività", 3),
            table(["Data", "Importo", "Ente erogatore"], [
                ["20.04.2026", "€ 8.000,00", "Massignani &amp; C. srl"], ["29.05.2026", "€ 29.500,00", "Hausbrandt Trieste 1892 S.p.A."],
                ["17.06.2026", "€ 1.000,00", "Mecenate anonimo"], ["17.06.2026", "€ 1.000,00", "Innocente Pivetta"],
                ["04.08.2026", "€ 1.000,00", "Experta Audit s.r.l."], ["09.09.2026", "€ 2.000,00", "F.lli Campagnolo S.p.A."],
                ["14.09.2026", "€ 500,00", "LAC S.p.A."], ["06.10.2026", "€ 250,00", "Impresa Tasca s.r.l."],
                ["07.10.2026", "€ 1.000,00", "Acqua Risolta s.r.l."], ["08.10.2026", "€ 800,00", "Studio Scalco"],
                ["12.10.2026", "€ 500,00", "Microbas"], ["15.10.2026", "€ 10.000,00", "Moncler S.p.A."],
                ["21.10.2026", "€ 5.000,00", "Luxottica s.r.l."], ["23.10.2026", "€ 500,00", "Maroso Costruzioni – Maroso Ivo Enzo s.r.l."],
                ["02.11.2026", "€ 300,00", "Legor Group S.p.A."]], cls="am-money")),
    section(h("Organi istituzionali"),
            p("Il Consiglio di amministrazione e il Collegio dei revisori sono stati eletti dall'Assemblea dei soci il 24/07/2023 e restano in carica per tre esercizi. Presidente, consiglieri e revisori svolgono il loro incarico a titolo gratuito."),
            p("Ai sensi dell'art. 9 della legge 7 ottobre 2013, n. 112, pubblichiamo le informazioni sui titolari di incarichi amministrativi di vertice, di incarichi dirigenziali e di collaborazione o consulenza.", "am-note")),
    section(h("Statuto e curricula"),
            cols(col(h("Statuto", 3), docs([("Statuto di Asolo Musica", f"{U}/filedownload/Statuto-Asolo-Musica.pdf")])),
                 col(h("Curricula", 3), docs([(f"CV {n}", f"{U}/filedownload/{f}") for n, f in [
                     ("Monica Berna", "CV-Berna.pdf"), ("Maria Bortoletto", "CV-Bortoletto.pdf"), ("Maurizio Castro", "CV-Castro.pdf"),
                     ("Vincenzo De Vivo", "CV-DeVivo.pdf"), ("Stefano Fibbia", "CV-Fibbia.pdf"), ("Maurizio Jacobi", "CV-Jacobi.pdf"),
                     ("Francesco Pedoja", "CV-Francesco-Pedoja.pdf"), ("Michele Pedoja", "CV-Pedoja.pdf"), ("Giorgio Pellegrino", "CV-Pellegrino.pdf"),
                     ("Federico Pupo", "CV-Pupo.pdf")]])))),
    section(h("Contributi degli anni precedenti"),
            docs([("2025", f"{U}/filedownload/Contributi-percepiti-nel-2025.pdf"), ("2024", f"{U}/filedownload/Contributi-percepiti-nel-2024.pdf"),
                  ("2023", f"{U}/filedownload/Contributi-percepiti-nel-2023.pdf"), ("2022", f"{U}/2024/02/Contributi-percepiti-nel-2022-.pdf"),
                  ("2021", f"{U}/2024/02/Contributi-percepiti-nel-2021.pdf"), ("2020", f"{U}/2024/02/Contributi-percepiti-nel-2020.pdf"),
                  ("2019", f"{U}/2024/02/Contributi-percepiti-nel-2019.pdf")])),
)

# ------------------------------------------------------------------ Incontri Asolani 2026
pages["incontri-asolani-2026"] = doc(
    intro("Asolo · 4–16 settembre 2026",
          "XLVIII Festival Internazionale di Musica da Camera",
          "Dal 4 al 16 settembre ad Asolo, nella Chiesa di San Gottardo e al Teatro Duse. Tutti i concerti iniziano alle 21:00.",
          [button("Acquista i biglietti", BOXOL, blank=True),
           button("Programma (PDF)", "/wp-content/uploads/programmi/CALENDARIO_INCONTRI_26.pdf", outline=True, blank=True),
           button("Locandina (PDF)", "/wp-content/uploads/2026/07/OK_Esec_manifesto_INCONTRI_2026.pdf", outline=True, blank=True)],
          "/wp-content/uploads/2026/07/festival26.png", "Incontri Asolani 2026"),
    section(h("Il programma"),
            concert("Venerdì 4 settembre · ore 21:00 · Chiesa di San Gottardo", "Beethoven 199",
                    "Quartetto di Venezia: Andrea Vio e Alberto Battiston, violini · Mario Paladin, viola · Angelo Zanin, violoncello",
                    "L. van Beethoven: Quartetto n. 8 in mi minore op. 59 n. 2 «Razumovsky» · Quartetto n. 15 in la minore op. 132"),
            concert("Martedì 8 settembre · ore 21:00 · Chiesa di San Gottardo", "Beethoven 199 · Le sinfonie per violino e pianoforte",
                    "Mauro Loguercio, violino · Emanuela Piemonti, pianoforte",
                    "Trascrizioni di Hans Sitt: Sinfonia n. 2 in re maggiore op. 36 · Sinfonia n. 5 in do minore op. 67"),
            concert("Giovedì 10 settembre · ore 21:00 · Chiesa di San Gottardo", "L'affare Vivaldi",
                    "Ensemble Modo Antiquo · Federico Maria Sardelli, direzione e voce narrante"),
            concert("Lunedì 14 settembre · ore 21:00 · Chiesa di San Gottardo", "Beethoven 199 · Le sinfonie a otto mani",
                    "Giampaolo Stuani, Loris Bonetti, Volha Karmyzava, Yi Ling Wu (Sinfonia n. 2) · Davide Cabassi, Ilaria Cavalleri, Giorgia Muscarà, Diego Petrella (Sinfonia n. 3 «Eroica»)",
                    "Trascrizioni di Theodor Kirchner per due pianoforti a otto mani"),
            concert("Mercoledì 16 settembre · ore 21:00 · Teatro Duse", "Mario Brunello",
                    "Mario Brunello, violoncello, violoncello piccolo e nastro magnetico",
                    "Musiche di J. Cage, J.S. Bach, Ciach, V. Silvestrov, E. Morricone, M. Weinberg")),
    section(h("Biglietti"),
            prices([("25 €", "Intero"), ("20 €", "Ridotto under 25 e over 65")]),
            buttons(button("Acquista i biglietti", BOXOL, blank=True), button("Come arrivare ad Asolo", "https://www.asolo.it/come-arrivare/", outline=True, blank=True))),
    contact_box("Prevendite e prenotazioni", "Per biglietti, prenotazioni e informazioni sul festival scrivici o chiamaci."),
)

# ------------------------------------------------------------------ Privacy (bozza aggiornata, vedi tools/legal.py)
import legal  # noqa: E402
pages["privacy"] = legal.privacy()
pages["privacy-form-newsletter"] = legal.newsletter()
pages["privacy-form-contatti"] = legal.contatti()

# ------------------------------------------------------------------ Contatti
MAPPA_SEDE = "https://maps.google.com/maps?q=" + "Asolo%20Musica%2C%20Via%20Enrico%20Fermi%2014%2C%2031011%20Asolo%20TV" + "&output=embed"
pages["contatti"] = doc(
    intro("Asolo Musica · Veneto Musica", "Scrivici o chiamaci",
          "Per informazioni su concerti, biglietti, rassegne e attività dell'associazione siamo a tua disposizione."),
    cols(
        col(group(p("Sede", "am-role"), p("Associazione Amici della Musica<br>Via Enrico Fermi 14/E4<br>31011 Asolo (TV)", "am-name"), cls="am-person"),
            group(p("Telefono", "am-role"), p('<a href="tel:+390423950150">+39 0423 950150</a>', "am-name"), cls="am-person"),
            group(p("Fax", "am-role"), p("+39 0423 529890", "am-name"), cls="am-person"),
            group(p("E-mail", "am-role"), p(f'{MAIL}', "am-name"), cls="am-person"),
            group(p("PEC", "am-role"), p('<a href="mailto:asolomusica@legalmail.it">asolomusica@legalmail.it</a>', "am-name"), cls="am-person"),
            buttons(button("Biglietteria online", BOXOL, blank=True), button("Calendario", "/calendario/", outline=True)),
            width="40%", cls="am-contact-info"),
        col(group(h("Scrivici un messaggio", 3),
                  shortcode('[contact-form-7 id="2340" title="Contatti"]'),
                  p('Informativa Privacy art. 13 GDPR 2016/679: i Vostri dati personali saranno trattati in formato cartaceo ed elettronico solo per le finalità relative all\'invio delle informazioni richieste. I Vostri dati non saranno oggetto di alcuna comunicazione o diffusione. In qualsiasi momento potrete esercitare i diritti previsti dagli artt. 15, 16, 17, 18, 20, 21 del Regolamento. Per prendere visione dell\'informativa privacy completa <a href="/privacy-form-contatti/">cliccare qui</a>.', "am-note"),
                  cls="am-card am-form-card"),
            width="60%"),
        cls="am-contact"),
    section(h("Dove siamo", 3),
            html(f'<div class="am-map"><iframe title="Mappa: Asolo Musica, Via Enrico Fermi 14/E4, Asolo" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="{MAPPA_SEDE}"></iframe></div>'),
            p('<a href="https://www.google.com/maps/search/?api=1&amp;query=Asolo%20Musica%2C%20Via%20Enrico%20Fermi%2014%2C%2031011%20Asolo%20TV" target="_blank" rel="noreferrer noopener">Indicazioni stradali →</a>')),
)

# ------------------------------------------------------------------ Calendario
# Nessun contenuto: il modello "Calendario concerti" mostra tutti i concerti con i filtri.
pages["calendario"] = "<!-- am:template template-calendario.php -->\n"

# ------------------------------------------------------------------ Pattern del tema
# Pagina "Rassegne": la mappa è stata caricata nei Media da tools/crea-pagina-rassegne.php
pages["rassegne"] = doc(
    intro("Le nostre rassegne", "Un anno di musica, in tutto il Veneto",
          "Asolo Musica organizza ogni anno più di venti rassegne e festival: dalla musica da camera degli Incontri Asolani agli organi storici del Polesine e del Vicentino, dalla laguna di Venezia con Lo Squero alle valli dell'Agordino. Ogni rassegna ha il suo carattere, i suoi luoghi e la sua stagione: scegli quella che ti interessa e scopri il programma.",
          [button("Calendario dei concerti", "/calendario/"), button("Prossimi concerti", "#prossimi-concerti", outline=True)]),
    section(stats([("23", "rassegne e festival"), ("900+", "concerti dal 2017"), ("170+", "luoghi in tutto il Veneto")])),
    section(img("/wp-content/uploads/2026/12/mappa-rassegne.png", "Mappa del Veneto con le città delle rassegne di Asolo Musica", "am-map-rassegne")),
    section(h("Tutte le rassegne"), shortcode("[rassegne]")),
    section(h("I luoghi sulla mappa"), shortcode('[mappa_luoghi]')),
    section(h("Prossimi concerti", anchor="prossimi-concerti"),
            shortcode('[concerti vista="elenco" limite="6" filtri="no" selettore="no" vuoto="Il nuovo programma sarà pubblicato a breve."]'),
            buttons(button("Calendario completo", "/calendario/"))),
    section(shortcode('[calendario_ics testo="Aggiungi tutti i concerti al tuo calendario"]')),
)

patterns = {
    "apertura": intro("Occhiello", "Titolo della pagina", "Una frase introduttiva che spiega in breve di cosa parla la pagina.",
                      [button("Pulsante principale", "#"), button("Secondo pulsante", "#", outline=True)],
                      "/wp-content/uploads/2017/08/asolo2b.jpg", ""),
    "apertura-senza-immagine": intro("Occhiello", "Titolo della pagina", "Una frase introduttiva che spiega in breve di cosa parla la pagina.",
                                     [button("Pulsante principale", "#")]),
    "numeri": section(h("Titolo della sezione"), stats([("65%", "descrizione del primo numero"), ("150+", "descrizione del secondo"), ("1976", "descrizione del terzo")])),
    "schede": section(h("Titolo della sezione"), p("Testo introduttivo facoltativo."),
                      cards([("01", "Prima scheda", "Testo della scheda."), ("02", "Seconda scheda", "Testo della scheda."),
                             ("03", "Terza scheda", "Testo della scheda."), ("04", "Quarta scheda", "Testo della scheda.")])),
    "riquadro-scuro": group(p("Occhiello", "eyebrow"), h("Titolo del riquadro"), p("Testo del riquadro, per esempio i dati di un bonifico."),
                            p("IT00X0000000000000000000000", "am-iban"), cls="am-section am-dark"),
    "passaggi": section(h("Come fare"), lst(["Primo passaggio.", "Secondo passaggio.", "Terzo passaggio."], ordered=True, cls="am-steps")),
    "prezzi": section(h("Biglietti"), prices([("25 €", "Intero"), ("20 €", "Ridotto")]), buttons(button("Acquista i biglietti", BOXOL, blank=True))),
    "concerto-statico": section(h("Il programma"), concert("Venerdì 1 gennaio · ore 21:00 · Luogo", "Titolo del concerto", "Interpreti", "Programma")),
    "documenti": section(h("Documenti"), docs([("Primo documento (PDF)", "#"), ("Secondo documento (PDF)", "#")])),
    "tabella-importi": section(h("Contributi"), table(["Data", "Importo", "Causale"], [["01.01.2026", "€ 0,00", "Descrizione"]], cls="am-money")),
    "persone": section(h("Organigramma"), people([("Ruolo", "Nome e cognome"), ("Ruolo", "Nome e cognome")])),
    "contatti": contact_box(),
    "concerti-luogo": section(h("Prossimi concerti"), shortcode('[concerti luogo="SLUG-DEL-LUOGO" vista="elenco" filtri="no" selettore="no"]')),
    "concerti-rassegna": section(h("Prossimi concerti"), shortcode('[concerti rassegna="SLUG-DELLA-RASSEGNA" vista="griglia" filtri="no"]')),
    "prossimo-concerto": section(shortcode('[prossimo_concerto etichetta="Prossimo concerto" countdown="si"]')),
}

os.makedirs(PAGES, exist_ok=True)
for slug, html in pages.items():
    with open(os.path.join(PAGES, f"{slug}.html"), "w", encoding="utf-8") as f:
        f.write(html)
for slug, html in patterns.items():
    with open(os.path.join(THEME, f"pattern-{slug}.html"), "w", encoding="utf-8") as f:
        f.write(html)
print("Pagine:", ", ".join(pages), "\nPattern:", ", ".join(patterns))
