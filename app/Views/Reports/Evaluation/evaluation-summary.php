<?php

/**
 * Faculty Evaluation Summary (PDF).
 * Rendered by ReportService::generateFacultySummaryPDF() with Dompdf.
 * $data is the analytics bundle (AnalyticsService::getAnalyticsBundle).
 */

use App\helpers\AnalyticsHelpers;
use App\helpers\ReportViewHelpers as V;

$period = $data['period'] ?? [];
$funnel = $data['funnel'] ?? [];
$ranking = $data['teacher_ranking'] ?? [];

// ---------------------------------------------------------------- period
$department = strtolower((string) ($period['target_dept'] ?? ''));
$departmentLabel = match ($department) {
    'shs' => 'Senior High School',
    'college' => 'College',
    default => ucfirst($department),
};
$isClosed = (bool) ($data['is_closed'] ?? $period['is_closed'] ?? false);

$formatDate = static function (?string $value): string {
    $time = $value ? strtotime($value) : false;
    return $time ? date('M j, Y', $time) : '—';
};

// ---------------------------------------------------------------- scores
$trend = array_values($data['mean_score_trend'] ?? []);
$current = $trend ? $trend[count($trend) - 1] : [];
$previous = count($trend) > 1 ? $trend[count($trend) - 2] : [];

$average = (float) ($current['final_average'] ?? $period['final_average'] ?? 0);
$previousAverage = (float) ($previous['final_average'] ?? 0);
// No teacher scored yet (e.g. a period that just opened): show "—", not "0.00 · Poor".
$hasScores = $average > 0 && !empty($ranking);
$hasPrevious = $hasScores && $previousAverage > 0;
$change = $hasPrevious ? $average - $previousAverage : 0.0;

$overallRating = AnalyticsHelpers::adjectiveRating($average);
$overallColor = V::ratingColor($overallRating);

// ---------------------------------------------------------------- participation
$enrolled = (int) ($funnel['total_enrolled'] ?? 0);
$completed = (int) ($funnel['total_completed'] ?? 0);
$incomplete = (int) ($funnel['total_incomplete'] ?? 0);
$unresponsive = (int) ($funnel['total_unresponsive'] ?? 0);
$share = static fn (int $n): float => $enrolled > 0 ? ($n / $enrolled) * 100 : 0.0;
$completionRate = (int) round($share($completed));

// ---------------------------------------------------------------- shared view helpers
$scoreColor = static fn (float $score): string => V::ratingColor(AnalyticsHelpers::adjectiveRating($score))['text'];

/** Horizontal bar (0–100%). */
$bar = static function (float $percent, string $color): string {
    $percent = max(0, min(100, $percent));
    $fill = $percent > 0
        ? '<div class="fill" style="width:' . round($percent, 1) . '%;background:' . $color . ';"></div>'
        : '';
    return '<div class="track">' . $fill . '</div>';
};

/** Numbered section heading. */
$sectionHead = static function (int $number, string $title, string $description): string {
    return '<table class="section-head"><tr>'
        . '<td style="width:20pt;"><div class="section-num">' . $number . '</div></td>'
        . '<td><div class="section-title">' . V::e($title) . '</div>'
        . '<div class="section-desc">' . V::e($description) . '</div></td>'
        . '</tr></table>';
};

// ---------------------------------------------------------------- logo
$logo = '';
$logoPath = BASE_PATH . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'assets'
    . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'aite-logo.png';
if (is_file($logoPath)) {
    $logo = 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath));
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Faculty Evaluation Summary</title>
    <?php require __DIR__ . '/style.php'; ?>
</head>
<body>

    <?php require __DIR__ . '/sections/cover.php'; ?>

    <?php require __DIR__ . '/sections/participation.php'; ?>

    <?php require __DIR__ . '/sections/year-participation.php'; ?>

    <?php require __DIR__ . '/sections/faculty-ranking.php'; ?>

    <?php require __DIR__ . '/sections/category-performance.php'; ?>

    <?php require __DIR__ . '/sections/question-performance.php'; ?>

    <?php require __DIR__ . '/sections/insight.php'; ?>

</body>
</html>
