# Regole del progetto Orma

## Workflow Git e GitHub
- Repository remota: `https://github.com/mattiacandini2006-star/orma.git` (branch `main`).
- **Dopo ogni modifica al sito**, eseguire sempre:
  1. `git add` dei file modificati (rispettando `.gitignore`, senza mai includere `site/accounts/`, `site/sessions/`, `site/cache/`, `media/` o file di licenza).
  2. `git commit` con un **messaggio di commit personalizzato**, chiaro e descrittivo delle modifiche effettuate (es. `feat: aggiunta griglia archivio in home`, `style: tipografia e palette da Figma`, `fix: layout mobile scheda opera`).
  3. `git push origin main` per pubblicare subito le modifiche sulla repository GitHub.

## Identità visiva (da Figma)
- **Colori**: bianco (`#ffffff`) e nero del sito (`#333333`, `--color-black`).
- **Font**: `ABC Monument Grotesk` (default/body) e `ABC Maxi Round` (titolazioni e testi grandi).
- **Margini globali**: `40px` (`--page-padding: 40px`).
- **Griglia di impaginazione**: dentro i margini da `40px`, griglia invisibile a **12 colonne** con distanza (gutter) tra colonne di `20px` (`--grid-gutter: 20px`). Non deve mai essere visibile in frontend e va usata per impaginare solo gli elementi esplicitamente richiesti in griglia.
- **Sfumatura standard da Figma**: ogni volta che l'utente richiede la sfumatura del sito, applicare il token `--orma-fade-shadow` (`0 0 50px 50px var(--color-black)`, corrispondente ai parametri Figma `x=0, y=0, blur=50, spread=50`).
- **Animazione globale scrittura a macchina (`assets/js/typewriter.js`)**: vale per tutti i testi del sito all'apertura pagina e durante lo scroll, in **coda rigorosamente sequenziale** (da sinistra a destra e dall'alto verso il basso: ogni testo inizia solo dopo che quello precedente alla sua sinistra/sopra ha terminato, partendo dalle voci dell'header prima del titolo di apertura e così via). Le ultime 3 lettere visibili durante la digitazione assumono colori mescolati (anche con possibili ripetizioni consecutive) scelti da `#3D4DF3`, `#F84A25`, `#FFE733`; al progredire della scrittura i 3 colori avanzano con le ultime 3 lettere mentre le precedenti tornano al colore standard del testo (`#333333` su sfondo chiaro, `#ffffff` su sfondo scuro).
