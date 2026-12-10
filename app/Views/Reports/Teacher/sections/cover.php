<?php

use App\helpers\ReportViewHelpers as V;

/* Cover band with the teacher card, then the highlights strip. */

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

    <div class="report-title">Teacher Evaluation Report</div>

    <table class="teacher-card">
        <tr>
            <td style="width:34pt;"><div class="avatar"><?= V::e($initials ?: '?') ?></div></td>
            <td>
                <div class="teacher-name"><?= V::e($teacherName) ?></div>
                <div class="teacher-sub">
                    <?= $employeeId !== '' ? 'Employee ID ' . V::e($employeeId) : 'Faculty member' ?>
                </div>
            </td>
        </tr>
    </table>

    <div class="report-meta">
        <?php if ($academicYear !== ''): ?>
            <span class="chip">A.Y. <?= V::e($academicYear) ?></span>
        <?php endif; ?>
        <?php if ($semester !== ''): ?>
            <span class="chip"><?= V::e($semester) ?></span>
        <?php endif; ?>
        <span class="chip"><?= number_format($evaluators) ?> student<?= $evaluators === 1 ? '' : 's' ?> responded</span>
    </div>
</div>
<div class="cover-accent"></div>

<table class="highlights keep">
    <tr>
        <td class="first">
            <div class="hl-label">Overall mean score</div>
            <?php if ($hasScores): ?>
                <div class="hl-value"><?= V::number($score) ?> <small>/ 5.00</small></div>
                <div style="margin-top:5pt;">
                    <span class="pill" style="background:<?= $ratingStyle['bg'] ?>;color:<?= $ratingStyle['text'] ?>;border-color:<?= $ratingStyle['border'] ?>;"><?= V::e($rating) ?></span>
                </div>
            <?php else: ?>
                <div class="hl-value">&mdash;</div>
                <div class="hl-sub">No scores yet</div>
            <?php endif; ?>
        </td>
        <td>
            <div class="hl-label">Evaluators</div>
            <div class="hl-value"><?= number_format($evaluators) ?></div>
            <div class="hl-sub">Students who evaluated this teacher</div>
        </td>
        <td>
            <div class="hl-label">Strongest category</div>
            <?php if ($allCategoriesTied): ?>
                <div class="hl-date">All categories tied</div>
                <div class="hl-sub"><strong style="color:<?= $scoreColor($topScore) ?>;"><?= V::number($topScore) ?></strong> / 5.00 each</div>
            <?php elseif ($topCategory !== null): ?>
                <div class="hl-date">
                    <?= V::e($topCategory) ?>
                    <?php if (count($topTied) > 1): ?><span class="muted" style="font-weight:normal;">+<?= count($topTied) - 1 ?> tied</span><?php endif; ?>
                </div>
                <div class="hl-sub"><strong style="color:<?= $scoreColor($topScore) ?>;"><?= V::number($topScore) ?></strong> / 5.00</div>
            <?php else: ?>
                <div class="hl-date">&mdash;</div>
            <?php endif; ?>
        </td>
        <td>
            <div class="hl-label">Lowest category</div>
            <?php if ($allCategoriesTied && $bottomScore < $lowCategoryThreshold): ?>
                <div class="hl-date">All categories</div>
                <div class="hl-sub"><strong style="color:<?= $scoreColor($bottomScore) ?>;"><?= V::number($bottomScore) ?></strong> / 5.00 each, below <?= V::number($lowCategoryThreshold) ?></div>
            <?php elseif ($lowCategory !== null): ?>
                <div class="hl-date">
                    <?= V::e($lowCategory) ?>
                    <?php if (count($lowTied) > 1): ?><span class="muted" style="font-weight:normal;">+<?= count($lowTied) - 1 ?> tied</span><?php endif; ?>
                </div>
                <div class="hl-sub"><strong style="color:<?= $scoreColor($bottomScore) ?>;"><?= V::number($bottomScore) ?></strong> / 5.00</div>
            <?php elseif ($categoryScores): ?>
                <div class="hl-date">None</div>
                <div class="hl-sub">Every category scored <?= V::number($lowCategoryThreshold) ?> or higher</div>
            <?php else: ?>
                <div class="hl-date">&mdash;</div>
            <?php endif; ?>
        </td>
    </tr>
</table>

<?php if ($hasScores): ?>
    <!-- Where the overall mean sits on the 1.00 – 5.00 scale -->
    <div class="keep" style="margin-top:12pt;">
        <?= $bar((($score - 1) / 4) * 100, $ratingStyle['text']) ?>
        <table class="scale-labels">
            <tr>
                <td>1.00 Poor</td>
                <td class="center">3.00 Satisfactory</td>
                <td class="right">5.00 Outstanding</td>
            </tr>
        </table>
    </div>
<?php endif; ?>
