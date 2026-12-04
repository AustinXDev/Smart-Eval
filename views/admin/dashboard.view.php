<?php

require_once __DIR__ . '/../../app/init.php';

use App\Controllers\Dashboard\DashboardController;
use App\Middleware\AdminAuthMiddleware;
use App\Repositories\AdminRepo\AdminRepository;
use App\Services\Admin\AdminContext;

require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/config/nav.php';

AdminAuthMiddleware::handle();

$adminRepository = new AdminRepository($pdo);

$adminContext = new AdminContext(
    $adminRepository
);

$controller = new DashboardController(
    $adminContext,
    $navigation
);

$data = $controller->index();

$department = strtolower(trim((string) ($data['department'] ?? '')));
if (!in_array($department, ['college', 'shs'], true)) {
    $department = 'college';
}
$departmentLabel = $department === 'shs' ? 'SHS' : 'College';

$admin      = $data['admin'];
$role       = $data['role'];
$navigation = $data['navigation'] ?? [];

$currentUrl = parse_url(
    $_SERVER['REQUEST_URI'],
    PHP_URL_PATH
);

$pageTitle = "Dashboard";

$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

// Header greeting: time of day (server time, Asia/Manila) and the admin's first name.
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$greetingName = trim((string) ($admin->fullName ?? '')) !== ''
    ? strtok(trim($admin->fullName), ' ')
    : ((string) ($admin->username ?? '') ?: 'Administrator');

// Quick actions. Management pages are super-admin only (ApiSecurity admin_manage);
// deans get the read-only pages their navigation already allows.
$isSuperAdmin = $role === 'super_admin';
$quickActions = array_values(array_filter([
    ['Create Evaluation Period', 'manage-evaluation-period', 'fa-calendar-plus', 'Schedule a new evaluation period', 'violet', true],
    ['Manage Students', 'manage-students?dept=college', 'fa-user-graduate', 'College student records', 'blue', true],
    ['Manage Teachers', 'manage-teachers?dept=college', 'fa-chalkboard-user', 'College faculty records', 'emerald', true],
    ['Manage Questionnaires', 'manage-questionnaires', 'fa-clipboard-list', 'Question sets and items', 'amber', true],
    ['Manage Programs', 'manage-program', 'fa-book', 'Programs and year levels', 'rose', true],
    ['Participation Monitoring', 'evaluation-monitoring?dept=' . $department, 'fa-chart-pie', 'Track student completion', 'indigo', false],
    ['Archive Management', 'archive-management', 'fa-box-archive', 'Backups and restoration', 'slate', true],
    ['Reports & Analytics', 'reports-analytics?dept=' . $department, 'fa-chart-column', 'Results and performance', 'violet', false],
], static fn (array $action): bool => $isSuperAdmin || !$action[5]));

$accent = [
    'violet' => 'bg-[#6010FF]/10 text-[#6010FF] ring-[#6010FF]/15 group-hover:bg-[#6010FF] group-hover:text-white',
    'blue' => 'bg-blue-50 text-blue-600 ring-blue-100 group-hover:bg-blue-600 group-hover:text-white',
    'emerald' => 'bg-emerald-50 text-emerald-600 ring-emerald-100 group-hover:bg-emerald-600 group-hover:text-white',
    'amber' => 'bg-amber-50 text-amber-600 ring-amber-100 group-hover:bg-amber-500 group-hover:text-white',
    'rose' => 'bg-rose-50 text-rose-600 ring-rose-100 group-hover:bg-rose-600 group-hover:text-white',
    'indigo' => 'bg-indigo-50 text-indigo-600 ring-indigo-100 group-hover:bg-indigo-600 group-hover:text-white',
    'slate' => 'bg-slate-100 text-slate-600 ring-slate-200 group-hover:bg-slate-700 group-hover:text-white',
];

// One entry per KPI card; every card uses the same markup.
// detail_id: give the description an id when dashboard.js rewrites it.
$kpis = [
    [
        'label' => 'Total Students',
        'id' => 'kpi-students',
        'description' => 'Active registered students',
        'icon' => 'fa-user-graduate',
        'hover' => 'hover:border-[#6010FF]/30',
        'chip' => 'bg-[#6010FF]/10 text-[#6010FF] ring-[#6010FF]/15',
    ],
    [
        'label' => 'Total Teachers',
        'id' => 'kpi-teachers',
        'description' => 'Active registered teachers',
        'icon' => 'fa-chalkboard-user',
        'hover' => 'hover:border-blue-200',
        'chip' => 'bg-blue-50 text-blue-600 ring-blue-100',
    ],
    [
        'label' => 'Submitted Evaluations',
        'id' => 'kpi-submitted',
        'description' => 'Teacher evaluations submitted this period',
        'icon' => 'fa-clipboard-check',
        'hover' => 'hover:border-emerald-200',
        'chip' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
    ],
    [
        'label' => 'Active Evaluation',
        'id' => 'kpi-active',
        'description' => "\u{00A0}",
        'detail_id' => 'kpi-active-detail',
        'icon' => 'fa-hourglass-half',
        'hover' => 'hover:border-amber-200',
        'chip' => 'bg-amber-50 text-amber-600 ring-amber-100',
    ],
];
$skeleton = '<span class="inline-block h-8 w-16 animate-pulse rounded-md bg-slate-100 align-middle"></span>';
$lineSkeleton = static fn (string $w): string => '<span class="inline-block h-3 ' . $w . ' animate-pulse rounded bg-slate-100 align-middle"></span>';
?>
<!DOCTYPE html>
<html lang="en" class="se-scroll">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard <?= $e($departmentLabel) ?></title>

  <?php require_once __DIR__ . '/../../public/assets/includes/head.php'; ?>

  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/custom.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <?php require __DIR__ . '/../partials/theme_head.php'; ?>

</head>

<body class="se-canvas bg-slate-50 pb-xl">
  <div class="pb-lg relative mx-auto flex min-h-dvh max-w-screen-2xl">

    <?php require __DIR__ . '/../partials/header.php'; ?>
    <?php require __DIR__ . '/../partials/sidebar.php'; ?>

    <main class="min-h-screen w-full min-w-0 px-2 pb-8 pt-20 lg:ml-70 lg:px-10">
      <div class="mx-auto max-w-[1500px] space-y-6">

        <!-- ===== HEADER: greeting + live status ===== -->
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mt-4">
          <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight text-[#16213E] sm:text-[1.7rem]">
              <?= $e($greeting) ?>, <?= $e($greetingName) ?> <span aria-hidden="true">👋</span>
            </h1>
            <p class="mt-1 text-sm text-stone-500">
              Here's your <?= $e($departmentLabel) ?> evaluation overview.
            </p>
          </div>

          <!-- Live status (colours set by setLive() in dashboard.js) -->
          <div id="live-card" title="This dashboard refreshes automatically" aria-live="polite"
               class="flex w-fit items-center gap-3 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-2.5 transition-colors">
            <span id="live-icon" class="relative flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white">
              <span id="live-ping" class="absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-40 motion-safe:animate-ping"></span>
              <i id="live-glyph" class="fas fa-check relative text-xs" aria-hidden="true"></i>
            </span>
            <span class="min-w-0 leading-tight">
              <span id="live-label" class="block text-sm font-semibold text-[#16213E]">Dashboard live</span>
              <span class="block text-xs text-stone-500">Updated <span id="last-updated" class="tabular-nums">—</span> · Auto-refresh on</span>
            </span>
          </div>
        </header>

        <!-- ===== EVALUATION BANNER =====
             One card for three states, set by hero.js through data-state:
               active   : period running, counts down to the end date
               upcoming : no period running, counts down to the next start date
               none     : nothing running or scheduled, shows the last period -->
        <section id="hero" data-state="loading" aria-labelledby="hero-title"
                 class="relative isolate overflow-hidden rounded-2xl bg-[#2b2170] text-white shadow-sm">
          <!-- Background: school photo under a violet gradient (text stays readable) -->
          <img src="<?= BASE_URL ?>assets/images/school-img.jpeg" alt="" aria-hidden="true" loading="lazy" decoding="async"
               class="hero-photo absolute inset-0 -z-20 h-full w-full object-cover object-center opacity-40">
          <div class="hero-tint absolute inset-0 -z-10 bg-gradient-to-r from-[#24185f] via-[#3b2a8f]/90 to-[#4c3bb0]/75" aria-hidden="true"></div>
          <div class="hero-glow pointer-events-none absolute -right-24 -top-24 -z-10 h-72 w-72 rounded-full bg-violet-400/20 blur-3xl" aria-hidden="true"></div>

          <div class="grid gap-6 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center lg:gap-10">

            <!-- Left: period details -->
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span id="hero-chip" class="hero-chip inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold ring-1 ring-white/20 backdrop-blur-sm">
                  <span class="relative flex h-2 w-2">
                    <span id="hero-chip-ping" class="absolute hidden h-full w-full rounded-full bg-emerald-400 opacity-75 motion-safe:animate-ping"></span>
                    <span id="hero-chip-dot" class="relative inline-flex h-2 w-2 rounded-full bg-white/60"></span>
                  </span>
                  <span id="hero-chip-text">Loading</span>
                </span>
                <span class="text-xs font-medium text-white/70"><?= $e($departmentLabel) ?> department</span>
              </div>

              <p id="hero-label" class="mt-4 text-sm font-medium text-white/80">Evaluation period</p>
              <h2 id="hero-title" class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl xl:text-5xl">
                <span class="inline-block h-10 w-64 max-w-full animate-pulse rounded-lg bg-white/15 align-middle"></span>
              </h2>
              <p id="hero-sub" class="mt-2 text-sm text-white/80 sm:text-base">&nbsp;</p>

              <!-- Elapsed-time bar (active only) -->
              <div id="hero-progress" class="mt-5 hidden max-w-xl">
                <div class="flex items-center justify-between gap-3 text-xs text-white/75">
                  <span id="hero-progress-text"></span>
                  <span id="hero-progress-pct" class="font-semibold tabular-nums text-white"></span>
                </div>
                <div class="hero-track mt-2 h-2 overflow-hidden rounded-full bg-white/15" role="progressbar" aria-label="Evaluation period elapsed"
                     aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="hero-progress-track">
                  <div id="hero-progress-bar" class="h-full rounded-full bg-gradient-to-r from-emerald-300 to-emerald-400 transition-[width] duration-700 ease-out" style="width:0%"></div>
                </div>
              </div>

              <!-- Actions -->
              <div id="hero-actions" class="mt-5 flex flex-wrap items-center gap-2">
                <a id="hero-action-monitor" href="evaluation-monitoring?dept=<?= $e($department) ?>"
                   class="hero-btn hidden h-9 items-center gap-2 rounded-xl bg-white px-4 text-xs font-semibold text-[#2b2170] transition hover:bg-violet-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#3b2a8f]">
                  <i class="fas fa-chart-pie text-[11px]" aria-hidden="true"></i>
                  View participation
                </a>
                <?php if ($isSuperAdmin): ?>
                  <a id="hero-action-schedule" href="manage-evaluation-period"
                     class="hero-btn hidden h-9 items-center gap-2 rounded-xl bg-white px-4 text-xs font-semibold text-[#2b2170] transition hover:bg-violet-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#3b2a8f]">
                    <i class="fas fa-calendar-plus text-[11px]" aria-hidden="true"></i>
                    Schedule evaluation period
                  </a>
                  <a id="hero-action-manage" href="manage-evaluation-period"
                     class="hero-btn-ghost hidden h-9 items-center gap-2 rounded-xl bg-white/10 px-4 text-xs font-semibold text-white ring-1 ring-white/25 transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <i class="fas fa-sliders text-[11px]" aria-hidden="true"></i>
                    Manage periods
                  </a>
                <?php endif; ?>
              </div>
            </div>

            <!-- Right: countdown -->
            <div id="hero-count" class="w-full lg:w-auto">
              <p id="hero-count-label" class="text-xs font-semibold uppercase tracking-wider text-white/75">&nbsp;</p>
              <div class="hero-glass mt-2 grid grid-cols-4 gap-2 rounded-2xl bg-white/10 p-2 ring-1 ring-white/20 backdrop-blur-md sm:gap-3 sm:p-3">
                <?php foreach (['days' => 'Days', 'hours' => 'Hours', 'mins' => 'Minutes', 'secs' => 'Seconds'] as $unit => $unitLabel): ?>
                  <div class="hero-tile flex min-w-0 flex-col items-center rounded-xl bg-white/10 px-1 py-2.5 sm:px-4 sm:py-3">
                    <span id="cd-<?= $unit ?>" class="text-3xl font-extrabold leading-none tabular-nums sm:text-4xl xl:text-5xl">--</span>
                    <span class="mt-1.5 text-[10px] font-medium uppercase tracking-wide text-white/70 sm:text-xs"><?= $unitLabel ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
              <p id="hero-count-foot" class="mt-2 text-xs text-white/75">&nbsp;</p>
            </div>
          </div>

          <!-- Screen readers get a once-a-minute summary instead of every tick. -->
          <p id="hero-sr" class="sr-only" aria-live="polite"></p>
        </section>

        <div id="error-state" class="hidden items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
          <i class="fas fa-circle-exclamation mt-0.5 text-rose-500" aria-hidden="true"></i>
          <div class="flex-1">
            <p class="font-semibold">Dashboard data could not be loaded</p>
            <p class="mt-0.5 text-rose-700">Retrying automatically. You can also retry now.</p>
          </div>
          <button type="button" id="retry-dashboard" class="shrink-0 rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">Retry</button>
        </div>

        <!-- ===== KPI SUMMARY CARDS ===== -->
        <section aria-labelledby="summary-title">

          <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <?php foreach ($kpis as $kpi): ?>
              <article class="group relative flex min-h-[150px] flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition duration-200 <?= $kpi['hover'] ?> hover:shadow-md motion-safe:hover:-translate-y-0.5 sm:p-5">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl ring-1 <?= $kpi['chip'] ?>"><i class="fas <?= $kpi['icon'] ?> text-sm" aria-hidden="true"></i></span>
                <div class="mt-4 min-w-0">
                  <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 sm:text-xs"><?= $e($kpi['label']) ?></p>
                  <p id="<?= $kpi['id'] ?>" class="mt-1 truncate text-2xl font-bold tabular-nums tracking-tight text-slate-900 sm:text-3xl"><?= $skeleton ?></p>
                  <p<?= isset($kpi['detail_id']) ? ' id="' . $kpi['detail_id'] . '"' : '' ?> class="mt-1 text-xs leading-snug text-slate-500"><?= $e($kpi['description']) ?></p>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- ===== CURRENT EVALUATION OVERVIEW + TEACHER PERFORMANCE ===== -->
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

          <!-- ===== Current evaluation ===== -->
          <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white xl:col-span-2" aria-labelledby="current-title">
            <div class="flex flex-col gap-2 border-b border-stone-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
              <div>
                <h2 id="current-title" class="text-sm font-semibold text-[#16213E]">Current evaluation</h2>
                <p class="mt-0.5 text-xs text-stone-500">Participation in the active <?= $e($departmentLabel) ?> period</p>
              </div>
              <a href="evaluation-monitoring?dept=<?= $e($department) ?>"
                 class="group inline-flex w-fit items-center gap-1.5 rounded-md text-xs font-semibold text-[#7C3AED] transition hover:text-[#5B21B6] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] focus-visible:ring-offset-2">
                Open monitoring
                <i class="fas fa-arrow-right text-[10px] transition motion-safe:group-hover:translate-x-0.5" aria-hidden="true"></i>
              </a>
            </div>

            <div id="current-body" class="p-5 sm:p-6">
              <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
                <p id="cur-name" class="text-base font-semibold text-[#16213E]"><?= $lineSkeleton('w-48') ?></p>
                <p id="cur-dates" class="text-xs tabular-nums text-stone-500"><?= $lineSkeleton('w-40') ?></p>
              </div>

              <!-- Headline: participation rate -->
              <div class="mt-6 flex flex-wrap items-end justify-between gap-3">
                <div>
                  <p class="text-xs font-medium text-stone-500">Participation rate</p>
                  <p id="cur-rate" class="mt-1 text-4xl font-semibold tabular-nums tracking-tight text-[#7C3AED]">—</p>
                </div>
                <p class="pb-1 text-xs text-stone-500">
                  <span id="cur-participating" class="font-semibold tabular-nums text-[#16213E]">0</span>
                  of <span id="cur-eligible-2" class="font-semibold tabular-nums text-[#16213E]">0</span> students participated
                </p>
              </div>

              <div id="cur-progress" class="mt-3 flex h-2.5 w-full overflow-hidden rounded-full bg-stone-100"
                   role="progressbar" aria-label="Participation rate" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                <span id="cur-bar-completed" class="h-full bg-[#7C3AED] transition-[width] duration-700 ease-out" style="width:0%" title="Completed"></span>
                <span id="cur-bar-incomplete" class="h-full bg-[#C4B5FD] transition-[width] duration-700 ease-out" style="width:0%" title="In progress"></span>
              </div>

              <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-stone-500">
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-[#7C3AED]"></span>Completed <strong id="cur-legend-completed" class="font-semibold tabular-nums text-[#16213E]">0</strong></span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-[#C4B5FD]"></span>In progress <strong id="cur-legend-incomplete" class="font-semibold tabular-nums text-[#16213E]">0</strong></span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-stone-300"></span>Not started <strong id="cur-legend-unresponsive" class="font-semibold tabular-nums text-[#16213E]">0</strong></span>
              </div>

              <!-- Breakdown -->
              <dl class="mt-6 grid grid-cols-3 divide-x divide-stone-100 border-t border-stone-100 pt-5">
                <div class="pr-4">
                  <dt class="text-xs font-medium text-stone-500">Eligible students</dt>
                  <dd id="cur-eligible" class="mt-1 text-xl font-semibold tabular-nums text-[#16213E]">—</dd>
                </div>
                <div class="px-4">
                  <dt class="text-xs font-medium text-stone-500">Submitted</dt>
                  <dd id="cur-completed" class="mt-1 text-xl font-semibold tabular-nums text-[#16213E]">—</dd>
                </div>
                <div class="pl-4">
                  <dt class="text-xs font-medium text-stone-500">Remaining</dt>
                  <dd id="cur-remaining" class="mt-1 text-xl font-semibold tabular-nums text-[#16213E]">—</dd>
                </div>
              </dl>
            </div>

            <div id="current-empty" class="hidden px-6 py-12 text-center">
              <i class="far fa-calendar-xmark text-xl text-stone-400" aria-hidden="true"></i>
              <p class="mt-3 text-sm font-semibold text-[#16213E]">No active evaluation period</p>
              <p class="mx-auto mt-1 max-w-sm text-xs text-stone-500">Participation appears here once a <?= $e($departmentLabel) ?> evaluation period is open.</p>
              <?php if ($isSuperAdmin): ?>
                <a href="manage-evaluation-period"
                   class="mt-4 inline-flex h-9 items-center gap-2 rounded-xl bg-[#7C3AED] px-4 text-xs font-semibold text-white transition hover:bg-[#5B21B6] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] focus-visible:ring-offset-2 motion-safe:active:scale-[0.98]">
                  Open an evaluation period
                </a>
              <?php endif; ?>
            </div>
          </section>

          <!-- ===== Teacher performance ===== -->
          <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white" aria-labelledby="performance-title">
            <div class="border-b border-stone-100 px-5 py-4 sm:px-6">
              <h2 id="performance-title" class="text-sm font-semibold text-[#16213E]">Teacher performance</h2>
              <p class="mt-0.5 text-xs text-stone-500">Results so far this period</p>
            </div>

            <div class="p-5 sm:p-6">
              <div class="flex items-end justify-between gap-4">
                <div>
                  <p class="text-xs font-medium text-stone-500">Overall average</p>
                  <p class="mt-1 flex items-baseline gap-1.5">
                    <span id="perf-average" class="text-4xl font-semibold tabular-nums tracking-tight text-[#16213E]">—</span>
                    <span class="text-xs text-stone-500">/ 5.00</span>
                  </p>
                </div>
                <span id="perf-rating" class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-medium text-stone-600">No rating</span>
              </div>

              <div class="mt-6 flex items-center justify-between border-t border-stone-100 pt-5">
                <p class="text-xs font-medium text-stone-500">Top 3 teachers</p>
                <a href="reports-analytics?dept=<?= $e($department) ?>"
                   class="rounded-md text-xs font-semibold text-[#7C3AED] transition hover:text-[#5B21B6] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] focus-visible:ring-offset-2">
                  Full ranking
                </a>
              </div>

              <ol id="perf-top" class="mt-3 space-y-2" aria-label="Top teachers">
                <?php for ($i = 0; $i < 3; $i++): ?>
                  <li class="flex items-center gap-3 rounded-xl border border-stone-100 p-3">
                    <span class="h-8 w-8 rounded-lg bg-stone-100 motion-safe:animate-pulse"></span>
                    <span class="h-3 flex-1 rounded bg-stone-100 motion-safe:animate-pulse"></span>
                  </li>
                <?php endfor; ?>
              </ol>

              <p class="mt-4 flex items-start gap-2 text-xs leading-relaxed text-stone-500">
                <i class="fas fa-lock mt-0.5 text-[10px] text-stone-400" aria-hidden="true"></i>
                Based on students who completed all their evaluations. Individual responses are never shown.
              </p>
            </div>
          </section>
        </div>

        <!-- ===== SUBMISSION TRENDS + RECENT ACTIVITY ===== -->
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

          <!-- Submissions per day -->
          <section class="flex flex-col overflow-hidden rounded-2xl border border-stone-200 bg-white xl:col-span-2" aria-labelledby="trend-title">
            <div class="flex flex-col gap-3 border-b border-stone-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
              <div>
                <h2 id="trend-title" class="text-sm font-semibold text-[#16213E]">Submissions per day</h2>
                <p class="mt-0.5 text-xs text-stone-500">Teacher evaluations submitted in the active period</p>
              </div>
              <span id="trend-range" class="inline-flex w-fit items-center gap-1.5 rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1 text-xs font-medium tabular-nums text-stone-600">—</span>
            </div>

            <div class="flex-1 p-5 sm:p-6">
              <div class="relative h-72 w-full">
                <canvas id="trend-chart" aria-label="Daily evaluation submissions" role="img"></canvas>
                <div id="trend-empty" class="absolute inset-0 hidden flex-col items-center justify-center text-center">
                  <span class="flex h-11 w-11 items-center justify-center rounded-full bg-stone-100">
                    <i class="fa-solid fa-chart-line text-stone-500" aria-hidden="true"></i>
                  </span>
                  <p class="mt-3 text-sm font-semibold text-[#16213E]">No submissions yet</p>
                  <p id="trend-empty-text" class="mt-1 max-w-xs text-xs text-stone-500">Daily submissions appear here as students submit evaluations.</p>
                </div>
              </div>
            </div>
          </section>

          <!-- Recent activity -->
          <section class="flex flex-col overflow-hidden rounded-2xl border border-stone-200 bg-white" aria-labelledby="activity-title">
            <div class="flex items-center justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
              <div>
                <h2 id="activity-title" class="text-sm font-semibold text-[#16213E]">Recent activity</h2>
                <p class="mt-0.5 text-xs text-stone-500">Latest <?= $e($departmentLabel) ?> events</p>
              </div>
              <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 motion-safe:animate-pulse"></span>Live
              </span>
            </div>

            <ul id="activity-list"
                class="max-h-[26rem] flex-1 divide-y divide-stone-100 overflow-y-auto [&>li]:transition-colors [&>li:hover]:bg-stone-50"
                aria-live="polite">
              <?php for ($i = 0; $i < 5; $i++): ?>
                <li class="flex items-start gap-3 px-5 py-3.5 sm:px-6">
                  <span class="h-8 w-8 shrink-0 rounded-full bg-stone-100 motion-safe:animate-pulse"></span>
                  <span class="mt-1 flex-1 space-y-2">
                    <span class="block h-3 w-3/4 rounded bg-stone-100 motion-safe:animate-pulse"></span>
                    <span class="block h-2.5 w-1/3 rounded bg-stone-100 motion-safe:animate-pulse"></span>
                  </span>
                </li>
              <?php endfor; ?>
            </ul>
          </section>
        </div>

        <!-- ===== QUICK ACTIONS ===== -->
        <section aria-labelledby="actions-title">
          <div class="mb-4 flex items-start gap-3">
            <span class="mt-0.5 h-8 w-1 rounded-full bg-gradient-to-b from-[#6010FF] to-[#8B5CF6]"></span>
            <div>
              <h2 id="actions-title" class="text-base font-semibold tracking-tight text-slate-900">Quick Actions</h2>
              <p class="mt-0.5 text-xs text-slate-500">Shortcuts to frequently used administrative tasks</p>
            </div>
          </div>
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <?php foreach ($quickActions as [$label, $url, $icon, $hint, $color]): ?>
              <a href="<?= $e($url) ?>" class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition duration-200 hover:border-[#6010FF]/30 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6010FF] motion-safe:hover:-translate-y-0.5">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 transition-colors <?= $accent[$color] ?>"><i class="fas <?= $icon ?> text-sm" aria-hidden="true"></i></span>
                <span class="min-w-0 flex-1">
                  <span class="block truncate text-sm font-semibold text-slate-900"><?= $e($label) ?></span>
                  <span class="block truncate text-xs text-slate-500"><?= $e($hint) ?></span>
                </span>
                <i class="fas fa-chevron-right text-[10px] text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-[#6010FF]" aria-hidden="true"></i>
              </a>
            <?php endforeach; ?>
          </div>
        </section>

      </div>
    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <script>
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
    window.API_URL = <?= json_encode($_ENV['APP_API'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    window.dashboardConfig = { department: <?= json_encode($department) ?> };
  </script>
  <script src="<?= BASE_URL ?>assets/js/admin/dashboard/dashboard.js" type="module"></script>
  <script src="<?= BASE_URL ?>assets/js/common/modal.js"></script>

  <?php $autoLogoutRole = 'admin';
require __DIR__ . '/../partials/auto_logout.php'; ?>
</body>
</html>
