<?php
/* The teacher report uses the same design as the Faculty Evaluation Summary
   (cover band, highlights, numbered sections, tables, bars), plus a few extras. */
require dirname(__DIR__) . '/Evaluation/style.php';
?>
<style>
/* ---------------- Teacher card on the cover ---------------- */

.teacher-card {
    margin-top: 16pt;
}

.teacher-card td {
    vertical-align: middle;
}

.avatar {
    width: 34pt;
    height: 22pt;
    padding: 6pt 0;
    border-radius: 8pt;
    background: #ffffff;
    color: #2b2170;
    font-size: 12pt;
    font-weight: bold;
    text-align: center;
    line-height: 22pt;
}

.teacher-name {
    font-size: 15pt;
    font-weight: bold;
    color: #ffffff;
    padding-left: 10pt;
}

.teacher-sub {
    font-size: 8pt;
    color: #cfc9f5;
    padding-left: 10pt;
    margin-top: 2pt;
}

/* ---------------- Score scale ---------------- */

.scale-labels td {
    font-size: 6.8pt;
    color: #8b87a0;
    padding-top: 3pt;
}

/* ---------------- Gap values ---------------- */

.gap-up   { color: #11683f; font-weight: bold; }
.gap-down { color: #b42318; font-weight: bold; }
.gap-even { color: #6b6780; font-weight: bold; }

/* ---------------- Student comments ---------------- */

.comment {
    border: 0.75pt solid #e4e1ee;
    border-left: 3pt solid #b9b0f0;
    border-radius: 5pt;
    background: #ffffff;
    padding: 7pt 11pt;
    margin-bottom: 6pt;
    page-break-inside: avoid;
}

.comment-num {
    font-size: 6.8pt;
    font-weight: bold;
    letter-spacing: 0.5pt;
    text-transform: uppercase;
    color: #8b87a0;
    margin-bottom: 2pt;
}

.comment-text {
    font-size: 9pt;
    line-height: 1.5;
    color: #2e2a3d;
}
</style>
