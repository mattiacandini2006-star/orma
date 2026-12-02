/**
 * Google Apps Script — Sincronizzazione automatica Google Form -> Archivio Orma (Kirby)
 *
 * ISTRUZIONI DI INSTALLAZIONE (1 volta sola):
 * 1. Apri il tuo Google Form in modalità modifica -> clicca sui 3 puntini in alto a destra -> "Editor di script".
 * 2. Incolla questo codice sostituendo il contenuto esistente.
 * 3. Imposta ORMA_WEBHOOK_URL con l'URL pubblico del tuo sito Orma + "/api/orma-import"
 *    (es. "https://tuodominio.it/api/orma-import"; in locale puoi usare un tunnel come ngrok o cloudflared).
 * 4. Imposta ORMA_IMPORT_TOKEN uguale al valore in site/config/config.php (default: "orma-archive-import-2026").
 * 5. Salva, poi vai su "Attivatori" (icona sveglia a sinistra) -> "Aggiungi attivatore":
 *      - Funzione da eseguire: onFormSubmit
 *      - Origine evento: Dal modulo
 *      - Tipo di evento: All'invio del modulo
 * 6. Per importare anche eventuali risposte GIA' inviate in passato, seleziona la funzione
 *    "syncAllExistingResponses" dal menu in alto e clicca "Esegui".
 */

const ORMA_WEBHOOK_URL = 'https://TUO-DOMINIO/api/orma-import';
const ORMA_IMPORT_TOKEN = 'orma-archive-import-2026';

function onFormSubmit(e) {
  if (!e || !e.response) {
    return;
  }
  sendResponseToOrma_(e.response);
}

function syncAllExistingResponses() {
  const form = FormApp.getActiveForm();
  const responses = form.getResponses();
  responses.forEach(function (response) {
    sendResponseToOrma_(response);
  });
}

function normalizeAnno_(raw) {
  const s = String(raw || '').trim().toUpperCase();
  if (s.indexOf('1') !== -1 || s.indexOf('PRIM') !== -1) return 'PRIMO';
  if (s.indexOf('2') !== -1 || s.indexOf('SECON') !== -1) return 'SECONDO';
  if (s.indexOf('3') !== -1 || s.indexOf('TERZ') !== -1) return 'TERZO';
  return s;
}

function sendResponseToOrma_(formResponse) {
  const itemResponses = formResponse.getItemResponses();

  let title = '';
  let nome = '';
  let cognome = '';
  let students = '';
  let aa = '';
  let anno = '';
  let sezione = '';
  let corso = '';
  let description = '';
  const extra = [];
  const images = [];

  itemResponses.forEach(function (itemResponse) {
    const item = itemResponse.getItem();
    const label = String(item.getTitle() || '').trim();
    const lower = label.toLowerCase();
    const type = item.getType();
    const answer = itemResponse.getResponse();

    if (type === FormApp.ItemType.FILE_UPLOAD) {
      const fileIds = Array.isArray(answer) ? answer : (answer ? [answer] : []);
      fileIds.forEach(function (fileId) {
        try {
          const file = DriveApp.getFileById(fileId);
          const blob = file.getBlob();
          const mime = blob.getContentType() || '';
          if (mime.indexOf('image/') === 0) {
            images.push({
              filename: file.getName(),
              mime: mime,
              data: Utilities.base64Encode(blob.getBytes()),
            });
          } else {
            extra.push({ label: label, value: file.getUrl() });
          }
        } catch (err) {
          Logger.log('Errore lettura file Drive ' + fileId + ': ' + err);
        }
      });
      return;
    }

    const value = Array.isArray(answer) ? answer.join(', ') : String(answer || '').trim();
    if (!value) {
      return;
    }

    if (!title && (lower.indexOf('titolo') !== -1 || lower.indexOf('title') !== -1)) {
      title = value;
    } else if (!aa && (lower.indexOf('a.a') !== -1 || lower.indexOf('anno accademico') !== -1)) {
      aa = value;
    } else if (!anno && lower.indexOf('anno') !== -1) {
      anno = normalizeAnno_(value);
    } else if (!sezione && lower.indexOf('sezion') !== -1) {
      sezione = value.toUpperCase();
    } else if (!corso && (lower.indexOf('corso') !== -1 || lower.indexOf('laboratorio') !== -1 || lower.indexOf('insegnamento') !== -1)) {
      corso = value;
    } else if (!description && (lower.indexOf('descriz') !== -1 || lower.indexOf('concept') !== -1 || lower.indexOf('testo') !== -1)) {
      description = value;
    } else if (!students && (lower.indexOf('nome e cognome') !== -1 || lower.indexOf('student') !== -1 || lower.indexOf('autor') !== -1)) {
      students = value;
    } else if (!nome && lower === 'nome') {
      nome = value;
    } else if (!cognome && lower === 'cognome') {
      cognome = value;
    } else {
      extra.push({ label: label, value: value });
    }
  });

  if (!students && (nome || cognome)) {
    students = [nome, cognome].filter(Boolean).join(' ');
  }

  const payload = {
    token: ORMA_IMPORT_TOKEN,
    response_id: formResponse.getId(),
    title: title,
    students: students,
    aa: aa,
    anno: anno,
    sezione: sezione,
    corso: corso,
    description: description,
    extra: extra,
    images: images,
  };

  const res = UrlFetchApp.fetch(ORMA_WEBHOOK_URL, {
    method: 'post',
    contentType: 'application/json',
    payload: JSON.stringify(payload),
    muteHttpExceptions: true,
  });

  Logger.log('Orma import (' + res.getResponseCode() + '): ' + res.getContentText());
}
