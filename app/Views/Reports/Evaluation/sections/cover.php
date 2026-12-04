<?php

use App\helpers\ReportViewHelpers as V;

/* Cover band + highlights strip. Variables come from evaluation-summary.php. */

?>
<div class="cover">
    <table class="cover-top">
        <tr>
            <?php if ($logo !== ''): ?>
                <td style="width:48pt;"><img class="cover-logo" src="<?= V::e($logo) ?>" alt=""></td>
            <?php endif; ?>
            <td>
                <div class="school-name">Asian Institute of Technology and Education</div>
                <div class="school-addr">Gret-Fisico Bldg., Maharlika Highway, Lumingon, Tiaong, Quezon</div>
            </td>
            <td class="right" style="width:120pt;">
                <div class="cover-tag">Smart-Eval Report</div>
            </td>
        </tr>
    </table>

    <div class="report-title">Faculty Evaluation Summary</div>

    <div class="report-meta">
        <span class="chip"><?= V::e($departmentLabel) ?></span>
        <span class="chip">A.Y. <?= V::e($period['academic_year'] ?? '—') ?></span>
        <span class="chip"><?= V::e($period['semester'] ?? '—') ?></span>
        <?php if ($isClosed): ?>
            <span class="chip chip-final">Final results</span>
        <?php else: ?>
            <span class="chip chip-live">Preliminary · evaluation in progress</span>
        <?php endif; ?>
    </div>
</div>
<div class="cover-accent"></div>

<table class="highlights keep">
    <tr>
        <td class="first">
            <div class="hl-label">Overall mean score</div>
            <?php if ($hasScores): ?>
                <div class="hl-value"><?= V::number($average) ?> <small>/ 5.00</small></div>
                <div style="margin-top:5pt;">
                    <span class="pill" style="background:<?= $overallColor['bg'] ?>;color:<?= $overallColor['text'] ?>;border-color:<?= $overallColor['border'] ?>;">
                        <?= V::e($overallRating) ?>
                    </span>
                </div>
            <?php else: ?>
                <div class="hl-value">&mdash;</div>
                <div class="hl-sub">No scores yet</div>
            <?php endif; ?>
            <?php if ($hasPrevious): ?>
                <div class="hl-sub <?= $change >= 0 ? 'trend-up' : 'trend-down' ?>">
                    <span class="glyph"><?= $change >= 0 ? '&#9650;' : '&#9660;' ?></span> <?= $change >= 0 ? '+' : '' ?><?= V::number($change) ?> vs previous period
                </div>
            <?php endif; ?>
        </td>
        <td>
            <div class="hl-label">Completion rate</div>
            <div class="hl-value"><?= $completionRate ?>%</div>
            <div class="hl-sub"><?= number_format($completed) ?> of <?= number_format($enrolled) ?> students finished</div>
        </td>
        <td>
            <div class="hl-label">Teachers evaluated</div>
            <div class="hl-value"><?= number_format(count($ranking)) ?></div>
            <div class="hl-sub">Faculty with at least one evaluation</div>
        </td>
        <td>
            <div class="hl-label">Evaluation window</div>
            <div class="hl-date"><?= V::e($formatDate($period['start_date'] ?? null)) ?></div>
            <div class="hl-sub">to</div>
            <div class="hl-date" style="margin-top:2pt;"><?= V::e($formatDate($period['end_date'] ?? null)) ?></div>
        </td>
    </tr>
</table>
