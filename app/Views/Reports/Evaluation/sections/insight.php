<?php

use App\helpers\InsightHelpers;
use App\helpers\ReportViewHelpers as V;

/* 5 · Insights: written summary, only once the period is closed (results are final). */

$yearRows = $data['year_participation'] ?? [];
$categories = $data['category_performance'] ?? [];
$breakdown = $data['question_breakdown'] ?? [];
$teacherSummary = V::summarizeTeacherPerformace($ranking);
$trendPhrase = InsightHelpers::trendWording($hasPrevious, $average, $previousAverage);

?>
<div class="section">
    <?= $sectionHead(5, 'Key Insights', 'A written summary of the results above.') ?>

    <?php if (!$isClosed): ?>
        <div class="note keep">
            This evaluation period is still in progress, so the numbers in this report may change.
            Written insights are added once the period closes and the results are final.
        </div>
    <?php else: ?>
        <div class="insights">
            <div class="insight">
                <div class="insight-label">Overall performance</div>
                <p class="insight-body">
                    The faculty achieved an overall mean score of
                    <strong><?= V::number($average) ?></strong> (<em><?= V::e($overallRating) ?></em>)
                    for this evaluation cycle, <?= $trendPhrase ?>.
                </p>
            </div>

            <div class="insight">
                <div class="insight-label">Evaluation participation</div>
                <p class="insight-body">
                    Student participation recorded a completion rate of <strong><?= $completionRate ?>%</strong>,
                    with <strong><?= number_format($completed) ?></strong> of <strong><?= number_format($enrolled) ?></strong>
                    enrolled students fully submitting their evaluations.
                    <?php if ($yearRows): ?>
                        <?= InsightHelpers::yearParticipationInsights($yearRows) ?>
                    <?php endif; ?>
                </p>
            </div>

            <?php if ($teacherSummary): ?>
                <div class="insight">
                    <div class="insight-label">Faculty performance</div>
                    <p class="insight-body"><?= InsightHelpers::teacherPerformanceInsights($teacherSummary) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($categories): ?>
                <div class="insight">
                    <div class="insight-label">Category performance</div>
                    <p class="insight-body"><?= InsightHelpers::categoryPerformanceInsights($categories) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($breakdown): ?>
                <div class="insight">
                    <div class="insight-label">Question-level performance</div>
                    <p class="insight-body"><?= InsightHelpers::questionPerformanceInsights($breakdown) ?></p>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
