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
- **Sfumatura standard da Figma**: ogni volta che l'utente richiede la sfumatura del sito, applicare il token `--orma-fade-shadow` (`0 0 25px 25px var(--color-black)`, corrispondente ai parametri Figma `x=0, y=0, blur=25, spread=25`, resa su 50px effettivi / 51px con 1px di overlap per i gradienti).
- **"Animazione caos" (`assets/js/typewriter.js`, attualmente disattivata)**: script pronto in `assets/js/typewriter.js` ma non caricato in `site/templates/default.php`. Quando l'utente scrive *"aggiungi animazione caos"*, riattivarla aggiungendo `<?= js('assets/js/typewriter.js', ['defer' => true]) ?>` in `site/templates/default.php`. Prima di comporsi, le lettere di ogni testo visibile si mischiano costantemente in modo caotico (ogni ~110ms) come un codice criptato cambiando colore tra `#3D4DF3`, `#F84A25`, `#FFE733`; poi, in coda sequenziale (dalle voci dell'header ai testi della pagina e al footer, anche risalendo allo scroll), le lettere si mettono in ordine e assumono il colore standard del testo (`#333333` su sfondo chiaro, `#ffffff` su sfondo scuro).
- **"Animazione a macchia d'olio" (`assets/js/header-nav.js`, attualmente disattivata)**: codice pronto in `assets/js/header-nav.js` controllato dal flag `ENABLE_CTA_OIL_STAIN = false`. Quando l'utente richiede di riattivare *"l'animazione a macchia d'olio"*, impostare `ENABLE_CTA_OIL_STAIN = true`: al click su una CTA (`.orma-button`) il colore casuale (`#3D4DF3`, `#F84A25` o `#FFE733`) si espande a cerchio a macchia d'olio dal punto di click coprendo tutto lo schermo, carica la pagina di destinazione sotto e poi viene "assorbito" nella posizione live del cursore rivelando la nuova pagina.
- **"Animazione riquadro colorato" (archivio `.orma-archive-tile`, attualmente attiva, riferimento commit `21744a9`)**: rettangolo colorato `.orma-archive-tile::before` (`position: absolute; top: -10px; right: -10px; bottom: -30px; left: -10px;`, ovvero `10px` dal bordo superiore, destro e sinistro del box immagine e `10px` sopra il bordo superiore del box immagine della riga sottostante) che compare all'hover colorandosi casualmente tra `#3D4DF3`, `#F84A25`, `#FFE733` (`--tile-hover-bg`), con testo `.orma-archive-tile__meta` che passa a `--tile-hover-color` (`#ffffff` su blu/rosso, `#333333` su giallo).
