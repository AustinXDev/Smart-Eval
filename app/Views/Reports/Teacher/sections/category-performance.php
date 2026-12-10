<?php

use App\helpers\AnalyticsHelpers;
use App\helpers\ReportViewHelpers as V;

/* Category performance: each category against the teacher's overall mean. */

$sectionNumber++;

?>
<div class="section keep">
    <?= $sectionHead($sectionNumber, 'Category Performance', 'Average score for each questionnaire category, compared with your overall mean.') ?>

    <table class="data">
        <thead>
            <tr>
                <th style="width:28%;">Category</th>
                <th style="width:27%;">Average score</th>
                <th class="center" style="width:10%;">Score</th>
                <th class="center nowrap" style="width:14%;">vs overall</th>
                <th class="center" style="width:21%;">Rating</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$categories): ?>
                <tr><td colspan="5" class="empty">No category results are available for this evaluation.</td></tr>
            <?php endif; ?>
            <?php foreach ($categories as $i => $category): ?>
                <?php
                $value = (float) ($category['average_score'] ?? 0);
                $label = AnalyticsHelpers::adjectiveRating($value);
                $style = V::ratingColor($label);
                ?>
                <tr class="<?= $i % 2 ? 'alt' : '' ?>">
                    <td><strong><?= V::e($category['category'] ?? 'Uncategorized') ?></strong></td>
                    <td><?= $bar(($value / 5) * 100, $scoreColor($value)) ?></td>
                    <td class="center"><strong style="color:<?= $scoreColor($value) ?>;"><?= V::number($value) ?></strong></td>
                    <td class="center"><?= $gap($value) ?></td>
                    <td class="center">
                        <span class="pill" style="background:<?= $style['bg'] ?>;color:<?= $style['text'] ?>;border-color:<?= $style['border'] ?>;"><?= V::e($label) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
