<?php

use App\helpers\AnalyticsHelpers;
use App\helpers\ReportViewHelpers as V;

/* 2 · Faculty performance: rating distribution and the full ranking. */

$ratingOrder = ['Outstanding', 'Very Satisfactory', 'Satisfactory', 'Fair', 'Poor'];
$ratingCounts = array_fill_keys($ratingOrder, 0);
foreach ($ranking as $teacher) {
    $ratingCounts[AnalyticsHelpers::adjectiveRating((float) ($teacher['mean_score'] ?? 0))]++;
}
$teacherTotal = count($ranking);

?>
<div class="section">
    <div class="keep">
        <?= $sectionHead(2, 'Faculty Performance', 'Teachers ranked by mean score (1.00 – 5.00), with the number of students who evaluated them.') ?>

        <div class="subhead" style="margin-top:4pt;">Rating distribution</div>
        <table class="bars">
            <?php foreach ($ratingCounts as $label => $count): ?>
                <?php $color = V::ratingColor($label); ?>
                <tr>
                    <td class="label"><span class="dot" style="background:<?= $color['text'] ?>;"></span><?= V::e($label) ?></td>
                    <td><?= $bar($teacherTotal > 0 ? ($count / $teacherTotal) * 100 : 0, $color['text']) ?></td>
                    <td class="count">
                        <?= $count ?> <span class="muted" style="font-weight:normal;">teacher<?= $count === 1 ? '' : 's' ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="subhead">Faculty ranking</div>
    <table class="data">
        <thead>
            <tr>
                <th class="center" style="width:8%;">Rank</th>
                <th style="width:14%;">Employee ID</th>
                <th style="width:27%;">Faculty name</th>
                <th class="center" style="width:13%;">Evaluators</th>
                <th style="width:16%;">Mean score</th>
                <th class="center" style="width:22%;">Rating</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$ranking): ?>
                <tr><td colspan="6" class="empty">No teacher has been evaluated in this period.</td></tr>
            <?php endif; ?>
            <?php foreach ($ranking as $i => $teacher): ?>
                <?php
                $rank = $i + 1;
                $score = (float) ($teacher['mean_score'] ?? 0);
                $rating = AnalyticsHelpers::adjectiveRating($score);
                $rankStyle = V::rankStyle($rank);
                $ratingStyle = V::ratingColor($rating);
                ?>
                <tr class="<?= $i % 2 ? 'alt' : '' ?>">
                    <td class="center">
                        <span class="rank" style="background:<?= $rankStyle['bg'] ?>;color:<?= $rankStyle['text'] ?>;border-color:<?= $rankStyle['border'] ?>;"><?= $rank ?></span>
                    </td>
                    <td class="mono"><?= V::e($teacher['employee_id'] ?? '') ?></td>
                    <td><strong><?= V::e($teacher['full_name'] ?? '') ?></strong></td>
                    <td class="center"><?= number_format((int) ($teacher['total_evaluated'] ?? 0)) ?></td>
                    <td>
                        <strong style="color:<?= $scoreColor($score) ?>;"><?= V::number($score) ?></strong>
                        <div style="margin-top:3pt;"><?= $bar(($score / 5) * 100, $scoreColor($score)) ?></div>
                    </td>
                    <td class="center">
                        <span class="pill" style="background:<?= $ratingStyle['bg'] ?>;color:<?= $ratingStyle['text'] ?>;border-color:<?= $ratingStyle['border'] ?>;"><?= V::e($rating) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
