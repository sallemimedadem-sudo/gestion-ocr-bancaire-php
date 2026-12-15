/**
 * data-tools.js — Module transverse d'import / export de données.
 * Formats d'export : Word (.docx), Excel (.xlsx), PDF (.pdf), CSV (.csv), JSON (.json), XML (.xml)
 * Formats d'import : Excel (.xlsx), CSV (.csv), JSON (.json)
 *
 * Dépend de bibliothèques chargées via CDN (voir DataTools.loadLib) :
 *  - SheetJS (xlsx.full.min.js)        → export/import Excel
 *  - jsPDF + jspdf-autotable            → export PDF avec tableaux
 *  - html-docx-js                       → export Word avec mise en forme des tableaux
 *
 * Les bibliothèques ne sont chargées qu'à la demande (au premier export du
 * format concerné), pour ne pas alourdir le chargement initial des pages.
 */
const DataTools = (() => {

  const CDN = {
    xlsx: 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js',
    jspdf: 'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js',
    jspdfAutotable: 'https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js',
    htmlDocx: 'https://unpkg.com/html-docx-js/dist/html-docx.js',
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

  function triggerDownload(blob, filename) {
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url; a.download = filename;
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 2000);
  }

  function cellText(v) {
    if (v === null || v === undefined) return '';
    return String(v);
  }

  function escapeXml(v) {
    return cellText(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&apos;');
  }

  function escapeHtml(v) {
    return cellText(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }

  function escapeCsv(v) {
    const s = cellText(v);
    if (/[",\n;]/.test(s)) return '"' + s.replace(/"/g, '""') + '"';
    return s;
  }

  /** columns: [{key,label}], rows: [{...}] */
  function toCsv(columns, rows) {
    const header = columns.map(c => escapeCsv(c.label)).join(';');
    const body = rows.map(r => columns.map(c => escapeCsv(r[c.key])).join(';')).join('\n');
    return '\uFEFF' + header + '\n' + body; // BOM pour un bon rendu des accents dans Excel
  }

  function toJson(columns, rows) {
    const cleaned = rows.map(r => {
      const o = {};
      columns.forEach(c => o[c.key] = r[c.key] ?? null);
      return o;
    });
    return JSON.stringify(cleaned, null, 2);
  }

  function toXml(columns, rows, rootName, itemName) {
    const items = rows.map(r => {
      const fields = columns.map(c => `    <${c.key}>${escapeXml(r[c.key])}</${c.key}>`).join('\n');
      return `  <${itemName}>\n${fields}\n  </${itemName}>`;
    }).join('\n');
    return `<?xml version="1.0" encoding="UTF-8"?>\n<${rootName}>\n${items}\n</${rootName}>`;
  }

  /* Toutes les colonnes gardent leur texte sur une seule ligne (white-space:nowrap) et le tableau
   * n'est plus forcé à width:100% : avec beaucoup de colonnes (ex. export Word de l'Historique,
   * 18 colonnes), imposer 100% de la largeur de page forçait chaque colonne à une largeur minuscule
   * et Word repliait alors chaque en-tête lettre par lettre ("B a n q u e"). Le tableau prend
   * maintenant la largeur nécessaire à son contenu (table-layout:auto, width:auto) ; combiné à
   * l'orientation paysage + marges réduites de exportDocx() ci-dessous, toutes les informations
   * restent lisibles sur une seule ligne par colonne. */
  /* Toutes les colonnes gardent leur texte sur une seule ligne (white-space:nowrap) et le tableau
   * n'est plus forcé à width:100% : avec beaucoup de colonnes (ex. export Word de l'Historique,
   * 18 colonnes), imposer 100% de la largeur de page forçait chaque colonne à une largeur minuscule
   * et Word repliait alors chaque en-tête lettre par lettre ("B a n q u e"). Le tableau prend
   * maintenant la largeur nécessaire à son contenu (table-layout:auto, width:auto) ; combiné à
   * l'orientation paysage + marges réduites de exportDocx() ci-dessous, toutes les informations
   * restent lisibles sur une seule ligne par colonne.
   *
   * summaryLines (optionnel) : liste [label, valeur] affichée sous le titre, à la manière du
   * Header « RELEVÉ DE COMPTE » (ex. Nom et prénom / Banque / Période couverte / Nombre de
   * relevés pour l'export Historique — voir historique.php). Si absent, on garde la ligne
   * générique « Exporté le … — N ligne(s) » utilisée par les autres exports (Utilisateurs,
   * Journal d'audit). Dans tous les cas, une ligne de pied de page « Document généré
   * automatiquement le … » est ajoutée après le tableau, comme sur le relevé de référence. */
  function buildHtmlTable(columns, rows, title, summaryLines) {
    const thead = columns.map(c => `<th style="background:#2B5C8A;color:#fff;padding:6px 10px;white-space:nowrap;">${escapeHtml(c.label)}</th>`).join('');
    const tbody = rows.map((r, i) => `<tr style="background:${i % 2 ? '#F4F6F9' : '#FFFFFF'};">` +
      columns.map(c => `<td style="padding:5px 10px;border:1px solid #E3E8EF;white-space:nowrap;">${escapeHtml(r[c.key])}</td>`).join('') + '</tr>').join('');
    const summaryHtml = (summaryLines && summaryLines.length)
      ? summaryLines.map(([label, value]) => `<p style="margin:2px 0;font-family:sans-serif;font-size:13px;color:#22303F;">${escapeHtml(label)} : ${escapeHtml(value)}</p>`).join('')
      : `<p style="font-family:sans-serif;color:#6B7A8C;font-size:12px;">Exporté le ${new Date().toLocaleString('fr-FR')} — ${rows.length} ligne(s)</p>`;
    return `<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>
      <h2 style="font-family:sans-serif;color:#22303F;letter-spacing:.02em;text-transform:uppercase;">${escapeHtml(title)}</h2>
      ${summaryHtml}
      <table style="border-collapse:collapse;width:auto;table-layout:auto;font-family:sans-serif;font-size:10.5px;margin-top:12px;">
        <thead><tr>${thead}</tr></thead>
        <tbody>${tbody}</tbody>
      </table>
      <p style="font-family:sans-serif;color:#6B7A8C;font-size:11px;margin-top:14px;">Document généré automatiquement le ${new Date().toLocaleString('fr-FR')}</p>
      </body></html>`;
  }

  async function exportXlsx(columns, rows, filename, sheetName) {
    await loadScript(CDN.xlsx);
    const data = rows.map(r => {
      const o = {};
      columns.forEach(c => o[c.label] = r[c.key] ?? '');
      return o;
    });
    const ws = XLSX.utils.json_to_sheet(data);
    ws['!cols'] = columns.map(c => ({ wch: Math.max(12, c.label.length + 4) }));
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, sheetName || 'Données');
    XLSX.writeFile(wb, filename);
  }

  async function exportPdf(columns, rows, filename, title) {
    await loadScript(CDN.jspdf);
    await loadScript(CDN.jspdfAutotable);
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: columns.length > 5 ? 'landscape' : 'portrait' });
    doc.setFontSize(14);
    doc.text(title || 'Export', 14, 16);
    doc.setFontSize(9);
    doc.setTextColor(120);
    doc.text(`Exporté le ${new Date().toLocaleString('fr-FR')} — ${rows.length} ligne(s)`, 14, 22);
    doc.autoTable({
      startY: 28,
      head: [columns.map(c => c.label)],
      body: rows.map(r => columns.map(c => cellText(r[c.key]))),
      styles: { fontSize: 8, cellPadding: 3 },
      headStyles: { fillColor: [43, 92, 138] },
      alternateRowStyles: { fillColor: [244, 246, 249] },
    });
    doc.save(filename);
  }

  async function exportDocx(columns, rows, filename, title, summaryLines) {
    await loadScript(CDN.htmlDocx);
    const html = buildHtmlTable(columns, rows, title, summaryLines);
    // Page en paysage + marges réduites (0,5" au lieu de 1") pour maximiser la largeur disponible
    // quand il y a beaucoup de colonnes (ex. les 18 colonnes de l'export Historique), en complément
    // du white-space:nowrap de buildHtmlTable() qui évite le repli lettre par lettre des en-têtes.
    const blob = htmlDocx.asBlob(html, {
      orientation: 'landscape',
      margins: { top: 720, right: 720, bottom: 720, left: 720 },
    });
    triggerDownload(blob, filename);
  }

  /**
   * Point d'entrée principal.
   * @param {Object} opts
   * @param {Array<{key:string,label:string}>} opts.columns
   * @param {Array<Object>} opts.rows
   * @param {string} opts.format 'csv'|'json'|'xml'|'xlsx'|'pdf'|'docx'
   * @param {string} opts.filenameBase nom de fichier sans extension
   * @param {string} [opts.title] titre affiché dans PDF/Word
   * @param {Array<[string,string]>} [opts.summaryLines] lignes "Label : valeur" affichées sous le
   *   titre dans l'export Word (ex. Nom et prénom / Banque / Période couverte / Nombre de relevés
   *   pour l'Historique) — remplace la ligne générique "Exporté le … — N ligne(s)" quand fourni.
   * @param {string} [opts.rootName] nom de la racine XML
   * @param {string} [opts.itemName] nom de l'élément XML répété
   */
  async function exportData(opts) {
    const { columns, rows, format, filenameBase, title, summaryLines, rootName = 'donnees', itemName = 'element' } = opts;
    if (!rows.length) throw new Error('Aucune donnée à exporter.');
    switch (format) {
      case 'csv': {
        const blob = new Blob([toCsv(columns, rows)], { type: 'text/csv;charset=utf-8;' });
        triggerDownload(blob, filenameBase + '.csv');
        break;
      }
      case 'json': {
        const blob = new Blob([toJson(columns, rows)], { type: 'application/json;charset=utf-8;' });
        triggerDownload(blob, filenameBase + '.json');
        break;
      }
      case 'xml': {
        const blob = new Blob([toXml(columns, rows, rootName, itemName)], { type: 'application/xml;charset=utf-8;' });
        triggerDownload(blob, filenameBase + '.xml');
        break;
      }
      case 'xlsx':
        await exportXlsx(columns, rows, filenameBase + '.xlsx', title);
        break;
      case 'pdf':
        await exportPdf(columns, rows, filenameBase + '.pdf', title || filenameBase);
        break;
      case 'docx':
        await exportDocx(columns, rows, filenameBase + '.docx', title || filenameBase, summaryLines);
        break;
      default:
        throw new Error('Format d\'export non supporté : ' + format);
    }
  }

  /** Lit un fichier .xlsx / .csv / .json et renvoie un tableau d'objets (clé = en-tête de colonne). */
  async function importFile(file) {
    const ext = file.name.split('.').pop().toLowerCase();
    if (ext === 'json') {
      const text = await file.text();
      const data = JSON.parse(text);
      if (!Array.isArray(data)) throw new Error('Le fichier JSON doit contenir un tableau d\'objets.');
      return data;
    }
    if (ext === 'csv') {
      const text = await file.text();
      return parseCsv(text);
    }
    if (ext === 'xlsx' || ext === 'xls') {
      await loadScript(CDN.xlsx);
      const buf = await file.arrayBuffer();
      const wb = XLSX.read(buf, { type: 'array' });
      const sheet = wb.Sheets[wb.SheetNames[0]];
      return XLSX.utils.sheet_to_json(sheet, { defval: '' });
    }
    throw new Error('Formats d\'import supportés : .xlsx, .csv, .json');
  }

  function parseCsv(text) {
    const clean = text.replace(/^\uFEFF/, '');
    const lines = clean.split(/\r?\n/).filter(l => l.length);
    if (!lines.length) return [];
    const sep = lines[0].includes(';') ? ';' : ',';
    const splitLine = (line) => {
      const out = []; let cur = ''; let inQuotes = false;
      for (let i = 0; i < line.length; i++) {
        const ch = line[i];
        if (inQuotes) {
          if (ch === '"' && line[i + 1] === '"') { cur += '"'; i++; }
          else if (ch === '"') inQuotes = false;
          else cur += ch;
        } else {
          if (ch === '"') inQuotes = true;
          else if (ch === sep) { out.push(cur); cur = ''; }
          else cur += ch;
        }
      }
      out.push(cur);
      return out;
    };
    const headers = splitLine(lines[0]);
    return lines.slice(1).map(line => {
      const vals = splitLine(line);
      const o = {};
      headers.forEach((h, i) => o[h] = vals[i] ?? '');
      return o;
    });
  }

  // ===========================================================================================
  // Export d'un relevé complet (en-tête + tableau des opérations + résumé des soldes). Reproduit
  // la mise en page d'un relevé bancaire officiel : banque/compte/titulaire/période en haut,
  // tableau Date/Libellé/Référence/Débit/Crédit, puis solde initial/totaux/solde final en bas.
  // Utilisée par le bouton "Exporter le relevé" de releve-detail.php (§6 du cahier des charges).
  // ===========================================================================================

  function fmtMontant(v) {
    const n = parseFloat(v);
    return isNaN(n) ? '0.00' : n.toFixed(2);
  }
  function fmtDateFr(v) {
    if (!v) return '—';
    const d = new Date(v);
    return isNaN(d) ? String(v) : d.toLocaleDateString('fr-FR');
  }

  /** Badge visuel ("logo") pour l'en-tête de l'export : initiales sur fond coloré, dessinées
   * nativement (aucune image externe), à partir du nom de banque connu. Rien n'est affiché si
   * aucune banque n'est renseignée. */
  function bankBadge(releve) {
    if (releve.logo_banque && /^data:image\//.test(releve.logo_banque)) {
      return { type: 'image', src: releve.logo_banque };
    }
    if (releve.banque && releve.banque.trim()) {
      const words = releve.banque.trim().split(/\s+/);
      const initials = (words[0][0] + (words[1] ? words[1][0] : '')).toUpperCase();
      return { type: 'monogram', initials };
    }
    return null;
  }

  /** Lignes d'information affichées sous le titre « RELEVÉ DE COMPTE ». Toute donnée absente
   * est remplacée par « — » (jamais undefined/null/vide affiché tel quel). */
  function releveHeaderLines(releve) {
    const nomUtilisateur = (releve.user_prenom || releve.user_nom)
      ? `${releve.user_prenom || ''} ${releve.user_nom || ''}`.trim()
      : '—';
    return [
      `Nom et prénom : ${nomUtilisateur}`,
      `Banque : ${releve.banque || '—'}`,
      `Titulaire : ${releve.titulaire_compte || '—'}`,
      `Numéro de compte : ${releve.numero_compte || '—'}`,
      `Numéro de relevé : ${releve.numero_releve || '—'}`,
      `Période : ${fmtDateFr(releve.date_debut)} au ${fmtDateFr(releve.date_fin)}`,
      `Devise : ${releve.devise || 'TND'}`,
    ];
  }

  const RELEVE_OP_COLUMNS = [
    { key: 'date', label: 'Date' },
    { key: 'libelle', label: 'Libellé' },
    { key: 'reference', label: 'Référence' },
    { key: 'debit', label: 'Débit' },
    { key: 'credit', label: 'Crédit' },
  ];

  /** Lignes du tableau des opérations, lues strictement depuis montant_debit/montant_credit
   * enregistrés en base (jamais un nombre recalculé ou extrait du libellé). */
  function releveOpRows(mouvements) {
    return (mouvements || []).map(m => {
      const hasDebit = m.montant_debit !== null && m.montant_debit !== undefined && m.montant_debit !== '' && parseFloat(m.montant_debit) !== 0;
      const hasCredit = m.montant_credit !== null && m.montant_credit !== undefined && m.montant_credit !== '' && parseFloat(m.montant_credit) !== 0;
      return {
        date: fmtDateFr(m.date_operation),
        libelle: m.libelle_operation || '—',
        reference: m.reference_operation || '—',
        debit: hasDebit ? fmtMontant(m.montant_debit) : '—',
        credit: hasCredit ? fmtMontant(m.montant_credit) : '—',
      };
    });
  }

  async function exportRelevePdf(releve, mouvements, filename) {
    await loadScript(CDN.jspdf);
    await loadScript(CDN.jspdfAutotable);
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'portrait' });

    let textX = 14;
    const badge = bankBadge(releve);
    if (badge) {
      try {
        if (badge.type === 'image') {
          doc.addImage(badge.src, 14, 12, 16, 16);
        } else {
          doc.setFillColor(43, 92, 138);
          doc.roundedRect(14, 12, 16, 16, 2, 2, 'F');
          doc.setTextColor(255, 255, 255);
          doc.setFontSize(11);
          doc.setFont(undefined, 'bold');
          doc.text(badge.initials, 22, 21.5, { align: 'center' });
        }
        textX = 34;
      } catch (e) {
        textX = 14; // logo illisible : on retombe sur l'en-tête texte seul, sans bloquer l'export.
      }
    }

    doc.setFontSize(14);
    doc.setFont(undefined, 'bold');
    doc.setTextColor(0);
    doc.text('RELEVÉ DE COMPTE', textX, 18);
    doc.setFont(undefined, 'normal');
    doc.setFontSize(10);
    doc.setTextColor(60);
    let y = 26;
    releveHeaderLines(releve).forEach(line => { doc.text(line, textX, y); y += 5; });
    y = Math.max(y, 30);

    const rows = releveOpRows(mouvements);
    doc.autoTable({
      startY: y + 3,
      head: [RELEVE_OP_COLUMNS.map(c => c.label)],
      body: rows.length ? rows.map(r => RELEVE_OP_COLUMNS.map(c => r[c.key])) : [['—', 'Aucune opération enregistrée', '—', '—', '—']],
      styles: { fontSize: 8.5, cellPadding: 3 },
      headStyles: { fillColor: [43, 92, 138] },
      alternateRowStyles: { fillColor: [244, 246, 249] },
      columnStyles: { 3: { halign: 'right' }, 4: { halign: 'right' } },
    });

    let sy = doc.lastAutoTable.finalY + 8;
    doc.setFontSize(9.5);
    const devise = releve.devise || 'TND';
    const summary = [
      [`Solde initial`, `${fmtMontant(releve.solde_initial)} ${devise}`],
      [`Total débit`, `${fmtMontant(releve.total_debit)} ${devise}`],
      [`Total crédit`, `${fmtMontant(releve.total_credit)} ${devise}`],
    ];
    summary.forEach(([label, value]) => {
      doc.setFont(undefined, 'normal');
      doc.setTextColor(60);
      doc.text(label, 14, sy);
      doc.text(value, 80, sy);
      sy += 6;
    });

    sy += 2;
    doc.setFillColor(238, 244, 250);
    doc.roundedRect(12, sy - 5, 100, 10, 1.5, 1.5, 'F');
    doc.setFontSize(11.5);
    doc.setFont(undefined, 'bold');
    doc.setTextColor(43, 92, 138);
    doc.text('Solde final', 14, sy + 1.5);
    doc.text(`${fmtMontant(releve.solde_final)} ${devise}`, 80, sy + 1.5);
    sy += 12;

    doc.setFontSize(8);
    doc.setTextColor(120);
    doc.setFont(undefined, 'normal');
    doc.text(`Document généré automatiquement le ${new Date().toLocaleString('fr-FR')}`, 14, sy);

    doc.save(filename);
  }

  /** HTML du corps du relevé (en-tête + badge/logo + tableau des opérations + résumé des soldes),
   * sans balise <html>/<body> englobante. Utilisée pour l'export Word. */
  function buildReleveStatementHtml(releve, mouvements) {
    const devise = releve.devise || 'TND';
    const headerLines = releveHeaderLines(releve);
    const rows = releveOpRows(mouvements);
    const thead = RELEVE_OP_COLUMNS.map(c => `<th style="background:#2B5C8A;color:#fff;padding:8px;${(c.key === 'debit' || c.key === 'credit') ? 'text-align:right;' : ''}">${escapeHtml(c.label)}</th>`).join('');
    const tbody = rows.length
      ? rows.map((r, i) => `<tr style="background:${i % 2 ? '#F4F6F9' : '#FFFFFF'};">` +
          RELEVE_OP_COLUMNS.map(c => `<td style="padding:7px 8px;border:1px solid #E3E8EF;${(c.key === 'debit' || c.key === 'credit') ? 'text-align:right;' : ''}">${escapeHtml(r[c.key])}</td>`).join('') + '</tr>').join('')
      : `<tr><td colspan="5" style="padding:10px;text-align:center;color:#6B7A8C;">Aucune opération enregistrée</td></tr>`;

    const badge = bankBadge(releve);
    let badgeHtml = '';
    if (badge && badge.type === 'image') {
      badgeHtml = `<img src="${badge.src}" alt="Logo banque" style="width:48px;height:48px;object-fit:contain;vertical-align:middle;margin-right:14px;border-radius:6px;">`;
    } else if (badge && badge.type === 'monogram') {
      badgeHtml = `<span style="display:inline-block;width:44px;height:44px;line-height:44px;text-align:center;background:#2B5C8A;color:#fff;border-radius:6px;font-weight:bold;font-size:16px;vertical-align:middle;margin-right:14px;">${escapeHtml(badge.initials)}</span>`;
    }

    return `
      <div style="display:flex;align-items:center;">
        ${badgeHtml}
        <div>
          <h2 style="color:#22303F;margin:0 0 4px;letter-spacing:.02em;">RELEVÉ DE COMPTE</h2>
          ${headerLines.map(l => `<p style="margin:2px 0;color:#22303F;font-size:13px;">${escapeHtml(l)}</p>`).join('')}
        </div>
      </div>
      <table style="border-collapse:collapse;width:100%;font-size:12.5px;margin-top:16px;">
        <thead><tr>${thead}</tr></thead>
        <tbody>${tbody}</tbody>
      </table>
      <table style="margin-top:16px;font-size:13px;">
        <tr><td style="padding:3px 12px 3px 0;color:#4A5A6B;">Solde initial</td><td>${fmtMontant(releve.solde_initial)} ${escapeHtml(devise)}</td></tr>
        <tr><td style="padding:3px 12px 3px 0;color:#4A5A6B;">Total débit</td><td>${fmtMontant(releve.total_debit)} ${escapeHtml(devise)}</td></tr>
        <tr><td style="padding:3px 12px 3px 0;color:#4A5A6B;">Total crédit</td><td>${fmtMontant(releve.total_credit)} ${escapeHtml(devise)}</td></tr>
      </table>
      <div style="margin-top:8px;background:#EEF4FA;border-radius:6px;padding:10px 14px;display:inline-block;min-width:260px;">
        <span style="font-size:14px;font-weight:bold;color:#2B5C8A;">Solde final</span>
        <span style="font-size:16px;font-weight:bold;color:#2B5C8A;float:right;">${fmtMontant(releve.solde_final)} ${escapeHtml(devise)}</span>
      </div>
      <p style="font-family:sans-serif;color:#6B7A8C;font-size:11px;margin-top:18px;">Document généré automatiquement le ${new Date().toLocaleString('fr-FR')}</p>`;
  }

  async function exportReleveDocx(releve, mouvements, filename) {
    await loadScript(CDN.htmlDocx);
    const html = `<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="font-family:sans-serif;">
      ${buildReleveStatementHtml(releve, mouvements)}
      </body></html>`;
    const blob = htmlDocx.asBlob(html);
    triggerDownload(blob, filename);
  }

  /**
   * Exporte un relevé complet (en-tête banque/compte/titulaire/période, tableau des opérations,
   * résumé des soldes) au format PDF ou Word. Aucun mouvement n'est omis : releveOpRows()
   * parcourt strictement le tableau `mouvements` reçu, sans limite de longueur.
   * @param {Object} releve objet relevé (mêmes clés snake_case que l'API /api/releves/get.php)
   * @param {Array<Object>} mouvements liste complète des mouvements du relevé
   * @param {'pdf'|'docx'} format
   */
  async function exportReleve(releve, mouvements, format) {
    const base = (releve.nom_fichier || 'releve').replace(/\.[^/.]+$/, '') || 'releve';
    if (format === 'pdf') {
      await exportRelevePdf(releve, mouvements, base + '.pdf');
    } else if (format === 'docx') {
      await exportReleveDocx(releve, mouvements, base + '.docx');
    } else {
      throw new Error('Format d\'export de relevé non supporté : ' + format);
    }
  }

  // ===========================================================================================
  // Export d'UN mouvement isolé (bouton "Exporter" sur chaque ligne du tableau des mouvements,
  // §5 du cahier des charges). Conserve toutes les informations du mouvement (aucune valeur
  // recalculée ni omise), sous forme d'une fiche PDF détaillée.
  // ===========================================================================================

  const MVT_FIELD_LABELS = [
    ['date_operation', 'Date opération'], ['date_valeur', 'Date valeur'],
    ['reference_operation', 'Référence'], ['libelle_operation', 'Libellé'],
    ['mode_paiement', 'Mode de paiement'], ['montant_debit', 'Débit'],
    ['montant_credit', 'Crédit'], ['solde_apres_operation', 'Solde après opération'],
    ['categorie_comptable', 'Catégorie'], ['observation', 'Observation'],
  ];

  function mouvementFieldValue(m, key) {
    const v = m[key];
    if (v === null || v === undefined || v === '') return '—';
    if (key === 'date_operation' || key === 'date_valeur') return fmtDateFr(v);
    if (key === 'montant_debit' || key === 'montant_credit' || key === 'solde_apres_operation') return fmtMontant(v);
    return String(v);
  }

  /**
   * Exporte un mouvement isolé en PDF (fiche détaillée champ / valeur), en conservant strictement
   * les valeurs enregistrées en base pour ce mouvement (aucune valeur recalculée ni inventée).
   * @param {Object} releve relevé auquel appartient le mouvement (pour l'en-tête du document)
   * @param {Object} mouvement le mouvement à exporter
   */
  async function exportMouvement(releve, mouvement) {
    await loadScript(CDN.jspdf);
    await loadScript(CDN.jspdfAutotable);
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'portrait' });

    doc.setFontSize(13);
    doc.setFont(undefined, 'bold');
    doc.setTextColor(0);
    doc.text('DÉTAIL D\'UN MOUVEMENT', 14, 18);
    doc.setFont(undefined, 'normal');
    doc.setFontSize(9.5);
    doc.setTextColor(90);
    doc.text(`Relevé : ${releve.numero_releve || releve.nom_fichier || '—'} — ${releve.banque || '—'}`, 14, 25);

    doc.autoTable({
      startY: 32,
      head: [['Champ', 'Valeur']],
      body: MVT_FIELD_LABELS.map(([key, label]) => [label, mouvementFieldValue(mouvement, key)]),
      styles: { fontSize: 9.5, cellPadding: 4 },
      headStyles: { fillColor: [43, 92, 138] },
      alternateRowStyles: { fillColor: [244, 246, 249] },
      columnStyles: { 0: { fontStyle: 'bold', cellWidth: 60 } },
    });

    const sy = doc.lastAutoTable.finalY + 10;
    doc.setFontSize(8);
    doc.setTextColor(120);
    doc.text(`Document généré automatiquement le ${new Date().toLocaleString('fr-FR')}`, 14, sy);

    const base = 'mouvement_' + (mouvement.date_operation || 'ligne') + '_' + (mouvement.id_mouvement || Date.now());
    doc.save(base.replace(/[^A-Za-z0-9_\-]/g, '') + '.pdf');
  }

  return { exportData, exportReleve, exportMouvement, importFile, triggerDownload };
})();
