/**
 * Orma — Ponte diretto Google Form -> Kirby CMS
 *
 * ISTRUZIONI RAPIDE:
 * 1. Apri il tuo Google Form.
 * 2. Clicca sui tre puntini (⋮) in alto a destra -> "Editor di script".
 * 3. Cancella il codice di esempio e incolla tutto questo file.
 * 4. Compila `ORMA_ENDPOINT_URL` e `ORMA_SECRET_TOKEN` qui sotto.
 * 5. Verifica che i titoli in `FIELD_TITLES` corrispondano esattamente
 *    ai titoli delle domande del tuo Google Form.
 * 6. Salva (Cmd+S), seleziona la funzione `installaTrigger` dal menu in alto
 *    e clicca "Esegui" (una sola volta, accettando i permessi richiesti).
 */

const ORMA_ENDPOINT_URL = 'https://TUO-DOMINIO.IT/orma-import/progetto';
const ORMA_SECRET_TOKEN = 'SOSTITUISCI_CON_UNA_CHIAVE_SEGRETA_LUNGA_E_CASUALE';

/**
 * Titoli esatti delle domande nel Google Form.
 * Per "corso" puoi indicare più titoli se usi le sezioni condizionali
 * (es. una domanda per il primo anno, una per il secondo, una per il terzo):
 * lo script prenderà automaticamente quella compilata dallo studente.
 */
const FIELD_TITLES = {
  title: ['Titolo del Progetto', 'Titolo del progetto', 'Titolo'],
  students: ['Nome e Cognome dello/degli studente/i', 'Nomi degli studenti', 'Studenti'],
  aa: ['A.A. (Anno Accademico)', 'A.A.', 'Anno Accademico'],
  anno: ['ANNO', 'Anno di frequentazione'],
  sezione: ['SEZIONE', 'Sezione'],
  corso: [
    'CORSO',
    'CORSO — Primo anno',
    'CORSO — Secondo anno',
    'CORSO — Terzo anno',
  ],
  description: [
    'Scrivi una breve descrizione del tuo progetto (max 500 caratteri)',
    'Descrizione',
    'Descrizione del progetto',
  ],
  cover: [
    'Carica QUI le foto del tuo progetto (max. 10)',
    'Immagine di copertina',
    'Immagine principale',
  ],
  gallery: [
    'Carica QUI le foto del tuo progetto (max. 10)',
    'Galleria immagini',
    'Altre immagini',
  ],
  attachments: [
    'Carica QUI il PDF del tuo progetto',
    'Allegato PDF',
    'Allegati PDF',
    'PDF',
    'Documenti',
  ],
};

/**
 * Esegui questa funzione UNA SOLA VOLTA dall'editor di Apps Script
 * per attivare l'invio automatico a ogni compilazione del modulo.
 */
function installaTrigger() {
  const form = FormApp.getActiveForm();
  ScriptApp.getProjectTriggers().forEach((trigger) => {
    if (trigger.getHandlerFunction() === 'onFormSubmit') {
      ScriptApp.deleteTrigger(trigger);
    }
  });
  ScriptApp.newTrigger('onFormSubmit')
    .forForm(form)
    .onFormSubmit()
    .create();
  Logger.log('Trigger onFormSubmit installato correttamente.');
}

/**
 * Eseguita automaticamente ogni volta che uno studente invia il Google Form.
 */
function onFormSubmit(e) {
  if (!e || !e.response) {
    throw new Error('Evento FormResponse mancante. Esegui tramite invio del modulo.');
  }

  const itemResponses = e.response.getItemResponses();
  const answers = {};

  itemResponses.forEach((ir) => {
    const qTitle = normalizeTitle_(ir.getItem().getTitle());
    const val = ir.getResponse();
    if (val !== null && val !== undefined && val !== '') {
      answers[qTitle] = val;
    }
  });

  const payload = {
    title: getTextAnswer_(answers, FIELD_TITLES.title),
    students: getTextAnswer_(answers, FIELD_TITLES.students),
    aa: getTextAnswer_(answers, FIELD_TITLES.aa),
    anno: getTextAnswer_(answers, FIELD_TITLES.anno).toUpperCase(),
    sezione: getTextAnswer_(answers, FIELD_TITLES.sezione).toUpperCase(),
    corso: getTextAnswer_(answers, FIELD_TITLES.corso),
    description: getTextAnswer_(answers, FIELD_TITLES.description),
    cover: null,
    gallery: [],
    attachments: [],
  };

  const coverIds = getFileIdsAnswer_(answers, FIELD_TITLES.cover);
  if (coverIds.length > 0) {
    payload.cover = readDriveFileAsBase64_(coverIds[0]);
  }

  const galleryIds = getFileIdsAnswer_(answers, FIELD_TITLES.gallery);
  if (galleryIds.length > 0) {
    payload.gallery = galleryIds.map((id) => readDriveFileAsBase64_(id)).filter(Boolean);
  }

  const attachmentIds = getFileIdsAnswer_(answers, FIELD_TITLES.attachments);
  if (attachmentIds.length > 0) {
    payload.attachments = attachmentIds.map((id) => readDriveFileAsBase64_(id)).filter(Boolean);
  }

  const response = UrlFetchApp.fetch(ORMA_ENDPOINT_URL, {
    method: 'post',
    contentType: 'application/json',
    headers: {
      'X-Orma-Token': ORMA_SECRET_TOKEN,
    },
    payload: JSON.stringify(payload),
    muteHttpExceptions: true,
  });

  const code = response.getResponseCode();
  const body = response.getContentText();
  Logger.log('Risposta Orma (' + code + '): ' + body);

  if (code < 200 || code >= 300) {
    throw new Error('Errore invio a Orma (' + code + '): ' + body);
  }
}

function normalizeTitle_(title) {
  return String(title || '').trim().toLowerCase();
}

function getTextAnswer_(answers, candidateTitles) {
  for (let i = 0; i < candidateTitles.length; i++) {
    const key = normalizeTitle_(candidateTitles[i]);
    if (Object.prototype.hasOwnProperty.call(answers, key)) {
      const val = answers[key];
      if (Array.isArray(val)) {
        return val.join(', ').trim();
      }
      return String(val).trim();
    }
  }
  return '';
}

function getFileIdsAnswer_(answers, candidateTitles) {
  for (let i = 0; i < candidateTitles.length; i++) {
    const key = normalizeTitle_(candidateTitles[i]);
    if (Object.prototype.hasOwnProperty.call(answers, key)) {
      const val = answers[key];
      if (Array.isArray(val)) {
        return val.filter(Boolean);
      }
      if (typeof val === 'string' && val.trim() !== '') {
        return [val.trim()];
      }
    }
  }
  return [];
}

function readDriveFileAsBase64_(fileId) {
  const file = DriveApp.getFileById(fileId);
  const blob = file.getBlob();
  return {
    filename: file.getName(),
    mimeType: blob.getContentType(),
    base64: Utilities.base64Encode(blob.getBytes()),
  };
}
