# Asolo Musica · sito WordPress

Tema e plugin su misura per il restyling di asolomusica.com. Autore: **Rendart**.

| Cartella | Cosa contiene | Dove va su WordPress |
|---|---|---|
| `themes/asolomusica` | Tema "Asolo Musica" (tutti i file in un'unica cartella, senza sottocartelle) | `wp-content/themes/asolomusica` |
| `plugins/asolo-concerti` | Plugin "Asolo Concerti": concerti, rassegne, luoghi, artisti, lista d'attesa, assistente Gemini | `wp-content/plugins/asolo-concerti` |
| `plugins/asolo-editori` | Plugin "Asolo Accesso Editori": gli editori vedono solo concerti, articoli e ciò che si concede da Impostazioni → Accesso editori | `wp-content/plugins/asolo-editori` |
| `plugins/recupera-pagine-betheme` | Plugin "Recupera pagine BeTheme": recupera il contenuto delle vecchie pagine Muffin Builder | `wp-content/plugins/recupera-pagine-betheme` |

## Installare un aggiornamento

1. Crea lo zip della cartella (la cartella stessa deve essere la radice dello zip), ad esempio:
   `cd plugins && zip -r asolo-concerti.zip asolo-concerti`
2. In WordPress: Plugin (o Aspetto → Temi) → Aggiungi nuovo → Carica → "Sostituisci quello attuale".

Lavorare sempre sullo **staging** (`staging2.asolomusica.com`), mai sul sito vivo, fino all'approvazione del cliente.

Le credenziali di hosting non vanno mai inserite in questo repository.

## Pubblicazione automatica sullo staging

Ad ogni push su `main` che tocca `themes/` o `plugins/`, GitHub Actions ("Pubblica sullo staging"):
1. crea gli zip di tema e plugin (scaricabili dalla pagina dell'esecuzione, "zip-da-installare");
2. li copia via SSH su `staging2.asolomusica.com` (mai sul sito vivo).

Si può avviare anche a mano da Actions → "Pubblica sullo staging" → Run workflow.

Serve una chiave SSH di SiteGround salvata nei segreti del repository
(Settings → Secrets and variables → Actions): `SG_SSH_USER`, `SG_SSH_KEY`, `SG_SSH_PASSPHRASE`.
Senza segreti la pubblicazione viene saltata e restano solo gli zip.
