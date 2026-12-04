<?php

/* 1 · Participation: KPI cards and a stacked completion bar. */

$participationCards = [
    ['Enrolled students', $enrolled, 'Expected to evaluate', '#2b2170', '#7c6cf0', null],
    ['Completed', $completed, 'Submitted every evaluation', '#11683f', '#22a06b', $share($completed)],
    ['Incomplete', $incomplete, 'Started, some remaining', '#8a5300', '#f5a524', $share($incomplete)],
    ['Unresponsive', $unresponsive, 'No submission yet', '#b42318', '#f04438', $share($unresponsive)],
];

?>
<div class="section keep">
    <?= $sectionHead(1, 'Participation', 'How many enrolled students completed their teacher evaluations.') ?>

    <table class="kpis">
        <tr>
            <?php foreach ($participationCards as $index => [$label, $value, $hint, $ink, $accent, $pct]): ?>
                <?php if ($index > 0): ?><td class="gap"></td><?php endif; ?>
                <td class="kpi">
                    <div class="kpi-bar" style="background:<?= $accent ?>;"></div>
                    <div class="hl-label"><?= $label ?></div>
                    <div class="kpi-value" style="color:<?= $ink ?>;"><?= number_format($value) ?></div>
                    <div class="hl-sub">
                        <?= $hint ?><?php if ($pct !== null && $enrolled > 0): ?> · <strong><?= round($pct) ?>%</strong><?php endif; ?>
                    </div>
                </td>
            <?php endforeach; ?>
        </tr>
    </table>

    <?php if ($enrolled > 0): ?>
        <table class="stack">
            <tr>
                <?php foreach ([[$completed, '#22a06b'], [$incomplete, '#f5a524'], [$unresponsive, '#f04438']] as [$count, $color]): ?>
                    <?php if ($count > 0): ?>
                        <td style="width:<?= round($share($count), 2) ?>%;background:<?= $color ?>;"></td>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tr>
        </table>
        <div class="legend">
            <span class="item"><span class="dot" style="background:#22a06b;"></span>Completed <?= round($share($completed)) ?>%</span>
            <span class="item"><span class="dot" style="background:#f5a524;"></span>Incomplete <?= round($share($incomplete)) ?>%</span>
            <span class="item"><span class="dot" style="background:#f04438;"></span>Unresponsive <?= round($share($unresponsive)) ?>%</span>
        </div>
    <?php endif; ?>
</div>
