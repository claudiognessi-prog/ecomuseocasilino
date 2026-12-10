# Ecomuseo Casilino – sito del patrimonio

Codice WordPress per la nuova sezione del patrimonio dell'Ecomuseo Casilino ad Duas Lauros.
WordPress resta il motore di tutto il sito: la parte informativa (L'Ecomuseo, News, Progetti,
Contatti) sono normali pagine e articoli; il patrimonio arriva da un plugin e da un tema su misura,
che prendono il posto di Citadela PRO.

```
wp-content/
  plugins/ecomuseo/                 plugin "Ecomuseo – Patrimonio": il modello dati
  themes/ecomuseo-patrimonio/       tema: i layout della demo, con i colori e i font del brand kit
```

Requisiti: WordPress 6.4 o successivo, PHP 8.1 o successivo (Aruba: PHP 8.3, MySQL 8). Nessun altro
plugin richiesto.

## Il modello dati (plugin)

| Contenuto | Cosa contiene |
|---|---|
| **Bene** (`/patrimonio/…`) | Nucleo comune: sintesi, altri nomi, indirizzo, coordinate, geometria (punto, linea, area) e forma GeoJSON facoltativa, lettura prevalente, foto principale, quartieri, tipologia. Poi le **letture**: una per ciascuno dei sei paesaggi, tutte facoltative, ognuna con titolo, abstract, testo, stato, fonti e galleria. Poi beni collegati, vincoli e dati ICCD. |
| **Percorso** (`/percorsi/…`) | Paesaggi, descrizione, foto. **Tappe** = letture di beni (bene + paesaggio), senza sequenza obbligata, ordinabili trascinandole. **Allegati** (video, registrazioni, mappe di comunità) dalla libreria media. |
| **Fonte** (`/fonti/…`) | Archivio a parte. Autore, anno, editore o archivio, link, citazione completa. Tipi estendibili (bibliografia, fotografia, documento, filmografia, archivio, fonte orale, sitografia, e quelli che servono). |
| **Vincolo** (`/vincoli/…`) | Oggetto condiviso tra più beni. Spiegazione in linguaggio piano, norma, provvedimento, data dell'ultima verifica, fonte e link ufficiali. Sul sito compare sempre con l'avviso che le informazioni hanno valore divulgativo. |
| **Quartiere** (`/quartieri/…`) | Tassonomia, con i nove quartieri già creati. Descrizione e contorno GeoJSON facoltativo per la mappa. |
| **Paesaggio** | Tassonomia con i sei paesaggi fissi. Sui beni si assegna da sola: un bene entra in un paesaggio quando ha una lettura pubblicata o "in aggiornamento". |

Regole che il plugin applica da solo:

- **Stati della lettura.** *Pubblicata*, *Scheda in aggiornamento* (visibile con l'etichetta) o
  *Bozza* (visibile solo in redazione). Una tappa di percorso la cui lettura non è pubblicata compare
  al pubblico con "Scheda in aggiornamento".
- **Relazioni bidirezionali.** Una relazione si scrive su un solo bene ("contiene un tratto di
  Acquedotto Alessandrino") e compare anche sull'altro, con l'etichetta inversa ("attraversa Parco
  Giordano Sangalli"). I tipi di relazione stanno in `ecomuseo_tipi_relazione()` e si cambiano con
  il filtro `ecomuseo_tipi_relazione`.
- **ICCD.** La normativa non è ancora scelta: c'è un insieme generico di campi (CD, OG, LC, GP, DT, AU,
  CO, TU, DO, CM) modificabile con il filtro `ecomuseo_iccd_campi`. Dove un campo è vuoto si usa il
  valore ricavato dalla scheda (denominazione, quartiere, coordinate, vincoli, numero di fonti).

Tutti i campi sono anche nella REST API di WordPress (`/wp-json/wp/v2/eco_bene`, …), e
`/wp-json/ecomuseo/v1/mappa` restituisce i beni in GeoJSON.

## Il tema

Tema a blocchi "ibrido" (dalla versione 0.3.0).

- **Modificabile in Aspetto › Editor**: testata, piè di pagina e i template delle schede
  (Bene, Percorso, Fonte, Vincolo), più pagina, articolo, news, ricerca e 404. I template sono
  composti con i blocchi del plugin (categoria "Ecomuseo"): si spostano, si tolgono, si aggiungono.
- **Restano in PHP** (per ora non modificabili dall'editor): gli indici del patrimonio con i filtri
  (`archive-eco_bene.php`, `archive-eco_percorso.php`, `archive-eco_fonte.php`), l'indice e le pagine
  dei quartieri. Usano la stessa testata e lo stesso piè di pagina a blocchi.
- **Home**: è una pagina normale. All'attivazione il tema crea una bozza "Home" già composta con il
  modello "Home dell'Ecomuseo"; per usarla: Impostazioni › Lettura › "Una pagina statica".
  Il modello si trova anche fra i modelli quando si crea una pagina nuova.
- **Link della testata e del piè di pagina**: sono scritti nei modelli PHP con `home_url()`, quindi
  funzionano anche in una sottocartella (lo staging è in `/staging/`).
- **Attenzione**: le modifiche fatte nell'Editor sono salvate nel database, non nei file del tema.
  Un nuovo zip del tema non le sovrascrive, ma per portarle in produzione vanno rifatte o esportate
  (Editor › Strumenti › Esporta).
- **Colori e caratteri**: in `theme.json` (Editor › Stili). Bianco, #202020, oliva #a1a00b; Barlow
  Condensed, Montserrat, Titillium Web ospitati nel tema, senza Google Fonts.
- **Mappe**: Leaflet 1.9.4 (nel plugin) con le tessere di OpenStreetMap; filtro `ecomuseo_tiles`.
  Ogni pin ha colore e icona del paesaggio della lettura prevalente (campo "Lettura prevalente"
  nel Nucleo comune; se vuoto, la prima lettura).

## Installazione sullo staging

1. Comprimi le cartelle `wp-content/plugins/ecomuseo` e `wp-content/themes/ecomuseo-patrimonio`
   in due file zip (o usa quelli allegati alla pull request).
2. Plugin › Aggiungi nuovo › Carica plugin: carica `ecomuseo.zip` e attivalo. All'attivazione crea
   paesaggi, quartieri, tipologie, tipi di fonte e tipi di vincolo.
3. Aspetto › Temi › Aggiungi nuovo › Carica tema: carica `ecomuseo-patrimonio.zip` e attivalo.
4. Impostazioni › Permalink: scegli "Nome articolo" e salva (serve a far funzionare `/patrimonio/`,
   `/percorsi/` e `/quartieri/`).
5. Aspetto › Personalizza › Identità del sito: carica il logo orizzontale.
6. Aspetto › Menu: crea il menu principale con L'Ecomuseo, News, Patrimonio (archivio Beni),
   Percorsi (archivio Percorsi), Quartieri (link personalizzato `/quartieri/`), Progetti, Contatti,
   e assegnalo a "Menu principale". Finché non c'è un menu, il tema mostra solo Patrimonio, Percorsi, Quartieri e News.
7. Impostazioni › Lettura: pagina statica per la home (qualsiasi pagina: la home usa sempre il
   proprio template) e una pagina "News" per gli articoli.

Per collaudare: crea due o tre fonti e un vincolo, poi 3–5 beni con coordinate e almeno due letture
ciascuno, poi un percorso con le loro letture come tappe.

## Migrare i beni da Citadela

Beni › **Importa da Citadela** legge gli elementi di Citadela (`citadela-item`) dallo stesso sito e
crea un Bene per ciascuno. Prima mostra un'anteprima (paesaggi, quartieri, coordinate, percorsi),
poi importa a lotti di 20. Non tocca i vecchi elementi e si può rilanciare: quelli già importati
vengono saltati.

- Il testo va nella lettura del paesaggio principale (categoria principale di Yoast o in evidenza),
  gli altri paesaggi diventano letture "in aggiornamento" con il sottotitolo come abstract.
- Le località diventano quartieri per nome; quelle che non corrispondono vengono create.
- Le categorie "Percorsi: …" diventano percorsi in bozza, con i beni come tappe.
- Foto, galleria (con le didascalie), indirizzo, coordinate, sito, telefono, email, orari e
  descrizione SEO passano alla nuova scheda; le "caratteristiche" (vincoli, accessibilità) finiscono
  in una nota visibile solo in redazione.
- I vecchi indirizzi `/item/nome-del-bene/` rimandano alla nuova scheda.

## Cosa manca

- Contorni dei quartieri (GeoJSON) e forme di linee e aree: i campi ci sono, i dati vanno disegnati.
- Scelta della normativa ICCD e dei campi definitivi.
- Ruoli redazionali (chi scrive, chi pubblica), se servono distinti da quelli di WordPress.
