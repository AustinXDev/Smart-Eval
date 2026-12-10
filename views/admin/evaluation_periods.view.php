<?php

require_once __DIR__ . '/../../app/init.php';

use App\Controllers\Dashboard\DashboardController;
use App\middleware\AdminAuthMiddleware;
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

$department = $data['department'] ?? '';
$admin      = $data['admin'];
$role       = $data['role'];
$navigation = $data['navigation'] ?? [];

$currentUrl = parse_url(
    $_SERVER['REQUEST_URI'],
    PHP_URL_PATH
);

$pageTitle = "Evaluation Periods";

$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

// Active-period cards, one per department. [key, label, icon, accent]
$departments = [
    ['college', 'College', 'fa-building-columns', 'violet'],
    ['shs', 'Senior High School', 'fa-school', 'blue'],
];

// KPI card accents, matching Evaluation Monitoring.
$accent = [
    'violet' => ['card' => 'from-[#6010FF]/[0.06] hover:border-[#6010FF]/30', 'bar' => 'from-[#6010FF] to-[#6010FF]/10', 'icon' => 'bg-[#6010FF]/10 text-[#6010FF] ring-[#6010FF]/15', 'fill' => 'bg-[#6010FF]'],
    'blue' => ['card' => 'from-blue-50/80 hover:border-blue-200', 'bar' => 'from-blue-500 to-blue-500/10', 'icon' => 'bg-blue-50 text-blue-600 ring-blue-100', 'fill' => 'bg-blue-500'],
];

$control = 'h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 shadow-sm outline-none transition hover:border-slate-300 focus:border-[#6010FF] focus:ring-2 focus:ring-[#6010FF]/15';
$lineSkeleton = static fn (string $w): string => '<span class="inline-block h-3 ' . $w . ' animate-pulse rounded bg-slate-100 align-middle"></span>';
?>
<!DOCTYPE html>
<html lang="en" class="se-scroll">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Evaluation Periods</title>

  <?php include_once __DIR__ . '/../../public/assets/includes/head.php'; ?>

  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/custom.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <?php require __DIR__ . '/../partials/theme_head.php'; ?>

  <!-- Same DataTables setup as Evaluation Monitoring; table and pagination
       styles are shared in custom.css (#evaluationTable_wrapper). -->
  <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.tailwind.min.css">

  <!-- Modal JS -->
  <script src="<?= BASE_URL ?>assets/js/modal/modal.js" type="module"></script>
</head>
<body class="se-canvas bg-slate-50 pb-xl">
  <div class="pb-lg relative mx-auto flex min-h-dvh max-w-screen-2xl">

    <?php require_once __DIR__ . '/../partials/header.php'; ?>
    <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>

    <main class="min-h-screen w-full min-w-0 px-2 pb-8 pt-20 lg:ml-70 lg:px-10">
      <div class="mx-auto max-w-[1500px] space-y-6">

        <!-- ===== PAGE BANNER =====
             Same design as the dashboard banner (#hero + hero-* classes share
             its dark-mode rules in dark.css). Left: title and action. Right:
             which departments are running an evaluation, filled by
             renderBanner() in evaluation_periods/table.js. -->
        <header id="hero" aria-labelledby="hero-title"
                class="relative isolate mt-4 overflow-hidden rounded-2xl bg-[#2b2170] text-white shadow-sm">
          <img src="<?= BASE_URL ?>assets/images/school-img.jpeg" alt="" aria-hidden="true" loading="lazy" decoding="async"
               class="hero-photo absolute inset-0 -z-20 h-full w-full object-cover object-center opacity-40">
          <div class="hero-tint absolute inset-0 -z-10 bg-gradient-to-r from-[#24185f] via-[#3b2a8f]/90 to-[#4c3bb0]/75" aria-hidden="true"></div>
          <div class="hero-glow pointer-events-none absolute -right-24 -top-24 -z-10 h-72 w-72 rounded-full bg-violet-400/20 blur-3xl" aria-hidden="true"></div>

          <div class="grid gap-6 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center lg:gap-10">

            <!-- Left: title, description, action -->
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="hero-chip inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold ring-1 ring-white/20 backdrop-blur-sm" aria-live="polite">
                  <span class="relative flex h-2 w-2">
                    <span id="hero-chip-ping" class="absolute hidden h-full w-full rounded-full bg-emerald-400 opacity-75 motion-safe:animate-ping"></span>
                    <span id="hero-chip-dot" class="relative inline-flex h-2 w-2 rounded-full bg-white/60"></span>
                  </span>
                  <span id="hero-chip-text">Loading</span>
                </span>
                <span class="text-xs font-medium text-white/70">College &amp; Senior High School</span>
              </div>

              <p class="mt-4 text-sm font-medium text-white/80">Evaluation management</p>
              <h1 id="hero-title" class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl xl:text-5xl">
                Evaluation Periods
              </h1>
              <p class="mt-2 max-w-xl text-sm text-white/80 sm:text-base">
                Schedule, open and close evaluation periods. Each department runs one period at a time.
              </p>

              <div class="mt-5 flex flex-wrap items-center gap-2">
                <button type="button"
                  class="createPeriodBtn hero-btn inline-flex h-10 items-center gap-2 rounded-xl bg-white px-4 text-sm font-semibold text-[#2b2170] transition hover:bg-violet-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#3b2a8f] motion-safe:active:scale-[0.98]">
                  <i class="fas fa-plus text-xs" aria-hidden="true"></i>
                  Create New Period
                </button>
              </div>
            </div>

            <!-- Right: running status per department -->
            <div class="w-full lg:w-80">
              <p class="text-xs font-semibold uppercase tracking-wider text-white/75">Running now</p>
              <div class="hero-glass mt-2 rounded-2xl bg-white/10 p-4 ring-1 ring-white/20 backdrop-blur-md sm:p-5">
                <div class="flex items-end justify-between gap-3">
                  <span class="text-4xl font-extrabold leading-none tabular-nums xl:text-5xl"><span id="hero-running">-</span><span class="text-2xl font-bold text-white/60 xl:text-3xl"> / 2</span></span>
                  <span class="pb-1 text-right text-xs text-white/75">departments<br>evaluating</span>
                </div>
                <div class="mt-4 grid gap-2">
                  <?php foreach ([['college', 'College'], ['shs', 'SHS']] as [$key, $label]): ?>
                    <div class="hero-tile flex items-center justify-between gap-3 rounded-xl bg-white/10 px-3 py-2.5">
                      <span class="flex min-w-0 items-center gap-2">
                        <span id="hero-<?= $key ?>-dot" class="h-2 w-2 shrink-0 rounded-full bg-white/50"></span>
                        <span class="text-sm font-semibold"><?= $label ?></span>
                        <span id="hero-<?= $key ?>-state" class="truncate text-xs text-white/70">Loading</span>
                      </span>
                      <span id="hero-<?= $key ?>-rate" class="text-sm font-bold tabular-nums">--</span>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        </header>

        <!-- ===== ACTIVE PERIODS (one card per department) ===== -->
        <section aria-labelledby="active-title">
          <div class="mb-4 flex items-start gap-3">
            <span class="mt-0.5 h-8 w-1 rounded-full bg-gradient-to-b from-[#6010FF] to-[#8B5CF6]"></span>
            <div>
              <h2 id="active-title" class="text-base font-semibold tracking-tight text-slate-900">Active Periods</h2>
              <p class="mt-0.5 text-xs text-slate-500">Current period and student completion for each department</p>
            </div>
          </div>

          <div class="grid grid-cols-1 gap-3 sm:gap-4 lg:grid-cols-2">
            <?php foreach ($departments as [$key, $label, $icon, $color]): $a = $accent[$color]; ?>
              <article class="group relative flex min-h-[190px] flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-br <?= $a['card'] ?> via-white to-white p-4 shadow-sm transition duration-200 hover:shadow-md sm:p-5" aria-labelledby="<?= $key ?>-label">
                <span class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r <?= $a['bar'] ?>"></span>

                <div class="flex items-start justify-between gap-3">
                  <div class="flex min-w-0 items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 <?= $a['icon'] ?>"><i class="fas <?= $icon ?> text-sm" aria-hidden="true"></i></span>
                    <div class="min-w-0">
                      <p id="<?= $key ?>-label" class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 sm:text-xs"><?= $e($label) ?></p>
                      <p class="mt-1 truncate text-sm font-semibold text-slate-900">
                        <span id="<?= $key ?>Year"><?= $lineSkeleton('w-20') ?></span>
                        <span class="text-slate-300" aria-hidden="true">·</span>
                        <span id="<?= $key ?>Sem"><?= $lineSkeleton('w-16') ?></span>
                      </p>
                      <p id="<?= $key ?>Dates" class="mt-0.5 text-xs tabular-nums text-slate-500">&nbsp;</p>
                    </div>
                  </div>
                  <span id="<?= $key ?>Status" class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-600 ring-1 ring-inset ring-slate-500/10">
                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>Loading
                  </span>
                </div>

                <div class="mt-5">
                  <div class="flex items-end justify-between gap-3">
                    <div>
                      <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 sm:text-xs">Student Completion</p>
                      <p id="<?= $key ?>ProgressText" class="mt-1 text-2xl font-bold tabular-nums tracking-tight text-slate-900 sm:text-3xl">—</p>
                    </div>
                    <p id="<?= $key ?>ProgressCount" class="pb-1 text-xs tabular-nums text-slate-500">&nbsp;</p>
                  </div>
                  <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                    <span id="<?= $key ?>ProgressBar" class="block h-full rounded-full <?= $a['fill'] ?> transition-[width] duration-700 ease-out" style="width:0%"></span>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- ===== EVALUATION PERIODS TABLE ===== -->
        <section aria-labelledby="periods-title" class="w-full min-w-0">
          <div class="mb-4 flex items-start gap-3">
            <span class="mt-0.5 h-8 w-1 rounded-full bg-gradient-to-b from-[#6010FF] to-[#8B5CF6]"></span>
            <div>
              <h2 class="text-base font-semibold tracking-tight text-slate-900">Period History</h2>
              <p class="mt-0.5 text-xs text-slate-500">All scheduled, active and archived evaluation periods.</p>
            </div>
          </div>

          <div class="w-full min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-slate-100 bg-gradient-to-r from-[#6010FF]/[0.05] to-white px-5 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
              <div class="flex min-w-0 items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#6010FF]/10 text-[#6010FF] ring-1 ring-[#6010FF]/15">
                  <i class="fa-solid fa-calendar-days text-sm" aria-hidden="true"></i>
                </div>
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-2.5">
                    <h3 id="periods-title" class="text-sm font-semibold tracking-tight text-slate-900">Evaluation Periods</h3>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[#6010FF]/15 bg-[#6010FF]/10 px-2.5 py-0.5 text-xs font-semibold text-[#6010FF]">
                      <span id="table-count" class="tabular-nums">0</span><span>periods</span>
                    </span>
                  </div>
                  <p class="mt-0.5 text-xs leading-relaxed text-slate-500">Schedule, status and department for each period, newest first.</p>
                </div>
              </div>
            </div>

            <!-- Filters -->
            <div class="grid grid-cols-1 gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-3 sm:grid-cols-2 sm:px-6 lg:flex lg:items-center">
              <div class="relative sm:col-span-2 lg:w-80">
                <label for="searchBox" class="sr-only">Search by academic year, semester or department</label>
                <i class="fas fa-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
                <input id="searchBox" type="text" autocomplete="off" maxlength="100" placeholder="Search year, semester or department..."
                  class="<?= $control ?> py-2 pl-10 pr-9 placeholder:text-slate-400">
                <button id="clear-search" type="button" class="absolute right-2 top-1/2 hidden h-6 w-6 -translate-y-1/2 items-center justify-center rounded-md text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Clear search">
                  <i class="fas fa-xmark text-xs" aria-hidden="true"></i>
                </button>
              </div>
              <div>
                <label for="statusFilter" class="sr-only">Status</label>
                <select id="statusFilter" class="<?= $control ?> lg:w-44">
                  <option value="All">All Statuses</option>
                  <option value="Active">Active</option>
                  <option value="Upcoming">Upcoming</option>
                  <option value="Archived">Archived</option>
                </select>
              </div>
              <button id="reset-filters" type="button" class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-600 shadow-sm transition hover:border-[#6010FF]/30 hover:bg-[#6010FF]/5 hover:text-[#6010FF] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6010FF] lg:ml-auto">
                <i class="fas fa-filter-circle-xmark text-xs" aria-hidden="true"></i>
                Reset filters
              </button>
            </div>

            <div id="tableWrapper" class="w-full min-w-0 overflow-x-auto" role="region" aria-label="Evaluation periods" tabindex="0">
              <table id="evaluationTable" class="w-full min-w-[980px] border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-[11px] uppercase tracking-wider text-slate-500">
                  <tr>
                    <th class="whitespace-nowrap px-5 py-3.5 font-semibold">Academic Year</th>
                    <th class="whitespace-nowrap px-5 py-3.5 font-semibold">Semester</th>
                    <th class="whitespace-nowrap px-5 py-3.5 font-semibold">Department</th>
                    <th class="whitespace-nowrap px-5 py-3.5 font-semibold">Start Date</th>
                    <th class="whitespace-nowrap px-5 py-3.5 font-semibold">End Date</th>
                    <th class="whitespace-nowrap px-5 py-3.5 font-semibold">Status</th>
                    <th class="whitespace-nowrap px-5 py-3.5 text-right font-semibold">Actions</th>
                  </tr>
                </thead>
                <tbody id="evaluationTableBody"></tbody>
              </table>
            </div>
          </div>
        </section>
      </div>
    </main>

    <!-- Modal Content -->
    <?php require_once __DIR__ . '/../partials/modals/periods/create_evaluation_modal.php'; ?>
    <?php require_once __DIR__ . '/../partials/modals/periods/confirmation_modal.php'; ?>
    <?php require_once __DIR__ . '/../partials/modals/periods/edit_evaluation_modal.php'; ?>
    <?php require_once __DIR__ . '/../partials/modals/periods/edit_end_date_modal.php'; ?>

  </div>

  <script>
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
    window.API_URL = <?= json_encode($_ENV['APP_API'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
  </script>

<script src="<?= BASE_URL ?>assets/js/admin/evaluation_periods/index.js" type="module"></script>
<script src="<?= BASE_URL ?>assets/js/common/modal.js"></script>
<!-- Floating Add button: appears after the page header scrolls out of view -->
<script type="module">
  import { initFloatingActions } from "<?= BASE_URL ?>assets/js/admin/shared/floating_actions.js";
  initFloatingActions([{ target: ".createPeriodBtn", label: "Create New Period", icon: "fa-calendar-plus" }]);
</script>

<?php $autoLogoutRole = 'admin'; require __DIR__ . '/../partials/auto_logout.php'; ?>
</body>
</html>
