<?php

use App\helpers\ReportViewHelpers as V;

/* 4 · Question performance: highest- and lowest-rated questions side by side. */

$breakdown = $data['question_breakdown'] ?? [];

$questionTable = static function (array $questions, string $emptyText, string $color): string {
    $html = '<table class="data"><thead><tr><th style="width:80%;">Question</th><th class="center" style="width:20%;">Avg.</th></tr></thead><tbody>';
    if (!$questions) {
        $html .= '<tr><td colspan="2" class="empty">' . V::e($emptyText) . '</td></tr>';
    }
    foreach (array_values($questions) as $i => $question) {
        $html .= '<tr class="' . ($i % 2 ? 'alt' : '') . '">'
            . '<td>' . V::e($question['question'] ?? '') . '</td>'
            . '<td class="center"><strong style="color:' . $color . ';">' . V::number($question['score'] ?? 0) . '</strong></td>'
            . '</tr>';
    }
    return $html . '</tbody></table>';
};

?>
<div class="section keep">
    <?= $sectionHead(4, 'Question Performance', 'The questions students rated highest and lowest in this period.') ?>

    <table class="cols">
        <tr>
            <td>
                <div class="col-head good"><span class="glyph">&#9650;</span>&nbsp; Top rated</div>
                <?= $questionTable($breakdown['strengths'] ?? [], 'No top questions identified.', '#11683f') ?>
            </td>
            <td class="gap"></td>
            <td>
                <div class="col-head bad"><span class="glyph">&#9660;</span>&nbsp; Needs improvement</div>
                <?= $questionTable($breakdown['weaknesses'] ?? [], 'No improvement areas identified.', '#b42318') ?>
            </td>
        </tr>
    </table>
</div>
