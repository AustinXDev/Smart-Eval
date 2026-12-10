<?php

/**
 * Individual Teacher Evaluation Report (PDF).
 * Rendered by ReportService::generateIndiviudalTeacherReport() with Dompdf.
 * $data comes from TeacherReportService::getIndividualTeacherReport():
 *   info, categories, questions (all / strenghts / areas_for_improvement), insights, comments, meta.
 */

use App\helpers\AnalyticsHelpers;
use App\helpers\ReportViewHelpers as V;

$data = is_array($data ?? null) ? $data : [];
$info = is_array($data['info'] ?? null) ? $data['info'] : [];
$meta = is_array($data['meta'] ?? null) ? $data['meta'] : [];
$period = is_array($data['period'] ?? null) ? $data['period'] : [];
$categories = is_array($data['categories'] ?? null) ? $data['categories'] : [];
$questionData = is_array($data['questions'] ?? null) ? $data['questions'] : [];
$insights = is_array($data['insights'] ?? null) ? $data['insights'] : [];
$comments = array_values(array_filter(
    is_array($data['comments'] ?? null) ? $data['comments'] : [],
    static fn ($c) => trim((string) $c) !== ''
));

// ---------------------------------------------------------------- teacher & period
$teacherName = (string) ($info['full_name'] ?? $meta['teacher'] ?? 'Teacher');
$employeeId = (string) ($info['employee_id'] ?? '');
$academicYear = (string) ($period['academic_year'] ?? $meta['period'] ?? '');
$semester = (string) ($period['semester'] ?? $meta['semester'] ?? '');

$initials = strtoupper(implode('', array_map(
    static fn ($part) => mb_substr($part, 0, 1),
    array_slice(preg_split('/\s+/', trim($teacherName)) ?: [], 0, 2)
)));

// ---------------------------------------------------------------- scores
$score = (float) ($info['average_score'] ?? 0);
$evaluators = (int) ($info['total_evaluated'] ?? $meta['valid_student_count'] ?? 0);
$hasScores = $score > 0 && $evaluators > 0;
$rating = AnalyticsHelpers::adjectiveRating($score);
$ratingStyle = V::ratingColor($rating);

$scoreColor = static fn (float $s): string => V::ratingColor(AnalyticsHelpers::adjectiveRating($s))['text'];

// Strongest / weakest category (for the highlights strip).
$categoryScores = [];
foreach ($categories as $category) {
    $categoryScores[(string) ($category['category'] ?? 'Uncategorized')] = (float) ($category['average_score'] ?? 0);
}
arsort($categoryScores);

// A category only counts as "lowest" when it scores below 3.00 (below Satisfactory).
$lowCategoryThreshold = 3.0;

$topScore = $categoryScores ? round((float) reset($categoryScores), 2) : null;
$bottomScore = $categoryScores ? round((float) end($categoryScores), 2) : null;
// Every category has the same score: no single strongest or lowest one.
$allCategoriesTied = count($categoryScores) > 1 && $topScore === $bottomScore;

// Categories sharing the top / bottom score (shown as "+N tied").
$topTied = array_keys(array_filter($categoryScores, static fn ($s) => round($s, 2) === $topScore));
$lowTied = array_keys(array_filter($categoryScores, static fn ($s) => round($s, 2) === $bottomScore));

$topCategory = $categoryScores && !$allCategoriesTied ? $topTied[0] : null;
$lowCategory = !$allCategoriesTied && $categoryScores && $bottomScore < $lowCategoryThreshold
    ? $lowTied[0]
    : null;

// The service spells this key "strenghts"; accept both.
$strengths = $questionData['strengths'] ?? $questionData['strenghts'] ?? [];
$improvements = $questionData['areas_for_improvement'] ?? [];
$allQuestions = $questionData['all'] ?? [];

// ---------------------------------------------------------------- shared view helpers
$bar = static function (float $percent, string $color): string {
    $percent = max(0, min(100, $percent));
    $fill = $percent > 0
        ? '<div class="fill" style="width:' . round($percent, 1) . '%;background:' . $color . ';"></div>'
        : '';
    return '<div class="track">' . $fill . '</div>';
};

$sectionHead = static function (int $number, string $title, string $description): string {
    return '<table class="section-head"><tr>'
        . '<td style="width:20pt;"><div class="section-num">' . $number . '</div></td>'
        . '<td><div class="section-title">' . V::e($title) . '</div>'
        . '<div class="section-desc">' . V::e($description) . '</div></td>'
        . '</tr></table>';
};

/** "+0.12" / "−0.30" compared with the teacher's overall mean. */
$gap = static function (float $value) use ($score): string {
    $diff = round($value - $score, 2);
    $class = $diff > 0 ? 'gap-up' : ($diff < 0 ? 'gap-down' : 'gap-even');
    return '<span class="' . $class . '">' . sprintf('%+.2f', $diff) . '</span>';
};

$sectionNumber = 0;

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
    <title>Teacher Evaluation Report</title>
    <?php require __DIR__ . '/style.php'; ?>
</head>
<body>

    <?php require __DIR__ . '/sections/cover.php'; ?>

    <?php require __DIR__ . '/sections/category-performance.php'; ?>

    <?php require __DIR__ . '/sections/question-gap-analysis.php'; ?>

    <?php require __DIR__ . '/sections/insights.php'; ?>

    <?php require __DIR__ . '/sections/comments.php'; ?>

</body>
</html>
