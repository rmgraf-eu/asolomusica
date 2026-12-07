"""Pagine privacy (bozza aggiornata a dicembre 2026).

Le parti nuove o modificate rispetto ai testi originali (content/source/) sono
evidenziate con la classe "am-new"; le indicazioni [da verificare] segnano dati
che deve confermare l'associazione. Prima della pubblicazione sul sito vivo:
far verificare i testi e togliere evidenziazioni e avviso (NEW=False).
"""
from blocks import p, h, group, lst, doc

NEW = True  # mostra evidenziazioni e avviso di bozza


def n(html):
    """Testo nuovo o modificato (evidenziato nella bozza)."""
    return f'<span class="am-new">{html}</span>' if NEW else html


def np(html, cls=""):
    return p(html, ((cls + " am-new-p") if NEW else cls).strip())


TITOLARE = ("<b>ASOLO MUSICA ASSOCIAZIONE AMICI DELLA MUSICA</b><br>"
            f"{n('Via')} Enrico Fermi 14/E4 – 31011 Asolo (TV)<br>"
            "P.IVA 00693830267 – C.F. 83004510265<br>"
            f"Contatto e-mail: info@asolomusica.com{n(' · PEC: asolomusica@legalmail.it · Tel. 0423 950150')}")

INTRO = [
    p("Desideriamo informarVi che il Regolamento UE 2016/679 disciplina il trattamento dei dati personali riferiti a persone fisiche. Ai sensi dal Regolamento indicato, tale trattamento sarà improntato ai principi di correttezza, liceità, trasparenza e tutela dei Vostri dati personali e dei Vostri diritti.", "am-lead"),
    p("Ai sensi dell’art. 13 del GDPR, pertanto, Le forniamo le seguenti informazioni:"),
]

DIRITTI = p("Relativamente ai dati medesimi, " + n("l'interessato") + " può esercitare i diritti previsti dagli artt. 15 (accesso), 16 (rettifica), 17 (cancellazione), 18 (limitazione), 20 (portabilità) e 21 (opposizione) del Regolamento." +
            n(" Ha inoltre il diritto di proporre reclamo al Garante per la protezione dei dati personali (www.garanteprivacy.it), ai sensi dell'art. 77 del Regolamento."))

REVOCA = p("Se desidera avere maggiori informazioni sul trattamento dei Suoi dati personali, ovvero esercitare i diritti di cui al precedente punto 8, o se desidera revocare il consenso al trattamento dei Suoi dati personali, può inviare una raccomandata A/R all'indirizzo indicato al punto 1" +
           n(" oppure una e-mail a info@asolomusica.com") + ".")


def notice():
    if not NEW:
        return []
    return [group(p("<strong>Bozza aggiornata – dicembre 2026.</strong> Le parti evidenziate sono nuove o modificate rispetto al testo precedente; le indicazioni tra parentesi quadre vanno confermate. Il testo va verificato da chi segue la privacy dell'associazione prima della pubblicazione."), cls="am-draft-note")]


def page(eyebrow, sections):
    out = notice() + [p(eyebrow, "eyebrow dark")] + INTRO
    for i, (title, blocks) in enumerate(sections, 1):
        out.append(h(f"{i}. {title}", 3))
        out.extend(blocks)
    out.append(p(n("Ultimo aggiornamento: dicembre 2026."), "am-note"))
    return doc(group(*out, cls="am-legal"))


def privacy():
    return page("Informativa ai sensi dell'articolo 13 Regolamento (UE) 2016/679", [
        ("Identità e dati di contatto del Titolare del Trattamento:", [p(TITOLARE)]),
        ("Finalità, base giuridica del trattamento cui sono destinati i dati.", [
            p("Il trattamento ha le seguenti finalità:"),
            lst([
                "a) Analisi delle visite aggregate dei siti ai fini statistici: i sistemi informatici e le procedure software preposte al funzionamento di questo sito web acquisiscono, nel corso del loro normale esercizio, alcuni dati personali la cui trasmissione è implicita nell'uso dei protocolli di comunicazione di Internet. Per i cookie di terze parti si precisa che la scrivente ha adottato gli strumenti che riducono il potere identificativo dei cookie e la terza parte non incrocia le informazioni raccolte con altre di cui dispone;",
                "b) Raccolta dati dei contatti al sito tramite form ai fini di gestire le richieste di informazioni in merito " + n("all'attività dell'Associazione, ai concerti e ai biglietti") + " (vedi pagina informativa per maggiori informazioni);",
                "c) Dati forniti volontariamente dall'utente: l'invio facoltativo, esplicito e volontario di posta elettronica agli indirizzi indicati su questo sito comporta la successiva acquisizione dell'indirizzo del mittente, necessario per rispondere alle richieste, nonché degli eventuali altri dati personali inseriti nella missiva.",
                "d) Newsletter: l'invio facoltativo, esplicito e volontario di vostri dati attraverso il form di registrazione alla newsletter comporta la successiva acquisizione dell'indirizzo del mittente, necessario per rispondere alle richieste (vedi pagina informativa per maggiori informazioni).",
                n("e) Lista d'attesa dei concerti: nome, e-mail, eventuale telefono, numero di posti e note forniti nel modulo della lista d'attesa sono usati solo per avvisare l'interessato se si liberano posti per quel concerto e vengono cancellati dopo il concerto [da verificare il periodo];"),
                n("f) Erogazioni liberali Art Bonus: i dati comunicati dai mecenati (nome o ragione sociale, e-mail, consenso alla pubblicazione) sono trattati per gli adempimenti previsti dalla normativa Art Bonus e, solo con il consenso dell'interessato, per la pubblicazione nell'elenco dei mecenati;"),
                n("g) Sicurezza del sito: indirizzo IP e dati tecnici delle visite possono essere registrati per proteggere il sito da accessi abusivi e attacchi informatici."),
            ]),
            np("Basi giuridiche: il consenso dell'interessato (newsletter, lista d'attesa, pubblicazione tra i mecenati, cookie non tecnici); l'esecuzione di misure richieste dall'interessato (risposta alle richieste di informazioni); l'adempimento di obblighi di legge (Art Bonus, obblighi fiscali); il legittimo interesse del Titolare alla sicurezza e al buon funzionamento del sito."),
        ]),
        ("Periodo di Conservazione dei dati", [p("I dati raccolti verranno conservati per un arco di tempo non superiore al conseguimento delle finalità per le quali sono trattati (“principio di limitazione della conservazione”, art.5, GDPR) o in base alle scadenze previste dalle norme di legge. La verifica sulla obsolescenza dei dati conservati in relazione alle finalità per cui sono stati raccolti viene effettuata periodicamente.")]),
        ("Modalità del trattamento", [p("Il trattamento sarà effettuato a mezzo: strumenti informatici e/o supporti cartacei.")]),
        ("Natura dei dati personali", [p("Costituiscono oggetto di trattamento i Suoi dati personali e i dati relativi alla navigazione.")]),
        ("Natura obbligatoria o facoltativa del conferimento", [p("A parte quanto specificato per i dati di navigazione ove il conferimento è obbligatorio, l'utente è libero di fornire i dati personali riportati nei moduli di richiesta o comunque indicati in contatti con l'Ufficio per sollecitare l'invio della newsletter, di materiale informativo o di altre comunicazioni. Il loro mancato conferimento può comportare l'impossibilità di ottenere quanto richiesto.")]),
        ("Ambito di comunicazione e diffusione dei dati", [
            p("I dati contenuti nel sito internet potranno essere oggetto di diffusione a fornitori esterni per la manutenzione e l'aggiornamento dei server e del sito stesso e dal provider del sito stesso. " +
              n("Alcuni servizi indicati al punto 10 sono forniti da società con sede fuori dall'Unione Europea (ad esempio Google): in questi casi il trasferimento avviene sulla base delle garanzie previste dal Regolamento, come le decisioni di adeguatezza della Commissione Europea (EU-US Data Privacy Framework) o le clausole contrattuali standard.")),
        ]),
        ("Diritti dell’interessato", [DIRITTI]),
        ("Revoca del consenso al trattamento ed esercizio dei diritti del Punto 8", [REVOCA]),
        (n("Cookie e servizi di terze parti"), [
            np("Il sito usa cookie tecnici, necessari al suo funzionamento, che non richiedono il consenso. Gli altri cookie e i contenuti di terze parti vengono attivati solo dopo il consenso espresso tramite il banner dei cookie, dove le preferenze si possono modificare in ogni momento."),
            np("Il sito si avvale dei seguenti servizi esterni, che possono ricevere l'indirizzo IP del visitatore e, in alcuni casi, impostare cookie:"),
            lst([
                n("<b>Google Maps</b> (Google Ireland Ltd.): mappe dei luoghi dei concerti incorporate nelle pagine;"),
                n("<b>Google Fonts</b> (Google Ireland Ltd.): caratteri tipografici del sito [valutare il caricamento dei caratteri dal server del sito, che evita l'invio dell'indirizzo IP a Google];"),
                n("<b>Brevo</b> (Sendinblue SAS, Francia): gestione degli iscritti e invio della newsletter, in qualità di responsabile del trattamento;"),
                n("<b>BoxOL</b>: vendita dei biglietti online, su un sito esterno con una propria informativa privacy;"),
                n("<b>Facebook e Instagram</b> (Meta Platforms Ireland Ltd.): solo collegamenti alle pagine dell'Associazione, senza contenuti incorporati;"),
                n("<b>Strumenti di statistica</b>: [da verificare: indicare lo strumento eventualmente in uso, ad esempio Google Analytics, e se i dati sono anonimizzati]."),
            ]),
        ]),
    ])


def newsletter():
    return page("Informativa ai sensi dell'articolo 13 Regolamento (UE) 2016/679 – Newsletter", [
        ("Identità e dati di contatto del Titolare del Trattamento:", [p(TITOLARE)]),
        ("Finalità, base giuridica del trattamento cui sono destinati i dati", [
            p("Il trattamento ha le seguenti finalità:"),
            lst(["a) Newsletter: i dati personali forniti dagli utenti attraverso la compilazione del FORM NEWSLETTER sono utilizzati al solo fine di inviare la newsletter e non saranno comunicati a terzi" + n(", fatta eccezione per il fornitore del servizio di invio indicato al punto 7") + "."]),
            np("La base giuridica del trattamento è il consenso dell'interessato, espresso con l'iscrizione e revocabile in ogni momento."),
        ]),
        ("Periodo di Conservazione dei dati", [p("I dati raccolti vengono trattati e raccolti per la registrazione alla newsletter " + n("e conservati") + " fino a richiesta di cancellazione da parte dell'interessato.")]),
        ("Modalità del trattamento", [p("Il trattamento sarà effettuato a mezzo: strumenti informatici e/o supporti cartacei.")]),
        ("Natura dei dati personali", [p("Costituiscono oggetto di trattamento i Suoi dati personali.")]),
        ("Natura obbligatoria o facoltativa del conferimento", [p(n("L'iscrizione alla newsletter è facoltativa. ") + "Il mancato conferimento dei dati necessari all’invio della newsletter " + n("(l'indirizzo e-mail)") + " comporta l'impossibilità di ottenere quanto richiesto.")]),
        ("Ambito di comunicazione e diffusione dei dati", [p("I dati non saranno diffusi al di fuori dell'UE. I dati saranno trattati da personale incaricato dell’Associazione. In caso di necessità, per attività legate alla manutenzione della parte tecnologica del sito, i dati connessi al servizio newsletter possono essere trattati da professionisti dell’Associazione che saranno nominati come responsabile del trattamento." +
                                                            n(" L'invio della newsletter è gestito tramite la piattaforma Brevo (Sendinblue SAS, Francia), nominata responsabile del trattamento."))]),
        ("Diritti dell’interessato", [DIRITTI]),
        ("Revoca del consenso al trattamento ed esercizio dei diritti del Punto 8", [
            REVOCA,
            p("Per non ricevere più la newsletter, è sufficiente " + n("cliccare sul link di cancellazione presente in fondo a ogni newsletter, oppure") + " inviare una e-mail con scritto “Cancellami” all’indirizzo " + n("info@asolomusica.com") + "."),
        ]),
    ])


def contatti():
    return page("Informativa ai sensi dell'articolo 13 Regolamento (UE) 2016/679 – Modulo contatti", [
        ("Identità e dati di contatto del Titolare del Trattamento:", [p(TITOLARE)]),
        ("Finalità, base giuridica del trattamento cui sono destinati i dati", [
            p("Il trattamento dei dati da lei forniti attraverso la compilazione del FORM CONTATTI ha le seguenti finalità:"),
            lst(["a) gestione delle richieste di informazioni in merito all’attività dell’Associazione;", "b) gestione di sue richieste ulteriori."]),
            np("La base giuridica è l'esecuzione di misure richieste dall'interessato (art. 6, par. 1, lett. b del Regolamento)."),
        ]),
        ("Periodo di Conservazione dei dati", [p("I dati raccolti vengono trattati e raccolti per la gestione della richiesta " + n("e conservati per il tempo necessario a rispondere, salvo diversa richiesta dell'interessato o obblighi di legge [da verificare un periodo massimo, ad esempio 24 mesi]") + ".")]),
        ("Modalità del trattamento", [p("Il trattamento sarà effettuato a mezzo: strumenti informatici e/o supporti cartacei.")]),
        ("Natura dei dati personali", [p("Costituiscono oggetto di trattamento i Suoi dati personali.")]),
        ("Natura obbligatoria o facoltativa del conferimento", [p("L'utente è libero di fornire i dati personali riportati nei moduli di richiesta. Il loro mancato conferimento può comportare l'impossibilità di ottenere quanto richiesto.")]),
        ("Ambito di comunicazione e diffusione dei dati", [p("I dati contenuti nel sito internet potranno essere oggetto di diffusione a fornitori esterni per la manutenzione e l'aggiornamento dei server e del sito stesso e dal provider del sito stesso. I dati non saranno comunque diffusi al di fuori dell'UE.")]),
        ("Diritti dell’interessato", [DIRITTI]),
        ("Revoca del consenso al trattamento ed esercizio dei diritti del Punto 8", [REVOCA]),
    ])
