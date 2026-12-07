# Asolo Musica · sito WordPress

Tema e plugin su misura per il restyling di asolomusica.com. Autore: **Rendart**.

| Cartella | Cosa contiene | Dove va su WordPress |
|---|---|---|
| `themes/asolomusica` | Tema "Asolo Musica" (tutti i file in un'unica cartella, senza sottocartelle) | `wp-content/themes/asolomusica` |
| `plugins/asolo-concerti` | Plugin "Asolo Concerti": concerti, rassegne, luoghi, artisti, lista d'attesa, assistente Gemini | `wp-content/plugins/asolo-concerti` |
| `plugins/recupera-pagine-betheme` | Plugin "Recupera pagine BeTheme": recupera il contenuto delle vecchie pagine Muffin Builder | `wp-content/plugins/recupera-pagine-betheme` |

## Installare un aggiornamento

1. Crea lo zip della cartella (la cartella stessa deve essere la radice dello zip), ad esempio:
   `cd plugins && zip -r asolo-concerti.zip asolo-concerti`
2. In WordPress: Plugin (o Aspetto → Temi) → Aggiungi nuovo → Carica → "Sostituisci quello attuale".

Lavorare sempre sullo **staging** (`staging2.asolomusica.com`), mai sul sito vivo, fino all'approvazione del cliente.

Le credenziali di hosting non vanno mai inserite in questo repository.
