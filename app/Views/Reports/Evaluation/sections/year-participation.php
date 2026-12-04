<?php

use App\helpers\ReportViewHelpers as V;

/* Participation by year level (part of section 1). */

$yearRows = $data['year_participation'] ?? [];

$yearLabel = static function ($level) use ($department): string {
    $level = trim((string) $level);
    if ($level !== '' && ctype_digit($level)) {
        return ($department === 'shs' ? 'Grade ' : 'Year ') . $level;
    }
    return $level !== '' ? $level : '—';
};

?>
<div class="keep">
    <div class="subhead">By year level</div>

    <table class="data">
        <thead>
            <tr>
                <th style="width:24%;">Year level</th>
                <th class="center" style="width:14%;">Finished</th>
                <th class="center" style="width:16%;">Not finished</th>
                <th style="width:46%;">Completion</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$yearRows): ?>
                <tr><td colspan="4" class="empty">No year-level data for this period.</td></tr>
            <?php endif; ?>
            <?php foreach ($yearRows as $i => $row): ?>
                <?php
                $finished = (int) ($row['total_finished'] ?? 0);
                $notFinished = (int) ($row['total_not_finished'] ?? 0);
                $total = $finished + $notFinished;
                $rate = $total > 0 ? ($finished / $total) * 100 : 0;
                ?>
                <tr class="<?= $i % 2 ? 'alt' : '' ?>">
                    <td><strong><?= V::e($yearLabel($row['year_level'] ?? '')) ?></strong></td>
                    <td class="center" style="color:#11683f;font-weight:bold;"><?= number_format($finished) ?></td>
                    <td class="center" style="color:#b42318;"><?= number_format($notFinished) ?></td>
                    <td>
                        <table>
                            <tr>
                                <td style="padding:0;border:none;background:transparent;"><?= $bar($rate, '#4c3bb0') ?></td>
                                <td style="padding:0 0 0 8pt;border:none;background:transparent;width:30pt;" class="right"><strong><?= round($rate) ?>%</strong></td>
                            </tr>
                        </table>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
