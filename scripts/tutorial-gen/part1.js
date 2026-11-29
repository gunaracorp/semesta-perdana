// ============================================================
// Tutorial-Deploy-Shared-Hosting-SEMESTA-PERDANA — generator DOCX
// Route: Create | Scene: default (product manual vibe) | Cover: R1 + IG-1
// Bahasa: Indonesia (Latin) — body LEFT, tanpa indent CJK, line 312 (1.3x)
// ============================================================
const {
  Document, Packer, Paragraph, TextRun, Table, TableRow, TableCell,
  PageBreak, Header, Footer, PageNumber, NumberFormat, SectionType,
  AlignmentType, HeadingLevel, WidthType, BorderStyle, ShadingType,
  TabStopType, TabStopPosition, LevelFormat, TableOfContents, TableLayoutType,
} = require("docx");
const fs = require("fs");

// ---------- Palet IG-1 (Ink Gold — brand emas SEMESTA PERDANA) ----------
const P = {
  bg: "1A1A1A", accent: "C9A84C",
  primary: "1A1A1A", body: "262626", secondary: "6E6560",
  cover: { titleColor: "FFFFFF", subtitleColor: "B0B8C0", metaColor: "90989F", footerColor: "687078" },
  table: { headerBg: "C9A84C", headerText: "1A1A1A", innerLine: "DDD5C0", surface: "F5F2E8" },
};
const FONT = { ascii: "Calibri", eastAsia: "Microsoft YaHei" };
const MONO = { ascii: "Courier New", eastAsia: "Microsoft YaHei" };

// ---------- Border constants ----------
const NB = { style: BorderStyle.NONE, size: 0, color: "FFFFFF" };
const noBorders = { top: NB, bottom: NB, left: NB, right: NB };
const allNoBorders = { top: NB, bottom: NB, left: NB, right: NB, insideHorizontal: NB, insideVertical: NB };

// ---------- Text helpers ----------
function safeText(v, ph) {
  if (v === undefined || v === null || v === "" || String(v) === "NaN" || String(v) === "undefined") return ph || "\u3010isi di sini\u3011";
  return String(v);
}
const t = (text, o = {}) => new TextRun(Object.assign({ text: safeText(text), size: 24, color: P.body, font: FONT }, o));
const mono = (text, o = {}) => new TextRun(Object.assign({ text: safeText(text), size: 21, color: "3A3430", font: MONO }, o));

// ---------- Paragraph helpers ----------
function para(runs, o = {}) {
  const children = Array.isArray(runs) ? runs : [t(runs)];
  return new Paragraph(Object.assign({ alignment: AlignmentType.LEFT, spacing: { line: 312, after: 120 }, children }, o));
}
function lead(runs) { // kalimat pembuka bab, sedikit lebih menonjol
  const children = Array.isArray(runs) ? runs : [t(runs, { bold: true, color: P.primary })];
  return new Paragraph({ alignment: AlignmentType.LEFT, spacing: { line: 312, after: 160 }, children });
}
function h1(text) {
  return new Paragraph({
    heading: HeadingLevel.HEADING_1, spacing: { before: 400, after: 180, line: 380, lineRule: "atLeast" },
    border: { bottom: { style: BorderStyle.SINGLE, size: 6, color: P.accent, space: 6 } },
    children: [new TextRun({ text, bold: true, size: 32, color: P.primary, font: FONT })],
  });
}
function h2(text) {
  return new Paragraph({
    heading: HeadingLevel.HEADING_2, spacing: { before: 260, after: 120, line: 340, lineRule: "atLeast" },
    children: [new TextRun({ text, bold: true, size: 27, color: P.primary, font: FONT })],
  });
}
function h3(text) {
  return new Paragraph({
    heading: HeadingLevel.HEADING_3, spacing: { before: 200, after: 100, line: 312 },
    children: [new TextRun({ text, bold: true, size: 24, color: "3A3A3A", font: FONT })],
  });
}

// ---------- Daftar bernomor (reference unik otomatis) ----------
let LIST_N = 0;
const NUMBERING = [];
function steps(items, o = {}) {
  LIST_N += 1;
  const ref = "list-" + LIST_N;
  NUMBERING.push({
    reference: ref,
    levels: [{ level: 0, format: LevelFormat.DECIMAL, text: "%1.", alignment: AlignmentType.LEFT,
      style: { paragraph: { indent: { left: 640, hanging: 360 } } } }],
  });
  return items.map(it => new Paragraph({
    numbering: { reference: ref, level: 0 },
    spacing: { line: 312, after: o.after || 100 },
    children: Array.isArray(it) ? it : [t(it)],
  }));
}
function bullets(items) {
  return items.map(it => new Paragraph({
    bullet: { level: 0 }, spacing: { line: 312, after: 80 },
    children: Array.isArray(it) ? it : [t(it)],
  }));
}

// ---------- Kotak sorot (callout) ----------
function callout(kind, titleText, bodyRuns) {
  const kinds = {
    ok:   { icon: "\u2705 ", bar: "3F9E6B", fill: "EFF7F1" },
    warn: { icon: "\u26A0 ", bar: "C0392B", fill: "FDF3F0" },
    why:  { icon: "\uD83D\uDCA1 ", bar: "C9A84C", fill: P.table.surface },
    note: { icon: "\uD83D\uDCCC ", bar: "8A93B5", fill: "F2F4FA" },
  };
  const k = kinds[kind] || kinds.note;
  return new Table({
    width: { size: 100, type: WidthType.PERCENTAGE },
    borders: { top: NB, bottom: NB, right: NB,
      left: { style: BorderStyle.SINGLE, size: 18, color: k.bar },
      insideHorizontal: NB, insideVertical: NB },
    rows: [new TableRow({
      cantSplit: false,
      children: [new TableCell({
        shading: { type: ShadingType.CLEAR, fill: k.fill },
        margins: { top: 120, bottom: 120, left: 180, right: 160 },
        children: [
          new Paragraph({ spacing: { line: 312, after: 60 },
            children: [new TextRun({ text: k.icon + titleText, bold: true, size: 22, color: P.primary, font: FONT })] }),
          new Paragraph({ spacing: { line: 312 },
            children: bodyRuns }),
        ],
      })],
    })],
  });
}

// ---------- Tabel data (Horizontal-Only, token IG-1) ----------
function tbl(headers, rows, widths, o = {}) {
  const mkCell = (content, isHead, w, rIdx) => new TableCell({
    width: { size: w, type: WidthType.PERCENTAGE },
    shading: isHead
      ? { type: ShadingType.CLEAR, fill: P.table.headerBg }
      : { type: ShadingType.CLEAR, fill: (o.zebra && rIdx % 2 === 1) ? P.table.surface : "FFFFFF" },
    margins: { top: 70, bottom: 70, left: 120, right: 120 },
    children: [new Paragraph({
      alignment: AlignmentType.LEFT, spacing: { line: 312 },
      children: (Array.isArray(content) ? content : [String(content)]).map(s =>
        new TextRun({ text: safeText(s), size: isHead ? 21 : 20, bold: isHead,
          color: isHead ? P.table.headerText : P.body, font: FONT })),
    })],
  });
  return new Table({
    width: { size: 100, type: WidthType.PERCENTAGE },
    borders: {
      top: { style: BorderStyle.SINGLE, size: 4, color: P.accent },
      bottom: { style: BorderStyle.SINGLE, size: 4, color: P.accent },
      left: NB, right: NB,
      insideHorizontal: { style: BorderStyle.SINGLE, size: 2, color: P.table.innerLine },
      insideVertical: NB,
    },
    rows: [
      new TableRow({ tableHeader: true, cantSplit: true,
        children: headers.map((hh, i) => mkCell(hh, true, widths[i], 0)) }),
      ...rows.map((r, ri) => new TableRow({ cantSplit: true,
        children: r.map((c, i) => mkCell(c, false, widths[i], ri)) })),
    ],
  });
}
function tblTitle(text) {
  return new Paragraph({ keepNext: true, spacing: { before: 200, after: 80, line: 312 },
    children: [new TextRun({ text, bold: true, size: 21, color: P.secondary, font: FONT })] });
}

// ---------- Judul bab berformat "Bab N — Judul" ----------
let BAB = 0;
function bab(judul) { BAB += 1; return h1("Bab " + BAB + " \u2014 " + judul); }
function lampiran(huruf, judul) { return h1("Lampiran " + huruf + " \u2014 " + judul); }

// ---------- SAMPUL R1 (Pure Paragraph Left) — sadar-Latin ----------
function estimateTextWidth(text, pt) {
  let w = 0;
  for (const ch of text) {
    const code = ch.codePointAt(0);
    const isCJK = (code >= 0x4E00 && code <= 0x9FFF) || (code >= 0x3000 && code <= 0x303F);
    w += isCJK ? pt * 20 : pt * 12; // Latin ~0.6 lebar CJK (diberi margin aman)
  }
  return w;
}
function splitLatin(title, maxWidth, pt) {
  const words = title.split(" ");
  const lines = []; let cur = "";
  for (const wd of words) {
    const cand = cur ? cur + " " + wd : wd;
    if (estimateTextWidth(cand, pt) <= maxWidth) cur = cand;
    else { if (cur) lines.push(cur); cur = wd; }
  }
  if (cur) lines.push(cur);
  if (lines.length > 1 && lines[lines.length - 1].length <= 2) {
    const last = lines.pop(); lines[lines.length - 1] += " " + last;
  }
  return lines;
}
function calcTitleLayoutLatin(title, maxWidthTwips, preferredPt = 40, minPt = 24) {
  let titlePt = preferredPt, lines = [title];
  while (titlePt >= minPt) {
    lines = splitLatin(title, maxWidthTwips, titlePt);
    if (lines.length <= 3) break;
    titlePt -= 2;
  }
  return { titlePt, titleLines: lines };
}
function calcCoverSpacing(p) {
  const { titleLineCount = 1, titlePt = 36, hasSubtitle = false, hasEnglishLabel = false,
    metaLineCount = 0, fixedHeight = 800, pageHeight = 16838 } = p;
  const SAFETY = 1200;
  const usable = pageHeight - SAFETY;
  const titleH = titleLineCount * (titlePt * 23 + 200);
  const subH = hasSubtitle ? (12 * 23 + 600) : 0;
  const engH = hasEnglishLabel ? (9 * 23 + 600) : 0;
  const metaH = metaLineCount * (10 * 23 + 100);
  const implicit = 3 * 300;
  const content = titleH + subH + engH + metaH + fixedHeight + implicit;
  const remaining = Math.max(usable - content, 400);
  const FOOTER_MIN = 800;
  const rawTop = Math.floor(remaining * 0.45);
  const rawBottom = Math.floor(remaining * 0.45);
  const bottomSpacing = Math.max(rawBottom, FOOTER_MIN);
  const topSpacing = Math.max(rawTop - Math.max(0, FOOTER_MIN - rawBottom), 400);
  const midSpacing = Math.max(remaining - topSpacing - bottomSpacing, 0);
  return { topSpacing, midSpacing, bottomSpacing };
}
function buildCoverR1(config) {
  const C = config.palette;
  const padL = 1200, padR = 800;
  const availableWidth = 11906 - padL - padR - 300;
  const { titlePt, titleLines } = calcTitleLayoutLatin(config.title, availableWidth, 40, 24);
  const titleSize = titlePt * 2;
  const spacing = calcCoverSpacing({
    titleLineCount: titleLines.length, titlePt,
    hasSubtitle: !!config.subtitle, hasEnglishLabel: !!config.englishLabel,
    metaLineCount: (config.metaLines || []).length, fixedHeight: 400,
  });
  const accentLeft = { style: BorderStyle.SINGLE, size: 8, color: C.accent, space: 12 };
  const children = [];
  children.push(new Paragraph({ spacing: { before: spacing.topSpacing } }));
  if (config.englishLabel) {
    children.push(new Paragraph({
      indent: { left: padL, right: padR }, spacing: { after: 500 },
      border: { bottom: { style: BorderStyle.SINGLE, size: 6, color: C.accent, space: 8 } },
      children: [new TextRun({ text: config.englishLabel, size: 18, color: C.accent,
        font: { ascii: "Calibri", eastAsia: "SimHei" }, characterSpacing: 40 })],
    }));
  }
  for (let i = 0; i < titleLines.length; i++) {
    children.push(new Paragraph({
      indent: { left: padL },
      spacing: { after: i < titleLines.length - 1 ? 100 : 300, line: Math.ceil(titlePt * 23), lineRule: "atLeast" },
      children: [new TextRun({ text: titleLines[i], size: titleSize, bold: true,
        color: C.titleColor, font: { ascii: "Calibri", eastAsia: "SimHei" } })],
    }));
  }
  if (config.subtitle) {
    children.push(new Paragraph({
      indent: { left: padL, right: padR }, spacing: { after: 800, line: 340, lineRule: "atLeast" },
      children: [new TextRun({ text: config.subtitle, size: 24, color: C.subtitleColor, font: FONT })],
    }));
  }
  for (const line of (config.metaLines || [])) {
    children.push(new Paragraph({
      indent: { left: padL + 200, right: padR }, spacing: { after: 80 },
      border: { left: accentLeft },
      children: [new TextRun({ text: line, size: 22, color: C.metaColor, font: FONT })],
    }));
  }
  children.push(new Paragraph({ spacing: { before: spacing.bottomSpacing } }));
  children.push(new Paragraph({
    indent: { left: padL, right: padR },
    border: { top: { style: BorderStyle.SINGLE, size: 2, color: C.accent, space: 8 } },
    spacing: { before: 200 },
    children: [
      new TextRun({ text: config.footerLeft || "", size: 16, color: C.footerColor, font: { ascii: "Calibri" } }),
      new TextRun({ text: "                                        " }),
      new TextRun({ text: config.footerRight || "", size: 16, color: C.footerColor, font: { ascii: "Calibri" } }),
    ],
  }));
  return [new Table({
    width: { size: 100, type: WidthType.PERCENTAGE },
    layout: TableLayoutType.FIXED,
    borders: allNoBorders,
    rows: [new TableRow({
      height: { value: 16838, rule: "exact" },
      children: [new TableCell({
        shading: { type: ShadingType.CLEAR, fill: C.bg }, borders: noBorders,
        verticalAlign: "top", children,
      })],
    })],
  })];
}

// ---------- Konten bab dikumpulkan di array BODY ----------
const BODY = [];
function add(...els) { for (const e of els) { if (Array.isArray(e)) BODY.push(...e); else BODY.push(e); } }
