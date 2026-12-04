<?php

require_once __DIR__ . '/../../app/init.php';

use App\Controllers\Dashboard\DashboardController;
use App\middleware\AdminAuthMiddleware;
use App\Repositories\AdminRepo\AdminRepository;
use App\Services\Admin\AccountPinService;
use App\Services\Admin\AdminContext;

require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/config/nav.php';

AdminAuthMiddleware::handle();

$adminRepository = new AdminRepository($pdo);
$controller = new DashboardController(new AdminContext($adminRepository), $navigation);
$data = $controller->index();

$admin      = $data['admin'];
$role       = $data['role'];
$navigation = $data['navigation'] ?? [];

// Account Management is super-admin only (the API enforces this too).
if ($role !== 'super_admin') {
    header('Location: ' . BASE_URL . 'dashboard?dept=college');
    exit;
}

$currentUrl = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$pageTitle  = 'Account Management';

$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

// PIN gate: the page content is only rendered once this session is unlocked.
$pinState = (new AccountPinService($adminRepository))->state($admin);
$unlocked = $pinState['unlocked'];
$lockedMinutes = (int) ceil($pinState['locked_seconds'] / 60);

// KPI card accents, matching Manage Teachers.
$accent = [
    'violet'  => ['card' => 'from-[#6010FF]/[0.06] hover:border-[#6010FF]/30', 'bar' => 'from-[#6010FF] to-[#6010FF]/10', 'icon' => 'bg-[#6010FF]/10 text-[#6010FF] ring-[#6010FF]/15', 'hover' => 'group-hover:text-[#6010FF]'],
    'emerald' => ['card' => 'from-emerald-50/80 hover:border-emerald-200', 'bar' => 'from-emerald-500 to-emerald-500/10', 'icon' => 'bg-emerald-50 text-emerald-600 ring-emerald-100', 'hover' => 'group-hover:text-emerald-500'],
    'rose'    => ['card' => 'from-rose-50/80 hover:border-rose-200', 'bar' => 'from-rose-500 to-rose-500/10', 'icon' => 'bg-rose-50 text-rose-600 ring-rose-100', 'hover' => 'group-hover:text-rose-500'],
];

// [label, value id, description, icon, accent]
$statusKpis = [
    ['Total Accounts', 'total-accounts', 'All administrator accounts', 'fa-users-gear', 'violet'],
    ['Active Accounts', 'total-active', 'Can sign in to Smart-Eval', 'fa-user-check', 'emerald'],
    ['Deactivated Accounts', 'total-inactive', 'Sign-in blocked', 'fa-user-lock', 'rose'],
];

$skeleton = '<span class="inline-block h-8 w-16 animate-pulse rounded-md bg-slate-100 align-middle"></span>';
$control  = 'h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 shadow-sm outline-none transition hover:border-slate-300 focus:border-[#6010FF] focus:ring-2 focus:ring-[#6010FF]/15';

/** Six one-digit boxes; account_management/pin.js joins them into one value. */
$pinBoxes = static function (string $name, string $label) use ($e): string {
    $html = '<fieldset class="pin-group" data-pin="' . $e($name) . '"><legend class="se-label">' . $e($label) . '</legend><div class="flex justify-between gap-2">';
    for ($i = 1; $i <= 6; $i++) {
        $html .= '<input type="password" inputmode="numeric" pattern="[0-9]*" maxlength="1" autocomplete="off"'
            . ' aria-label="' . $e($label) . ', digit ' . $i . ' of 6"'
            . ' class="pin-box h-12 w-full min-w-0 rounded-xl border border-slate-200 bg-white text-center font-mono text-lg font-semibold text-slate-900 outline-none transition focus:border-[#6010FF] focus:ring-2 focus:ring-[#6010FF]/15">';
    }
    return $html . '</div></fieldset>';
};
?>
<!DOCTYPE html>
<html lang="en" class="se-scroll">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Account Management</title>

  <?php include_once __DIR__ . '/../../public/assets/includes/head.php'; ?>

  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/custom.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <?php require __DIR__ . '/../partials/theme_head.php'; ?>

  <?php if ($unlocked): ?>
    <!-- Same DataTables setup as Manage Teachers (styles: custom.css .se-datatable). -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.tailwind.min.css">
  <?php endif; ?>
</head>
<body class="se-canvas bg-slate-50 pb-xl">
  <div class="pb-lg relative mx-auto flex min-h-dvh max-w-screen-2xl">

    <?php require __DIR__ . '/../partials/header.php'; ?>
    <?php require __DIR__ . '/../partials/sidebar.php'; ?>

    <main class="min-h-screen w-full min-w-0 px-2 pb-8 pt-20 lg:ml-70 lg:px-10">
      <div class="mx-auto max-w-[1500px] space-y-6">

      <?php if (!$unlocked): ?>
        <!-- ===================================================================
             PIN GATE
        =================================================================== -->
        <section class="mx-auto mt-6 max-w-md rounded-2xl border border-slate-200 bg-white p-6 sm:mt-10 sm:p-8" aria-labelledby="pin-title" id="pinGate"
                 data-has-pin="<?= $pinState['has_pin'] ? '1' : '0' ?>">
          <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#6010FF]/10 text-[#6010FF] ring-1 ring-[#6010FF]/15" aria-hidden="true">
            <i class="fa-solid fa-lock"></i>
          </span>

          <?php if ($lockedMinutes > 0): ?>
            <h1 id="pin-title" class="mt-4 text-center text-xl font-bold tracking-tight text-slate-900">Account Management is locked</h1>
            <p class="mt-2 text-center text-sm leading-relaxed text-slate-500">
              Too many incorrect attempts. Try again in about <strong class="text-slate-700"><?= $lockedMinutes ?> minute<?= $lockedMinutes === 1 ? '' : 's' ?></strong>.
            </p>
            <a href="account-management" class="se-btn se-btn--secondary mt-6 w-full justify-center">
              <i class="fa-solid fa-rotate-right text-xs" aria-hidden="true"></i> Check again
            </a>
          <?php else: ?>

            <!-- Enter PIN -->
            <form id="pinVerifyForm" class="<?= $pinState['has_pin'] ? '' : 'hidden' ?>" novalidate>
              <h1 id="pin-title" class="mt-4 text-center text-xl font-bold tracking-tight text-slate-900">Enter your PIN</h1>
              <p class="mt-2 text-center text-sm leading-relaxed text-slate-500">Account Management needs your 6-digit PIN. It stays unlocked for <?= \App\Services\Settings\Settings::int('security.pin_unlock_minutes') ?> minutes while you use it.</p>
              <div class="mt-6"><?= $pinBoxes('pin', 'PIN') ?></div>
              <p class="pin-error mt-3 hidden text-center text-sm font-medium text-rose-600" role="alert"></p>
              <button type="submit" class="se-btn se-btn--primary mt-6 w-full justify-center">
                <i class="fa-solid fa-unlock text-xs" aria-hidden="true"></i> <span>Unlock</span>
              </button>
              <button type="button" data-pin-switch="set" class="mt-4 block w-full text-center text-sm font-medium text-[#6010FF] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6010FF]">Forgot PIN?</button>
            </form>

            <!-- Set up / reset PIN -->
            <form id="pinSetForm" class="<?= $pinState['has_pin'] ? 'hidden' : '' ?>" novalidate>
              <h1 class="mt-4 text-center text-xl font-bold tracking-tight text-slate-900" data-set-title><?= $pinState['has_pin'] ? 'Reset your PIN' : 'Set up your PIN' ?></h1>
              <p class="mt-2 text-center text-sm leading-relaxed text-slate-500">
                Choose a 6-digit PIN for Account Management. Confirm it with your account password.
              </p>
              <div class="mt-6 space-y-4">
                <div>
                  <label for="pinAccountPassword" class="se-label">Account password <span class="se-required">*</span></label>
                  <div class="se-input-icon">
                    <i class="fa-solid fa-key" aria-hidden="true"></i>
                    <input type="password" id="pinAccountPassword" class="se-input" autocomplete="current-password" required>
                  </div>
                </div>
                <?= $pinBoxes('pin', 'New PIN') ?>
                <?= $pinBoxes('pin_confirm', 'Confirm PIN') ?>
              </div>
              <p class="se-help">Avoid repeated or sequential digits such as 111111 or 123456.</p>
              <p class="pin-error mt-3 hidden text-center text-sm font-medium text-rose-600" role="alert"></p>
              <button type="submit" class="se-btn se-btn--primary mt-6 w-full justify-center">
                <i class="fa-solid fa-shield-halved text-xs" aria-hidden="true"></i> <span>Save PIN and continue</span>
              </button>
              <?php if ($pinState['has_pin']): ?>
                <button type="button" data-pin-switch="verify" class="mt-4 block w-full text-center text-sm font-medium text-[#6010FF] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6010FF]">Back to PIN entry</button>
              <?php endif; ?>
            </form>
          <?php endif; ?>
        </section>

      <?php else: ?>

        <!-- ===================================================================
             PAGE HEADER (banner)
        =================================================================== -->
        <header id="hero" aria-labelledby="hero-title"
                class="relative isolate overflow-hidden rounded-2xl bg-[#2b2170] text-white shadow-sm">
          <img src="<?= BASE_URL ?>assets/images/school-img.jpeg" alt="" aria-hidden="true" loading="lazy" decoding="async"
               class="hero-photo absolute inset-0 -z-20 h-full w-full object-cover object-center opacity-40">
          <div class="hero-tint absolute inset-0 -z-10 bg-gradient-to-r from-[#24185f] via-[#3b2a8f]/90 to-[#4c3bb0]/75" aria-hidden="true"></div>
          <div class="hero-glow pointer-events-none absolute -right-24 -top-24 -z-10 h-72 w-72 rounded-full bg-violet-400/20 blur-3xl" aria-hidden="true"></div>

          <div class="grid gap-6 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center lg:gap-10">

            <!-- Left: title and actions -->
            <div class="min-w-0">
              <span class="hero-chip inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold ring-1 ring-white/20 backdrop-blur-sm">
                <span class="h-2 w-2 rounded-full bg-emerald-400" aria-hidden="true"></span>
                Unlocked with your PIN · lock the page when you're done
              </span>

              <p class="mt-4 text-sm font-medium text-white/80">Administration · Super admin only</p>
              <h1 id="hero-title" class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl xl:text-5xl">
                Account Management
              </h1>
              <p class="mt-2 max-w-xl text-sm text-white/80 sm:text-base">
                Add, update and remove administrator accounts, and activate or deactivate their access.
              </p>

              <div class="mt-5 flex flex-wrap items-center gap-2">
                <button type="button"
                  class="add-btn hero-btn inline-flex h-10 items-center gap-2 rounded-xl bg-white px-4 text-sm font-semibold text-[#2b2170] transition hover:bg-violet-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#3b2a8f] motion-safe:active:scale-[0.98]">
                  <i class="fas fa-plus text-xs" aria-hidden="true"></i>
                  Add Account
                </button>
                <button type="button" id="lockPageBtn"
                  class="hero-btn-ghost inline-flex h-10 items-center gap-2 rounded-xl bg-white/10 px-4 text-sm font-semibold text-white ring-1 ring-white/25 transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white motion-safe:active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60">
                  <i class="fas fa-lock text-xs" aria-hidden="true"></i>
                  Lock
                </button>
              </div>
            </div>

            <!-- Right: who can sign in, filled by index.js renderBanner() -->
            <div class="w-full lg:w-80">
              <p class="text-xs font-semibold uppercase tracking-wider text-white/75">Able to sign in</p>
              <div class="hero-glass mt-2 rounded-2xl bg-white/10 p-4 ring-1 ring-white/20 backdrop-blur-md sm:p-5">
                <div class="flex items-end justify-between gap-3">
                  <p id="hero-rate" class="text-4xl font-extrabold leading-none tracking-tight tabular-nums xl:text-5xl">—</p>
                  <p class="text-right text-xs text-white/75">
                    <span id="hero-active" class="font-semibold tabular-nums text-white">0</span>
                    of <span id="hero-total" class="tabular-nums">0</span> accounts
                  </p>
                </div>
                <div id="hero-track" class="hero-track mt-4 h-2 overflow-hidden rounded-full bg-white/15" role="progressbar" aria-label="Accounts that can sign in" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                  <div id="hero-bar" class="h-full w-0 rounded-full bg-white transition-[width] duration-700 ease-out"></div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2">
                  <div class="hero-tile rounded-xl bg-white/10 px-3 py-2.5">
                    <p class="text-[10px] font-medium uppercase tracking-wide text-white/70">Super admins</p>
                    <p id="hero-super" class="mt-0.5 text-lg font-bold tabular-nums">0</p>
                  </div>
                  <div class="hero-tile rounded-xl bg-white/10 px-3 py-2.5">
                    <p class="text-[10px] font-medium uppercase tracking-wide text-white/70">Deactivated</p>
                    <p id="hero-inactive" class="mt-0.5 text-lg font-bold tabular-nums">0</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </header>

        <!-- ===================================================================
             KPI CARDS
        =================================================================== -->
        <section aria-labelledby="overview-title">
          <div class="mb-4 flex items-start gap-3">
            <span class="mt-0.5 h-8 w-1 rounded-full bg-gradient-to-b from-[#6010FF] to-[#8B5CF6]"></span>
            <div>
              <h2 id="overview-title" class="text-base font-semibold tracking-tight text-slate-900">Account Overview</h2>
              <p class="mt-0.5 text-xs text-slate-500">Administrator accounts and their access status</p>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
            <?php foreach ($statusKpis as $i => [$label, $id, $description, $icon, $color]): $a = $accent[$color]; ?>
              <article class="group relative flex min-h-[150px] flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-br <?= $a['card'] ?> via-white to-white p-4 shadow-sm transition duration-200 hover:shadow-md motion-safe:hover:-translate-y-0.5 sm:p-5 <?= $i === 0 ? 'col-span-2 xl:col-span-1' : '' ?>">
                <span class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r <?= $a['bar'] ?>"></span>
                <div class="flex items-start justify-between">
                  <span class="flex h-10 w-10 items-center justify-center rounded-xl ring-1 <?= $a['icon'] ?>"><i class="fas <?= $icon ?> text-sm" aria-hidden="true"></i></span>
                  <span id="<?= $id ?>-share" class="text-[11px] font-semibold tabular-nums text-slate-400 transition-colors <?= $a['hover'] ?>"></span>
                </div>
                <div class="mt-4">
                  <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 sm:text-xs"><?= $e($label) ?></p>
                  <p id="<?= $id ?>" class="mt-1 text-2xl font-bold tabular-nums tracking-tight text-slate-900 sm:text-3xl"><?= $skeleton ?></p>
                  <p class="mt-1 text-xs leading-snug text-slate-500"><?= $e($description) ?></p>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- ===================================================================
             ACCOUNT DIRECTORY
        =================================================================== -->
        <section aria-labelledby="directory-title" class="w-full min-w-0">
          <div class="mb-4 flex items-start gap-3">
            <span class="mt-0.5 h-8 w-1 rounded-full bg-gradient-to-b from-[#6010FF] to-[#8B5CF6]"></span>
            <div>
              <h2 class="text-base font-semibold tracking-tight text-slate-900">Administrator Directory</h2>
              <p class="mt-0.5 text-xs text-slate-500">Everyone who can sign in to the administrator portal.</p>
            </div>
          </div>

          <div class="w-full min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-slate-100 bg-gradient-to-r from-[#6010FF]/[0.05] to-white px-5 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
              <div class="flex min-w-0 items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#6010FF]/10 text-[#6010FF] ring-1 ring-[#6010FF]/15">
                  <i class="fa-solid fa-users-gear text-sm" aria-hidden="true"></i>
                </div>
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-2.5">
                    <h3 id="directory-title" class="text-sm font-semibold tracking-tight text-slate-900">Administrator Accounts</h3>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[#6010FF]/15 bg-[#6010FF]/10 px-2.5 py-0.5 text-xs font-semibold text-[#6010FF]">
                      <span id="table-count" class="tabular-nums">0</span><span>accounts</span>
                    </span>
                  </div>
                  <p class="mt-0.5 text-xs leading-relaxed text-slate-500">Name, username, role, access status and creation date for each account.</p>
                </div>
              </div>
            </div>

            <!-- Filters -->
            <div class="grid grid-cols-1 gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-3 sm:grid-cols-2 sm:px-6 lg:flex lg:items-center">
              <div class="relative sm:col-span-2 lg:w-80">
                <label for="searchBox" class="sr-only">Search by name, username or email</label>
                <i class="fas fa-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
                <input id="searchBox" type="text" autocomplete="off" maxlength="100" placeholder="Search name, username or email..."
                  class="<?= $control ?> py-2 pl-10 pr-9 placeholder:text-slate-400">
                <button id="clear-search" type="button" class="absolute right-2 top-1/2 hidden h-6 w-6 -translate-y-1/2 items-center justify-center rounded-md text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Clear search">
                  <i class="fas fa-xmark text-xs" aria-hidden="true"></i>
                </button>
              </div>
              <div>
                <label for="roleFilter" class="sr-only">Role</label>
                <select id="roleFilter" class="<?= $control ?> lg:w-48">
                  <option value="">All Roles</option>
                  <option value="super admin">Super Admin</option>
                  <option value="department head">Department Head</option>
                </select>
              </div>
              <div>
                <label for="statusFilter" class="sr-only">Status</label>
                <select id="statusFilter" class="<?= $control ?> lg:w-44">
                  <option value="">All Statuses</option>
                  <option value="active">Active</option>
                  <option value="inactive">Deactivated</option>
                </select>
              </div>
              <button id="reset-filters" type="button" class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-600 shadow-sm transition hover:border-[#6010FF]/30 hover:bg-[#6010FF]/5 hover:text-[#6010FF] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6010FF] sm:col-span-2 lg:ml-auto">
                <i class="fas fa-filter-circle-xmark text-xs" aria-hidden="true"></i>
                Reset filters
              </button>
            </div>

            <div class="w-full min-w-0 overflow-x-auto" role="region" aria-label="Administrator accounts" tabindex="0">
              <table id="accountsTable" class="w-full min-w-[960px] border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-[11px] uppercase tracking-wider text-slate-500">
                  <tr>
                    <th class="whitespace-nowrap px-5 py-3.5 font-semibold">Administrator</th>
                    <th class="whitespace-nowrap px-5 py-3.5 font-semibold">Username</th>
                    <th class="whitespace-nowrap px-5 py-3.5 font-semibold">Email</th>
                    <th class="whitespace-nowrap px-5 py-3.5 font-semibold">Role</th>
                    <th class="whitespace-nowrap px-5 py-3.5 font-semibold">Status</th>
                    <th class="whitespace-nowrap px-5 py-3.5 font-semibold">Created</th>
                    <th class="whitespace-nowrap px-5 py-3.5 text-right font-semibold">Actions</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
          </div>
        </section>

      <?php endif; ?>
      </div>
    </main>

    <?php if ($unlocked): ?>
      <?php require __DIR__ . '/../partials/modals/account_modal/add_account_modal.php'; ?>
      <?php require __DIR__ . '/../partials/modals/account_modal/edit_account_modal.php'; ?>
      <?php require __DIR__ . '/../partials/modals/account_modal/view_account_modal.php'; ?>
    <?php endif; ?>
  </div>

<script>
window.BASE_URL = <?= json_encode(BASE_URL) ?>;
window.API_URL = <?= json_encode($_ENV['APP_API'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= BASE_URL ?>assets/js/common/modal.js"></script>
<?php if ($unlocked): ?>
  <script src="<?= BASE_URL ?>assets/js/admin/account_management/index.js" type="module"></script>
  <script type="module">
    import { initFloatingActions } from "<?= BASE_URL ?>assets/js/admin/shared/floating_actions.js";
    initFloatingActions([{ target: ".add-btn", label: "Add Account", icon: "fa-plus" }]);
  </script>
<?php else: ?>
  <script src="<?= BASE_URL ?>assets/js/admin/account_management/pin.js" type="module"></script>
<?php endif; ?>
<?php $autoLogoutRole = 'admin';
require __DIR__ . '/../partials/auto_logout.php'; ?>
</body>
</html>
