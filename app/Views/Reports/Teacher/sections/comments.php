<?php

use App\helpers\ReportViewHelpers as V;

/* Student comments, shown as written (anonymous). */

$sectionNumber++;

?>
<div class="section">
    <?= $sectionHead(
        $sectionNumber,
        'Student Comments',
        $comments
            ? count($comments) . ' anonymous comment' . (count($comments) === 1 ? '' : 's') . ' from students, shown as written.'
            : 'Anonymous comments from students.'
    ) ?>

    <?php if (!$comments): ?>
        <div class="note keep">No student comments were provided for this evaluation period.</div>
    <?php else: ?>
        <?php foreach ($comments as $i => $comment): ?>
            <div class="comment">
                <div class="comment-num">Comment <?= $i + 1 ?></div>
                <div class="comment-text"><?= nl2br(V::e((string) $comment)) ?></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
