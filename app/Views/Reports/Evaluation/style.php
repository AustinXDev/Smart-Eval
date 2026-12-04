<style>
/* ================================================================
   Faculty Evaluation Summary (Dompdf, A4 portrait)
   Dompdf supports CSS 2.1 only: layout uses tables, not flex/grid.
   ================================================================ */

/* Page margins leave room for the footer drawn by sections/footer.php.
   The cover band uses negative margins to bleed to the page edges. */
@page {
    size: A4;
    margin: 40pt 38pt 56pt 38pt;
}

/* No "*" reset: Dompdf applies it to the page box too, which wipes the @page margins. */
body, div, p, span, table, img {
    margin: 0;
    padding: 0;
}

/* Arial in Dompdf has no ▲ ▼ glyphs. */
.glyph {
    font-family: "DejaVu Sans", sans-serif;
    font-size: 0.85em;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 9.5pt;
    line-height: 1.4;
    color: #1f1b2e;
    background: #ffffff;
}

table {
    width: 100%;
    border-collapse: collapse;
}

thead {
    display: table-header-group;
}

.muted { color: #6b6780; }
.center { text-align: center; }
.right { text-align: right; }
.nowrap { white-space: nowrap; }
.keep { page-break-inside: avoid; }

/* ---------------- Cover band ---------------- */

.cover {
    margin: -40pt -38pt 0 -38pt;
    background: #2b2170;
    color: #ffffff;
    padding: 26pt 38pt 24pt 38pt;
}

.cover-top td {
    vertical-align: middle;
}

.cover-logo {
    width: 40pt;
    height: 40pt;
}

.school-name {
    font-size: 11pt;
    font-weight: bold;
    color: #ffffff;
}

.school-addr {
    font-size: 7.5pt;
    color: #cfc9f5;
    margin-top: 2pt;
}

.cover-tag {
    font-size: 7pt;
    font-weight: bold;
    letter-spacing: 1pt;
    text-transform: uppercase;
    color: #cfc9f5;
}

.report-title {
    font-size: 22pt;
    font-weight: bold;
    color: #ffffff;
    margin-top: 20pt;
    line-height: 1.15;
}

.report-meta {
    margin-top: 10pt;
}

.chip {
    display: inline-block;
    font-size: 7.5pt;
    font-weight: bold;
    padding: 3pt 8pt;
    margin-right: 4pt;
    border-radius: 9pt;
    background: #3d3189;
    color: #ffffff;
    border: 0.75pt solid #5a4cb4;
}

.chip-final { background: #e7f6ee; color: #11683f; border-color: #a7dcbf; }
.chip-live  { background: #fff4e0; color: #8a5300; border-color: #f2c77a; }

.cover-accent {
    margin: 0 -38pt;
    height: 3pt;
    background: #7c6cf0;
}

/* ---------------- Highlights strip ---------------- */

.highlights {
    margin-top: 16pt;
    border: 0.75pt solid #e4e1ee;
    border-radius: 8pt;
}

.highlights td {
    width: 25%;
    padding: 12pt 14pt;
    vertical-align: top;
    border-left: 0.75pt solid #eceaf3;
}

.highlights td.first {
    border-left: none;
    background: #f5f3fd;
    border-radius: 8pt 0 0 8pt;
}

.hl-label {
    font-size: 6.8pt;
    font-weight: bold;
    letter-spacing: 0.6pt;
    text-transform: uppercase;
    color: #6b6780;
}

.hl-value {
    font-size: 19pt;
    font-weight: bold;
    color: #2b2170;
    margin-top: 4pt;
    line-height: 1.1;
}

.hl-value small {
    font-size: 9pt;
    color: #8b87a0;
    font-weight: normal;
}

.hl-sub {
    font-size: 7.5pt;
    color: #6b6780;
    margin-top: 3pt;
}

.hl-date {
    font-size: 9pt;
    font-weight: bold;
    color: #1f1b2e;
    margin-top: 5pt;
}

.pill {
    display: inline-block;
    font-size: 7pt;
    font-weight: bold;
    padding: 2pt 7pt;
    border-radius: 8pt;
    border: 0.75pt solid;
    white-space: nowrap;
}

.trend-up   { color: #11683f; }
.trend-down { color: #b42318; }

/* ---------------- Sections ---------------- */

.section {
    margin-top: 20pt;
}

.section-head {
    page-break-after: avoid;
    margin-bottom: 8pt;
}

.section-head td {
    vertical-align: middle;
}

.section-num {
    width: 20pt;
    height: 10pt;
    padding: 5pt 0;
    border-radius: 5pt;
    background: #2b2170;
    color: #ffffff;
    font-size: 8.5pt;
    font-weight: bold;
    text-align: center;
    line-height: 10pt;
}

.section-title {
    font-size: 12.5pt;
    font-weight: bold;
    color: #1f1b2e;
    padding-left: 8pt;
}

.section-desc {
    font-size: 8pt;
    color: #6b6780;
    padding-left: 8pt;
}

.subhead {
    font-size: 7.5pt;
    font-weight: bold;
    letter-spacing: 0.6pt;
    text-transform: uppercase;
    color: #4c3bb0;
    margin: 12pt 0 6pt;
    page-break-after: avoid;
}

/* ---------------- KPI cards ---------------- */

.kpis td.gap {
    width: 2%;
}

.kpi {
    width: 23.5%;
    border: 0.75pt solid #e4e1ee;
    border-radius: 7pt;
    padding: 10pt 11pt;
    vertical-align: top;
    background: #ffffff;
}

.kpi-bar {
    height: 2.5pt;
    border-radius: 2pt;
    margin-bottom: 8pt;
}

.kpi-value {
    font-size: 17pt;
    font-weight: bold;
    line-height: 1.1;
    margin-top: 3pt;
}

/* ---------------- Bars ---------------- */

.track {
    height: 6pt;
    background: #eeecf4;
    border-radius: 3pt;
}

.fill {
    height: 6pt;
    border-radius: 3pt;
}

.stack {
    margin-top: 12pt;
    border-radius: 4pt;
}

.stack td {
    height: 9pt;
    padding: 0;
}

.legend {
    margin-top: 6pt;
    font-size: 7.5pt;
    color: #6b6780;
}

.dot {
    display: inline-block;
    width: 6pt;
    height: 6pt;
    border-radius: 3pt;
    margin-right: 3pt;
}

.legend span.item {
    margin-right: 12pt;
}

/* ---------------- Data tables ---------------- */

/* table-layout: fixed lets Dompdf repeat <thead> on every page of a long table. */
.data {
    border: 0.75pt solid #e4e1ee;
    table-layout: fixed;
}

.data thead tr {
    page-break-after: avoid;
}

.data th {
    background: #f5f3fd;
    color: #4c3bb0;
    font-size: 6.8pt;
    font-weight: bold;
    letter-spacing: 0.5pt;
    text-transform: uppercase;
    text-align: left;
    padding: 7pt 9pt;
    border-bottom: 0.75pt solid #e4e1ee;
}

.data td {
    padding: 7pt 9pt;
    font-size: 8.8pt;
    border-bottom: 0.75pt solid #f0eef5;
    vertical-align: middle;
}

.data tr.alt td {
    background: #fbfaff;
}

.data tr {
    page-break-inside: avoid;
}

.rank {
    display: inline-block;
    width: 17pt;
    height: 17pt;
    line-height: 17pt;
    border-radius: 9pt;
    font-size: 8pt;
    font-weight: bold;
    text-align: center;
    border: 0.75pt solid;
}

.mono {
    font-family: "Courier New", monospace;
    font-size: 8pt;
    color: #6b6780;
}

.empty {
    padding: 14pt 9pt;
    text-align: center;
    color: #8b87a0;
    font-style: italic;
}

/* ---------------- Rating distribution & bar rows ---------------- */

.bars td {
    padding: 4pt 0;
    vertical-align: middle;
    font-size: 8.5pt;
}

.bars td.label {
    width: 30%;
    padding-right: 8pt;
}

.bars td.count {
    width: 16%;
    text-align: right;
    font-weight: bold;
    padding-left: 8pt;
}

/* ---------------- Question columns ---------------- */

.cols > tbody > tr > td {
    width: 49%;
    vertical-align: top;
}

.cols > tbody > tr > td.gap {
    width: 2%;
}

.col-head {
    font-size: 7.5pt;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5pt;
    padding: 6pt 9pt;
    border: 0.75pt solid;
    border-bottom: none;
    border-radius: 6pt 6pt 0 0;
}

.col-head.good { background: #e7f6ee; color: #11683f; border-color: #a7dcbf; }
.col-head.bad  { background: #fdecea; color: #b42318; border-color: #f4b7b0; }

/* ---------------- Insights ---------------- */

.insights {
    border: 0.75pt solid #e4e1ee;
    border-left: 3pt solid #4c3bb0;
    border-radius: 6pt;
    background: #fbfaff;
    padding: 4pt 14pt 10pt;
}

.insight {
    padding-top: 9pt;
    page-break-inside: avoid;
}

.insight + .insight {
    border-top: 0.75pt solid #eceaf3;
    margin-top: 9pt;
}

.insight-label {
    font-size: 7.2pt;
    font-weight: bold;
    letter-spacing: 0.5pt;
    text-transform: uppercase;
    color: #4c3bb0;
    margin-bottom: 3pt;
}

.insight-body {
    font-size: 9pt;
    line-height: 1.55;
    color: #2e2a3d;
}

.note {
    border: 0.75pt dashed #d6d2e6;
    border-radius: 6pt;
    padding: 10pt 12pt;
    font-size: 8.5pt;
    color: #6b6780;
}

</style>
