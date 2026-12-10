<?php

use App\helpers\ReportViewHelpers as V;

/* Question performance: strongest and weakest questions side by side,
   then every question with its score and gap from the overall mean. */

$sectionNumber++;

$questionTable = static function (array $questions, string $emptyText) use ($gap, $scoreColor): string {
    $html = '<table class="data"><thead><tr>'
        . '<th style="width:64%;">Question</th><th class="center" style="width:18%;">Score</th><th class="center" style="width:18%;">Gap</th>'
        . '</tr></thead><tbody>';
    if (!$questions) {
        $html .= '<tr><td colspan="3" class="empty">' . V::e($emptyText) . '</td></tr>';
    }
    foreach (array_values($questions) as $i => $question) {
        $value = (float) ($question['average_score'] ?? 0);
        $html .= '<tr class="' . ($i % 2 ? 'alt' : '') . '">'
            . '<td>' . V::e($question['question_text'] ?? '') . '</td>'
            . '<td class="center"><strong style="color:' . $scoreColor($value) . ';">' . V::number($value) . '</strong></td>'
            . '<td class="center">' . $gap($value) . '</td>'
            . '</tr>';
    }
    return $html . '</tbody></table>';
};

?>
<div class="section">
    <div class="keep">
        <?= $sectionHead($sectionNumber, 'Question Performance', 'Gap = question score minus your overall mean. Positive gaps are strengths.') ?>

        <table class="cols">
            <tr>
                <td>
                    <div class="col-head good"><span class="glyph">&#9650;</span>&nbsp; Strongest questions</div>
                    <?= $questionTable($strengths, 'No strongest questions are available.') ?>
                </td>
                <td class="gap"></td>
                <td>
                    <div class="col-head bad"><span class="glyph">&#9660;</span>&nbsp; Needs improvement</div>
                    <?= $questionTable($improvements, 'No areas for improvement were identified.') ?>
                </td>
            </tr>
        </table>
    </div>

    <?php if ($allQuestions): ?>
        <div class="subhead">All questions</div>
        <table class="data">
            <thead>
                <tr>
                    <th class="center" style="width:6%;">#</th>
                    <th style="width:52%;">Question</th>
                    <th style="width:22%;">Average score</th>
                    <th class="center" style="width:10%;">Score</th>
                    <th class="center" style="width:10%;">Gap</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_values($allQuestions) as $i => $question): ?>
                    <?php $value = (float) ($question['average_score'] ?? 0); ?>
                    <tr class="<?= $i % 2 ? 'alt' : '' ?>">
                        <td class="center muted"><?= $i + 1 ?></td>
                        <td><?= V::e($question['question_text'] ?? '') ?></td>
                        <td><?= $bar(($value / 5) * 100, $scoreColor($value)) ?></td>
                        <td class="center"><strong style="color:<?= $scoreColor($value) ?>;"><?= V::number($value) ?></strong></td>
                        <td class="center"><?= $gap($value) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
