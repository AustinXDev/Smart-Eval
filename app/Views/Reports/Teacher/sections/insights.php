<?php

use App\helpers\ReportViewHelpers as V;

/* Evaluation insights: the written findings from TeacherReportService. */

$groups = [
    'strengths' => 'Strengths',
    'improvements' => 'Areas for improvement',
    'patterns' => 'Performance patterns',
];
$hasInsights = !empty($insights['overall']) || !empty($insights['neutral']);
foreach (array_keys($groups) as $key) {
    $hasInsights = $hasInsights || (!empty($insights[$key]) && is_array($insights[$key]));
}

$sectionNumber++;

?>
<div class="section">
    <?= $sectionHead($sectionNumber, 'Evaluation Insights', 'What the results above mean, in plain language.') ?>

    <?php if (!$hasInsights): ?>
        <div class="note keep">No insights are available for this evaluation.</div>
    <?php else: ?>
        <div class="insights">
            <?php if (!empty($insights['overall'])): ?>
                <div class="insight">
                    <div class="insight-label">Overall performance</div>
                    <p class="insight-body"><?= V::e($insights['overall']) ?></p>
                </div>
            <?php endif; ?>

            <?php foreach ($groups as $key => $label): ?>
                <?php if (!empty($insights[$key]) && is_array($insights[$key])): ?>
                    <div class="insight">
                        <div class="insight-label"><?= V::e($label) ?></div>
                        <?php foreach ($insights[$key] as $finding): ?>
                            <p class="insight-body" style="margin-bottom:3pt;"><?= V::e($finding) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php if (!empty($insights['neutral'])): ?>
                <div class="insight">
                    <p class="insight-body muted"><?= V::e($insights['neutral']) ?></p>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
