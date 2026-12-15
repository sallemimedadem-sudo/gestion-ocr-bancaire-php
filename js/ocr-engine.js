/**
 * ocr-engine.js — Traitement OCR réel côté client (sans backend).
 *
 *  - Images (JPG/PNG) : reconnaissance de texte via Tesseract.js (WASM, langue FR).
 *  - PDF               : extraction de la couche texte via PDF.js ; si le PDF est
 *                        scanné (pas de texte), la 1ère page est rasterisée et
 *                        passée à Tesseract.js en secours.
 *  - Un analyseur heuristique (regex) tente ensuite d'extraire les données de
 *    l'en-tête et les lignes de mouvements à partir du texte brut, conformément
 *    au cahier des charges (§3 Fonctionnalités attendues, points 3 à 5).
 *
 * Le texte et les données restent 100% côté navigateur (démo/prototype).
 */
const OcrEngine = (() => {

  const CDN = {
    tesseract: 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.0/dist/tesseract.min.js',
    pdfjs: 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js',
    pdfjsWorker: 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js',
  };
  const loaded = {};
  function loadScript(url) {
    if (loaded[url]) return loaded[url];
    loaded[url] = new Promise((resolve, reject) => {
      const s = document.createElement('script');
      s.src = url;
      s.onload = () => resolve();
      s.onerror = () => reject(new Error('Impossible de charger ' + url));
      document.head.appendChild(s);
    });
    return loaded[url];
  }

  function fileToDataUrl(file) {
    return new Promise((resolve, reject) => {
      const r = new FileReader();
      r.onload = () => resolve(r.result);
      r.onerror = () => reject(new Error('Lecture du fichier impossible.'));
      r.readAsDataURL(file);
    });
  }

  async function ocrImageFromSource(source, onProgress) {
    await loadScript(CDN.tesseract);
    const { data } = await Tesseract.recognize(source, 'fra+eng', {
      logger: (m) => {
        if (m.status === 'recognizing text' && onProgress) onProgress(Math.round((m.progress || 0) * 100));
      },
    });
    return { texte: data.text || '', confiance: data.confidence != null ? data.confidence : 60 };
  }

  // Reconstruit le texte d'une page en respectant les sauts de ligne réels du PDF. pdf.js
  // renvoie une liste "à plat" de fragments de texte (items), sans notion de ligne : les
  // concaténer avec un seul espace fait que toute la page devient UNE SEULE ligne de texte,
  // ce qui empêche parseMouvements() (qui analyse le texte ligne par ligne) de reconnaître les
  // lignes de mouvements. On regroupe donc les items par coordonnée Y (item.transform[5]) : un
  // changement de Y notable = nouvelle ligne PDF.
  function buildTextWithLineBreaks(items) {
    let out = '';
    let lastY = null;
    items.forEach(it => {
      const y = it.transform ? it.transform[5] : null;
      if (lastY !== null && y !== null && Math.abs(y - lastY) > 2) {
        out += '\n';
      } else if (out) {
        out += ' ';
      }
      out += it.str;
      lastY = y;
    });
    return out;
  }

  async function extractFromPdf(file, onProgress) {
    await loadScript(CDN.pdfjs);
    pdfjsLib.GlobalWorkerOptions.workerSrc = CDN.pdfjsWorker;
    const buf = await file.arrayBuffer();
    const pdf = await pdfjsLib.getDocument({ data: buf }).promise;
    let text = '';
    for (let p = 1; p <= pdf.numPages; p++) {
      const page = await pdf.getPage(p);
      const content = await page.getTextContent();
      text += buildTextWithLineBreaks(content.items) + '\n';
      if (onProgress) onProgress(Math.round((p / pdf.numPages) * 60));
    }
    if (text.trim().length > 40) {
      return { texte: text.trim(), confiance: 97, source: 'pdf-texte' };
    }
    // PDF scanné (sans couche texte) : on rasterise la première page et on lance l'OCR dessus.
    const page = await pdf.getPage(1);
    const viewport = page.getViewport({ scale: 2 });
    const canvas = document.createElement('canvas');
    canvas.width = viewport.width; canvas.height = viewport.height;
    await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
    const { texte, confiance } = await ocrImageFromSource(canvas, (p) => onProgress && onProgress(60 + Math.round(p * 0.4)));
    return { texte, confiance, source: 'pdf-image' };
  }

  /**
   * Lance le traitement OCR complet sur un fichier PDF/JPG/PNG.
   * @returns {Promise<{texte_ocr:string, confiance_ocr:number, contenu_fichier:string, type_fichier:string}>}
   */
  async function processFile(file, onProgress) {
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    const type_fichier = ext === 'pdf' ? 'PDF' : (ext === 'png' ? 'PNG' : 'JPG');
    const contenu_fichier = await fileToDataUrl(file);

    let result;
    if (type_fichier === 'PDF') {
      result = await extractFromPdf(file, onProgress);
    } else {
      const { texte, confiance } = await ocrImageFromSource(file, onProgress);
      result = { texte, confiance, source: 'image' };
    }
    return {
      texte_ocr: result.texte,
      confiance_ocr: Math.round(result.confiance * 10) / 10,
      contenu_fichier, type_fichier,
      taille_octets: file.size,
    };
  }

  /* ================= Analyse heuristique du texte OCR ================= */

  const BANQUES_CONNUES = ['BIAT', 'BNA', 'STB', 'ATB', 'UIB', 'ATTIJARI BANK', 'ATTIJARI', 'BH BANK', 'BH', 'ZITOUNA BANK', 'ZITOUNA', 'AMEN BANK', 'UBCI', 'BTE', 'BTK', 'QNB', 'ABC BANK', 'WIFAK BANK', 'AL BARAKA'];

  function findFirst(text, regexes) {
    for (const re of regexes) {
      const m = text.match(re);
      if (m) return m[1] ? m[1].trim() : m[0].trim();
    }
    return '';
  }

  function toIsoDate(str) {
    if (!str) return null;
    const s = str.trim();
    let m = s.match(/^(\d{2})[\/\-.](\d{2})[\/\-.](\d{4})$/);
    if (m) return `${m[3]}-${m[2]}-${m[1]}`;
    m = s.match(/^(\d{4})[\/\-.](\d{2})[\/\-.](\d{2})$/);
    if (m) return `${m[1]}-${m[2]}-${m[3]}`;
    m = s.match(/^(\d{2})[\/\-.](\d{2})[\/\-.](\d{2})$/);
    if (m) return `20${m[3]}-${m[2]}-${m[1]}`;
    return null;
  }

  // NB : seul l'espace/la tabulation est utilisé comme séparateur de milliers ; le point ou la
  // virgule est TOUJOURS le séparateur décimal. Supprimer un "." suivi de 3 chiffres (ancien
  // comportement) est FAUX en Tunisie où les montants s'écrivent couramment avec 3 décimales
  // (millimes) : "120.400" = 120,400 TND, pas 120400 TND.
  function parseAmount(str) {
    if (!str) return null;
    const clean = str.replace(/[ \t]/g, '').replace(',', '.');
    const n = parseFloat(clean);
    return isNaN(n) ? null : n;
  }

  /** Extrait les données d'en-tête (§ "Données de l'en-tête du relevé"). */
  function parseHeader(text) {
    const t = text.replace(/\r/g, '');
    const upper = t.toUpperCase();

    const banque = BANQUES_CONNUES.find(b => upper.includes(b)) || '';

    const rib_iban = findFirst(t, [/\bTN\d{2}[\s\d]{16,26}\b/]);
    const numero_compte = findFirst(t, [
      /(?:num[ée]ro\s*de\s*compte|n°\s*compte|compte\s*n°)\s*[:\-]?\s*([0-9\s]{6,25})/i,
    ]).replace(/\s/g, '');

    const numero_releve = findFirst(t, [
      /(?:n°|num[ée]ro)\s*(?:de\s*)?relev[ée]\s*[:\-]?\s*([A-Za-z0-9\-\/]+)/i,
      /\bREL[\-\/][A-Za-z0-9\-\/]+\b/,
    ]);

    const titulaire_compte = findFirst(t, [
      /(?:titulaire|client)\s*[:\-]\s*([A-Za-zÀ-ÿ' \-]{4,50})/i,
    ]);

    const agence = findFirst(t, [/agence\s*[:\-]?\s*([A-Za-zÀ-ÿ0-9' \-]{3,40})/i]);

    const devise = /\bEUR\b/.test(upper) ? 'EUR' : (/\bUSD\b/.test(upper) ? 'USD' : 'TND');

    const dateMatches = [...t.matchAll(/\b(\d{2}[\/\-.]\d{2}[\/\-.]\d{2,4})\b/g)].map(m => toIsoDate(m[1])).filter(Boolean).sort();
    const date_debut = dateMatches[0] || null;
    const date_fin = dateMatches[dateMatches.length - 1] || null;

    // NB : on utilise [ \t] (et non \s) dans la classe de capture des montants, car \s matche
    // aussi \n/\r : sur un texte OCR multi-lignes, ça faisait "avaler" les premiers chiffres de
    // la ligne suivante au montant capturé (ex: solde "2500,00" suivi sur la ligne d'après d'un
    // "02" -> "2500,00002").
    const soldeInitStr = findFirst(t, [/solde\s*(?:initial|d[ée]but|ant[ée]rieur)\s*[:\-]?[ \t]*([\d][\d \t.,]*)/i]);
    const soldeFinStr = findFirst(t, [/solde\s*(?:final|de\s*cl[ôo]ture|actuel|nouveau)\s*[:\-]?[ \t]*([\d][\d \t.,]*)/i]);
    const totalDebitStr = findFirst(t, [/total\s*(?:des\s*)?d[ée]bits?\s*[:\-]?[ \t]*([\d][\d \t.,]*)/i]);
    const totalCreditStr = findFirst(t, [/total\s*(?:des\s*)?cr[ée]dits?\s*[:\-]?[ \t]*([\d][\d \t.,]*)/i]);

    return {
      numero_releve, banque, agence, titulaire_compte,
      numero_compte, rib_iban, devise,
      date_debut, date_fin, date_edition: date_fin,
      solde_initial: parseAmount(soldeInitStr) || 0,
      solde_final: parseAmount(soldeFinStr) || 0,
      total_debit: parseAmount(totalDebitStr) || 0,
      total_credit: parseAmount(totalCreditStr) || 0,
    };
  }

  const MODES = { 'VIR': 'Virement', 'PRLV': 'Prélèvement', 'CB': 'Carte', 'CHQ': 'Chèque', 'ESP': 'Espèces', 'RET': 'Retrait' };
  function guessMode(libelle) {
    const u = (libelle || '').toUpperCase();
    if (/VIREMENT|VIR\b/.test(u)) return 'Virement';
    if (/PR[EÉ]L[EÈ]VEMENT|PRLV/.test(u)) return 'Prélèvement';
    if (/CARTE|CB\b/.test(u)) return 'Carte';
    if (/CH[ÈE]QUE|CHQ/.test(u)) return 'Chèque';
    if (/ESP[EÈ]CES|RETRAIT/.test(u)) return 'Espèces';
    return '';
  }
  function guessCategorie(libelle, isCredit) {
    const u = (libelle || '').toUpperCase();
    if (/SALAIRE|VIREMENT REÇU|VIR REÇU/.test(u)) return 'Revenu';
    if (/STEG|SONEDE|TELECOM|LOYER|FACTURE|ASSURANCE/.test(u)) return 'Charges';
    return isCredit ? 'Revenu' : 'Divers';
  }

  // Un montant : chiffres avec éventuels espaces/tabulations comme séparateur de milliers, et 1
  // à 3 décimales (les dinars tunisiens s'affichent souvent avec 3 décimales, ex: "1 250,000").
  // NB: le groupe entier était auparavant limité à `\d{1,3}` (1 à 3 chiffres), ce qui n'autorisait
  // QUE les montants < 1000 (ou groupés par espaces). Tout montant >= 1000 écrit sans séparateur
  // de milliers (ex: "8374.400", le cas normal sur la plupart des relevés) ne matchait donc
  // jamais -> la ligne de mouvement entière échouait -> mouvements perdus. `\d+` accepte un
  // nombre illimité de chiffres tout en conservant la prise en charge des groupes par espaces.
  const AMT_SRC = '-?\\d+(?:[ \\t]\\d{3})*(?:[.,]\\d{1,3})?';
  const DATE_SRC = '\\d{2}[\\/\\-.]\\d{2}[\\/\\-.]\\d{2,4}';

  // Mots-clés indiquant plutôt un débit (sortie d'argent) quand aucun signe n'est présent et
  // qu'un seul montant de mouvement est détecté.
  const MOTS_DEBIT = /RETRAIT|PR[EÉ]L[EÈ]VEMENT|PRLV|PAIEMENT|CARTE|CB\b|CH[ÈE]QUE|CHQ|FRAIS|COMMISSION|ACHAT/i;
  const MOTS_CREDIT = /VIR(?:EMENT)?\s*RE[ÇC]U|R[ÉE]CEPTION|SALAIRE|REMISE|D[ÉE]P[ÔO]T|VERSEMENT/i;

  /**
   * Extrait les lignes de mouvements (best-effort). Chaque ligne peut contenir :
   *  - 1 date (opération) ou 2 dates (opération + valeur)
   *  - une référence d'opération optionnelle (alphanumérique, contient au moins un chiffre, pour
   *    ne pas être confondue avec un mot du libellé)
   *  - un libellé
   *  - 1 à 3 montants : (débit, crédit, solde après opération) — selon le relevé, une seule des
   *    colonnes débit/crédit est renseignée par ligne.
   */
  function parseMouvements(text) {
    const lines = text.split(/\n+/).map(l => l.trim()).filter(Boolean);
    const rows = [];

    const lineRe = new RegExp(
      '^(' + DATE_SRC + ')' +                              // 1: date opération
      '(?:[ \\t]+(' + DATE_SRC + '))?' +                   // 2: date valeur (optionnelle)
      '(?:[ \\t]+(?=[A-Za-z0-9\\-\\/]*\\d)([A-Za-z0-9][A-Za-z0-9\\-\\/]{3,19}))?' + // 3: référence (optionnelle, contient un chiffre)
      '[ \\t]+(.+?)' +                                      // 4: libellé (non-greedy)
      '[ \\t]+(' + AMT_SRC + ')' +                          // 5: montant 1
      '(?:[ \\t]+(' + AMT_SRC + '))?' +                     // 6: montant 2
      '(?:[ \\t]+(' + AMT_SRC + '))?' +                     // 7: montant 3
      '\\s*$'
    );

    let n = 0;
    lines.forEach(line => {
      const m = line.match(lineRe);
      if (!m) return;
      const date_operation = toIsoDate(m[1]);
      if (!date_operation) return;

      const date_valeur = (m[2] && toIsoDate(m[2])) || date_operation;
      const reference_operation = m[3] || '';
      const libelle = m[4].trim();

      const amounts = [m[5], m[6], m[7]].filter(Boolean).map(parseAmount).filter(v => v != null);
      if (amounts.length === 0) return;
      n++;

      let montant_debit = null, montant_credit = null, solde_apres_operation = null;

      if (amounts.length >= 3) {
        // débit, crédit, solde après opération
        montant_debit = amounts[0] > 0 ? amounts[0] : null;
        montant_credit = amounts[1] > 0 ? amounts[1] : null;
        solde_apres_operation = amounts[2];
      } else if (amounts.length === 2) {
        // montant du mouvement + solde après opération
        solde_apres_operation = amounts[1];
        const raw = (m[5] || '').trim();
        if (/^-/.test(raw)) {
          montant_debit = Math.abs(amounts[0]);
        } else if (MOTS_DEBIT.test(libelle) && !MOTS_CREDIT.test(libelle)) {
          montant_debit = amounts[0];
        } else {
          montant_credit = amounts[0];
        }
      } else {
        // un seul montant détecté sur la ligne (pas de solde après opération)
        const raw = (m[5] || '').trim();
        if (/^-/.test(raw)) montant_debit = Math.abs(amounts[0]);
        else if (MOTS_DEBIT.test(libelle) && !MOTS_CREDIT.test(libelle)) montant_debit = amounts[0];
        else montant_credit = amounts[0];
      }

      rows.push({
        numero_ligne: n, date_operation, date_valeur,
        reference_operation, libelle_operation: libelle,
        mode_paiement: guessMode(libelle),
        montant_debit, montant_credit, solde_apres_operation,
        categorie_comptable: guessCategorie(libelle, montant_credit != null), observation: '',
      });
    });
    return rows;
  }

  /* ========= Import groupé Excel/CSV/JSON multi-relevés (page Historique) =========
   * Sert au bouton "Import groupé (Excel/CSV/JSON)" de historique.php : un même fichier peut
   * contenir PLUSIEURS relevés bancaires, chacun avec ses propres lignes de mouvements.
   * parseExcelReleves() regroupe les lignes brutes du fichier par relevé (numero_releve, sinon
   * nom_fichier) afin que chaque relevé reparte avec STRICTEMENT ses propres mouvements, jamais
   * mélangés avec ceux d'un autre relevé.
   */
  function normKey(s) {
    return String(s || '')
      .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .toLowerCase().replace(/[^a-z0-9]/g, '');
  }
  const HEADER_FIELD_ALIASES = {
    nomfichier: 'nom_fichier', fichier: 'nom_fichier',
    banque: 'banque',
    numeroreleve: 'numero_releve', nreleve: 'numero_releve', numreleve: 'numero_releve', numerodereleve: 'numero_releve',
    agence: 'agence',
    titulairecompte: 'titulaire_compte', titulaire: 'titulaire_compte', titulaireducompte: 'titulaire_compte',
    numerocompte: 'numero_compte', ncompte: 'numero_compte', compte: 'numero_compte', numerodecompte: 'numero_compte',
    ribiban: 'rib_iban', iban: 'rib_iban', rib: 'rib_iban',
    devise: 'devise',
    datedebut: 'date_debut', datedebutperiode: 'date_debut',
    datefin: 'date_fin', datefinperiode: 'date_fin',
    dateedition: 'date_edition', datereleve: 'date_edition',
    soldeinitial: 'solde_initial',
    soldefinal: 'solde_final',
    totaldebit: 'total_debit',
    totalcredit: 'total_credit',
    statut: 'statut',
  };
  const MVT_FIELD_ALIASES = {
    dateoperation: 'date_operation', dateope: 'date_operation', date: 'date_operation',
    datevaleur: 'date_valeur',
    referenceoperation: 'reference_operation', reference: 'reference_operation', ref: 'reference_operation',
    libelleoperation: 'libelle_operation', libelle: 'libelle_operation',
    modepaiement: 'mode_paiement', mode: 'mode_paiement',
    montantdebit: 'montant_debit', debit: 'montant_debit',
    montantcredit: 'montant_credit', credit: 'montant_credit',
    soldeapresoperation: 'solde_apres_operation', soldeapres: 'solde_apres_operation',
    categoriecomptable: 'categorie_comptable', categorie: 'categorie_comptable',
    observation: 'observation',
  };
  function remapRow(row, aliasMap) {
    const out = {};
    Object.keys(row || {}).forEach(k => {
      const mapped = aliasMap[normKey(k)];
      if (mapped && row[k] !== '' && row[k] !== null && row[k] !== undefined) out[mapped] = row[k];
    });
    return out;
  }
  // Date issue d'une cellule Excel : chaîne (dd/mm/yyyy, yyyy-mm-dd, ...), objet Date JS (si le
  // lecteur XLSX est configuré avec cellDates), ou numéro de série Excel (jours depuis le
  // 30/12/1899).
  function toIsoDateFlexible(v) {
    if (v === null || v === undefined || v === '') return null;
    if (v instanceof Date && !isNaN(v.getTime())) return v.toISOString().slice(0, 10);
    if (typeof v === 'number') {
      const d = new Date(Math.round((v - 25569) * 86400 * 1000));
      return isNaN(d.getTime()) ? null : d.toISOString().slice(0, 10);
    }
    return toIsoDate(String(v).trim());
  }
  function toAmountFlexible(v) {
    if (v === null || v === undefined || v === '') return null;
    if (typeof v === 'number') return v;
    return parseAmount(String(v).trim());
  }

  // Construit l'objet header (mêmes clés que l'API import.php côté backend) à partir des champs
  // déjà remappés (remapRow), avec un numero_releve généré si absent.
  function buildHeaderFromFields(h, fallbackFileName) {
    return {
      nom_fichier: h.nom_fichier || fallbackFileName || '',
      type_fichier: 'XLSX',
      banque: h.banque || '',
      numero_releve: h.numero_releve || ('REL-' + Date.now().toString().slice(-8) + '-' + Math.floor(Math.random() * 1000)),
      agence: h.agence || '',
      titulaire_compte: h.titulaire_compte || '',
      numero_compte: h.numero_compte || '',
      rib_iban: h.rib_iban || '',
      devise: h.devise || 'TND',
      date_debut: toIsoDateFlexible(h.date_debut),
      date_fin: toIsoDateFlexible(h.date_fin),
      date_edition: toIsoDateFlexible(h.date_edition),
      solde_initial: toAmountFlexible(h.solde_initial) || 0,
      solde_final: toAmountFlexible(h.solde_final) || 0,
      total_debit: toAmountFlexible(h.total_debit) || 0,
      total_credit: toAmountFlexible(h.total_credit) || 0,
      statut: h.statut || 'importe',
    };
  }

  // Construit la liste des mouvements (mêmes clés que l'API import.php côté backend) à partir de
  // lignes brutes (une ligne = un mouvement). Une ligne sans date d'opération exploitable est
  // ignorée (ligne d'en-tête, ligne vide, etc.).
  function buildMouvementsFromRows(rawRows) {
    const mouvements = [];
    let n = 0;
    (rawRows || []).forEach(row => {
      const m = remapRow(row, MVT_FIELD_ALIASES);
      const date_operation = toIsoDateFlexible(m.date_operation);
      if (!date_operation) return;
      n++;
      mouvements.push({
        numero_ligne: n,
        date_operation,
        date_valeur: toIsoDateFlexible(m.date_valeur) || date_operation,
        reference_operation: m.reference_operation ? String(m.reference_operation).trim() : '',
        libelle_operation: m.libelle_operation ? String(m.libelle_operation).trim() : '',
        mode_paiement: m.mode_paiement ? String(m.mode_paiement).trim() : '',
        montant_debit: toAmountFlexible(m.montant_debit),
        montant_credit: toAmountFlexible(m.montant_credit),
        solde_apres_operation: toAmountFlexible(m.solde_apres_operation),
        categorie_comptable: m.categorie_comptable ? String(m.categorie_comptable).trim() : 'Divers',
        observation: m.observation ? String(m.observation).trim() : '',
      });
    });
    return mouvements;
  }

  /**
   * Regroupe les lignes brutes d'un fichier Excel/CSV/JSON en plusieurs relevés distincts,
   * chacun avec STRICTEMENT ses propres mouvements (jamais mélangés avec ceux d'un autre relevé).
   * Deux formats reconnus :
   *  1) JSON "imbriqué" : chaque élément du tableau possède déjà son propre tableau `mouvements`
   *     (ou `movements`) -> 1 élément = 1 relevé, tel quel.
   *  2) Format "plat" (Excel/CSV, ou JSON à plat) : chaque ligne = 1 mouvement. Les lignes sont
   *     regroupées par relevé via la colonne numero_releve, à défaut nom_fichier ; une ligne sans
   *     ces deux colonnes est rattachée au dernier groupe rencontré (fichiers où l'en-tête n'est
   *     renseigné qu'une fois par bloc de lignes). Si aucune de ces deux colonnes n'existe nulle
   *     part dans le fichier, toutes les lignes forment un seul relevé (compatibilité avec les
   *     anciens fichiers "1 fichier = 1 relevé").
   * @returns {Array<{header:Object, mouvements:Array<Object>}>}
   */
  function parseExcelReleves(rows) {
    if (!rows || !rows.length) return [];

    const isNested = rows.some(r => r && (Array.isArray(r.mouvements) || Array.isArray(r.movements)));
    if (isNested) {
      return rows.map(r => {
        const h = remapRow(r, HEADER_FIELD_ALIASES);
        const rawMvts = Array.isArray(r.mouvements) ? r.mouvements : (Array.isArray(r.movements) ? r.movements : []);
        return { header: buildHeaderFromFields(h, null), mouvements: buildMouvementsFromRows(rawMvts) };
      });
    }

    const anyGroupingColumn = rows.some(row => {
      const h = remapRow(row, HEADER_FIELD_ALIASES);
      return !!(h.numero_releve || h.nom_fichier);
    });
    if (!anyGroupingColumn) {
      const mouvements = buildMouvementsFromRows(rows);
      return [{ header: buildHeaderFromFields({}, null), mouvements }];
    }

    const groupOrder = [];
    const groups = {};
    let lastKey = null;
    rows.forEach(row => {
      const h = remapRow(row, HEADER_FIELD_ALIASES);
      let key = h.numero_releve ? ('nr:' + h.numero_releve) : (h.nom_fichier ? ('nf:' + h.nom_fichier) : null);
      if (!key) key = lastKey || ('anon:' + groupOrder.length);
      if (!groups[key]) { groups[key] = { headerFields: {}, rawRows: [] }; groupOrder.push(key); }
      // Complète les champs d'en-tête manquants du groupe avec ceux de cette ligne (l'en-tête
      // peut n'être renseigné que sur la 1ère ligne du bloc).
      Object.keys(h).forEach(k => { if (!groups[key].headerFields[k]) groups[key].headerFields[k] = h[k]; });
      groups[key].rawRows.push(row);
      lastKey = key;
    });

    return groupOrder.map(key => {
      const g = groups[key];
      return { header: buildHeaderFromFields(g.headerFields, null), mouvements: buildMouvementsFromRows(g.rawRows) };
    });
  }

  return { processFile, parseHeader, parseMouvements, parseExcelReleves };
})();
