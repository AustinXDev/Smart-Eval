<?php

use App\helpers\AnalyticsHelpers;
use App\helpers\ReportViewHelpers as V;

/* 3 · Category performance: average score per questionnaire category. */

$categories = $data['category_performance'] ?? [];

?>
<div class="section keep">
    <?= $sectionHead(3, 'Category Performance', 'Average score for each questionnaire category across all teachers.') ?>

    <table class="data">
        <thead>
            <tr>
                <th style="width:34%;">Category</th>
                <th style="width:40%;">Average score</th>
                <th class="center" style="width:10%;">Score</th>
                <th class="center" style="width:16%;">Rating</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$categories): ?>
                <tr><td colspan="4" class="empty">No category scores for this period.</td></tr>
            <?php endif; ?>
            <?php foreach ($categories as $i => $category): ?>
                <?php
                $score = (float) ($category['average_score'] ?? 0);
                $rating = AnalyticsHelpers::adjectiveRating($score);
                $style = V::ratingColor($rating);
                ?>
                <tr class="<?= $i % 2 ? 'alt' : '' ?>">
                    <td><strong><?= V::e($category['category'] ?? '') ?></strong></td>
                    <td><?= $bar(($score / 5) * 100, $scoreColor($score)) ?></td>
                    <td class="center"><strong style="color:<?= $scoreColor($score) ?>;"><?= V::number($score) ?></strong></td>
                    <td class="center">
                        <span class="pill" style="background:<?= $style['bg'] ?>;color:<?= $style['text'] ?>;border-color:<?= $style['border'] ?>;"><?= V::e($rating) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
