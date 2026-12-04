<?php

require_once __DIR__ . '/../../app/init.php';

use App\Controllers\Dashboard\DashboardController;
use App\middleware\AdminAuthMiddleware;
use App\Models\Admin;
use App\Repositories\AdminRepo\AdminRepository;
use App\Services\Admin\AdminContext;
use App\Services\Settings\Settings;

require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/config/nav.php';

AdminAuthMiddleware::handle();

$adminRepository = new AdminRepository($pdo);
$data = (new DashboardController(new AdminContext($adminRepository), $navigation))->index();

// header.php reuses $admin for its own array, so this page keeps the model in $me.
/** @var Admin $me */
$me         = $data['admin'];
$admin      = $me;
$role       = $data['role'];
$navigation = $data['navigation'] ?? [];
$isSuper    = $role === 'super_admin';

$currentUrl = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$pageTitle  = 'Settings';

$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$date = static fn (?string $value, string $format = 'M j, Y'): string => $value ? date($format, strtotime($value)) : '—';

// Tabs: every administrator manages their own account; the rest is super admin only.
$tabs = ['account' => ['My Account', 'fa-user-gear']];
if ($isSuper) {
    $tabs += [
        'evaluation' => ['Evaluation', 'fa-clipboard-check'],
        'security'   => ['Security', 'fa-shield-halved'],
        'system'     => ['System Information', 'fa-server'],
    ];
}

$initials = strtoupper(implode('', array_map(
    static fn ($part) => mb_substr($part, 0, 1),
    array_slice(preg_split('/\s+/', trim($me->fullName ?: $me->username)) ?: [], 0, 2)
)));
$hasPin = !empty($me->pinHash);

/* ---------------- Evaluation & Security settings ---------------- */
$definitions = Settings::definitions();
$settingsJson = [];
$securityGroups = [];
$lastChange = [];
if ($isSuper) {
    foreach (['evaluation', 'security'] as $section) {
        $settingsJson[$section] = [
            'values'   => Settings::values($section),
            'defaults' => array_map(static fn ($d) => $d['default'], Settings::definitions($section)),
        ];
    }
    $securityGroups = [];
    foreach (Settings::definitions('security') as $key => $definition) {
        $securityGroups[$definition['group']][$key] = $definition;
    }
    $groupIcons = [
        'Administrator sign-in'  => 'fa-user-shield',
        'Student sign-in'        => 'fa-user-graduate',
        'Sessions'               => 'fa-hourglass-half',
        'Trusted devices'        => 'fa-laptop',
        'Account Management PIN' => 'fa-key',
    ];
    $lastChange = [
        'evaluation' => Settings::lastChange('evaluation'),
        'security'   => Settings::lastChange('security'),
    ];
}

/* ---------------- System information (super admin) ---------------- */
$system = [];
if ($isSuper) {
    $one = static function (string $sql) use ($pdo) {
        try {
            return $pdo->query($sql)->fetchColumn();
        } catch (Throwable) {
            return null;
        }
    };
    $configured = static fn (string ...$keys): bool => array_reduce($keys, static fn ($ok, $k) => $ok && trim((string) ($_ENV[$k] ?? '')) !== '', true);

    $dbSize = $one("SELECT SUM(data_length + index_length) FROM information_schema.tables WHERE table_schema = DATABASE()");
    $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? null) == 443);

    $system['application'] = [
        ['Environment', ucfirst((string) ($_ENV['APP_ENV'] ?? 'production'))],
        ['Application URL', rtrim((string) ($_ENV['APP_URL'] ?? ''), '/')],
        ['Server time', date('M j, Y g:i A') . ' (' . date_default_timezone_get() . ')'],
        ['PHP version', PHP_VERSION],
        ['Web server', (string) ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown')],
        ['Upload limit', ini_get('upload_max_filesize') . ' per file · ' . ini_get('post_max_size') . ' per request'],
        ['Memory limit', (string) ini_get('memory_limit')],
    ];
    $system['database'] = [
        ['Server version', (string) ($one('SELECT VERSION()') ?? 'Unknown')],
        ['Database', (string) ($one('SELECT DATABASE()') ?? '—')],
        ['Size', $dbSize !== null ? number_format(((float) $dbSize) / 1048576, 2) . ' MB' : '—'],
        ['Tables', (string) ($one('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()') ?? '—')],
    ];
    $system['data'] = [
        ['Students', $one('SELECT COUNT(*) FROM students WHERE is_active = 1'), 'active', 'fa-user-graduate'],
        ['Teachers', $one('SELECT COUNT(*) FROM teachers WHERE is_active = 1'), 'active', 'fa-chalkboard-user'],
        ['Programs', $one('SELECT COUNT(*) FROM programs'), 'total', 'fa-book'],
        ['Administrators', $one("SELECT COUNT(*) FROM admins WHERE status = 'active'"), 'active', 'fa-users-gear'],
        ['Evaluation periods', $one('SELECT COUNT(*) FROM evaluation_periods WHERE is_archived = 0'), 'not archived', 'fa-calendar'],
        ['Activity log entries', $one('SELECT COUNT(*) FROM activity_logs'), 'total', 'fa-clock-rotate-left'],
    ];
    try {
        // Same rule as the dashboard and monitoring (EvaluationRepository::findActiveByDepartment):
        // a period is running while is_active = 1. The scheduler clears is_active when it closes one.
        $system['periods'] = $pdo->query(
            "SELECT target_dept, academic_year, semester, start_date, end_date
             FROM evaluation_periods WHERE is_active = 1
             ORDER BY target_dept"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $ex) {
        error_log('[SETTINGS] Open periods query failed: ' . $ex->getMessage());
        $system['periods'] = [];
    }
    // [label, ok?, detail when ok, detail when not]
    $system['services'] = [
        ['Email (SMTP)', $configured('SMTP_HOST', 'SMTP_USERNAME', 'SMTP_PASSWORD'), 'Sending from ' . ($_ENV['SMTP_FROM'] ?? $_ENV['SMTP_USERNAME'] ?? ''), 'Set SMTP_* in .env', 'fa-envelope'],
        ['AI comment summaries', $configured('GEMINI_API_KEY'), 'Model: ' . ($_ENV['GEMINI_MODEL'] ?? 'default'), 'Set GEMINI_API_KEY in .env', 'fa-wand-magic-sparkles'],
        ['Google Drive backup', $configured('GOOGLE_CLIENT_ID', 'GOOGLE_REFRESH_TOKEN', 'GOOGLE_DRIVE_FOLDER_ID'), 'Connected', 'Set GOOGLE_* in .env', 'fa-cloud-arrow-up'],
        ['Backup encryption key', $configured('BACKUP_ENCRYPTION_KEY'), 'Set', 'Set BACKUP_ENCRYPTION_KEY in .env', 'fa-lock'],
        ['Application key', strlen((string) ($_ENV['APP_KEY'] ?? '')) >= 32, 'Set (32+ characters)', 'APP_KEY must be at least 32 characters', 'fa-key'],
        ['HTTPS', $https, 'Secure connection', 'Not using HTTPS', 'fa-shield-halved'],
        ['Settings table', $one("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'settings'") == 1, 'Installed', 'Run scripts/sql/2026_11_25_settings.sql', 'fa-database'],
    ];
}

$card    = 'rounded-xl border border-slate-200 bg-white';
$cardHd  = 'flex items-start gap-3 border-b border-slate-100 px-5 py-4 sm:px-6';
$iconBox = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#6010FF]/10 text-[#6010FF] ring-1 ring-[#6010FF]/15';

/** Card header: icon, title, subtitle. */
$cardHeader = static function (string $icon, string $title, string $subtitle, string $extra = '') use ($e, $cardHd, $iconBox): string {
    return '<div class="' . $cardHd . '"><span class="' . $iconBox . '" aria-hidden="true"><i class="fa-solid ' . $e($icon) . ' text-sm"></i></span>'
        . '<div class="min-w-0 flex-1"><h3 class="text-sm font-semibold tracking-tight text-slate-900">' . $e($title) . '</h3>'
        . '<p class="mt-0.5 text-xs leading-relaxed text-slate-500">' . $e($subtitle) . '</p></div>' . $extra . '</div>';
};

/** Save bar at the bottom of the Evaluation and Security tabs. */
$saveBar = static function (string $section) use ($e, $lastChange): string {
    $last = $lastChange[$section] ?? null;
    $note = $last
        ? 'Last changed ' . date('M j, Y g:i A', strtotime($last['at'])) . ($last['by'] ? ' by ' . $e($last['by']) : '')
        : 'Using the default values.';
    return '<div class="sticky bottom-3 z-10 flex flex-col gap-3 rounded-xl border border-slate-200 bg-white/95 px-5 py-3.5 shadow-lg shadow-slate-900/5 backdrop-blur sm:flex-row sm:items-center sm:justify-between sm:px-6">'
        . '<p class="text-xs text-slate-500" data-status>' . $note . '</p>'
        . '<div class="flex flex-wrap gap-2 sm:justify-end">'
        . '<button type="button" class="se-btn se-btn--secondary" data-reset><i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i> <span class="sm:hidden">Defaults</span><span class="hidden sm:inline">Restore defaults</span></button>'
        . '<button type="button" class="se-btn se-btn--secondary" data-discard disabled>Discard</button>'
        . '<button type="submit" class="se-btn se-btn--primary" disabled><i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i> <span>Save changes</span></button>'
        . '</div></div>';
};
?>
<!DOCTYPE html>
<html lang="en" class="se-scroll">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Settings</title>

  <?php include_once __DIR__ . '/../../public/assets/includes/head.php'; ?>

  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/custom.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <?php require __DIR__ . '/../partials/theme_head.php'; ?>
</head>
<body class="se-canvas bg-slate-50 pb-xl">
  <div class="pb-lg relative mx-auto flex min-h-dvh max-w-screen-2xl">

    <?php require __DIR__ . '/../partials/header.php'; ?>
    <?php require __DIR__ . '/../partials/sidebar.php'; ?>

    <main class="min-h-screen w-full min-w-0 px-2 pb-8 pt-20 lg:ml-70 lg:px-10">
      <div class="mx-auto max-w-[1200px] space-y-6">

        <!-- ===== PAGE HEADER (banner) ===== -->
        <?php
          $servicesOk = $isSuper ? count(array_filter($system['services'], static fn ($svc) => $svc[1])) : 0;
          $servicesTotal = $isSuper ? count($system['services']) : 0;
          $servicesRate = $servicesTotal ? (int) round($servicesOk / $servicesTotal * 100) : 0;
        ?>
        <header id="hero" aria-labelledby="hero-title"
                class="relative isolate overflow-hidden rounded-2xl bg-[#2b2170] text-white shadow-sm">
          <img src="<?= BASE_URL ?>assets/images/school-img.jpeg" alt="" aria-hidden="true" loading="lazy" decoding="async"
               class="hero-photo absolute inset-0 -z-20 h-full w-full object-cover object-center opacity-40">
          <div class="hero-tint absolute inset-0 -z-10 bg-gradient-to-r from-[#24185f] via-[#3b2a8f]/90 to-[#4c3bb0]/75" aria-hidden="true"></div>
          <div class="hero-glow pointer-events-none absolute -right-24 -top-24 -z-10 h-72 w-72 rounded-full bg-violet-400/20 blur-3xl" aria-hidden="true"></div>

          <div class="grid gap-6 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center lg:gap-10">

            <!-- Left: who is signed in, title -->
            <div class="min-w-0">
              <!-- Current section; index.js keeps #crumbTab in sync with the open tab -->
              <span class="hero-chip inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold ring-1 ring-white/20 backdrop-blur-sm">
                <i class="fa-solid fa-gear text-[10px]" aria-hidden="true"></i>
                Settings · <span id="crumbTab"><?= $e(reset($tabs)[0]) ?></span>
              </span>

              <h1 id="hero-title" class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl xl:text-5xl">Settings</h1>
              <p class="mt-2 max-w-xl text-sm text-white/80 sm:text-base">
                <?= $isSuper
                  ? 'Manage your account, the student evaluation form, sign-in security and review system information.'
                  : 'Manage your profile, password and trusted devices.' ?>
              </p>

              <div class="mt-5 flex min-w-0 items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white text-sm font-bold text-[#2b2170]" aria-hidden="true"><?= $e($initials ?: '?') ?></span>
                <div class="min-w-0">
                  <p class="truncate text-sm font-semibold"><?= $e($me->fullName ?: $me->username) ?></p>
                  <p class="truncate text-xs text-white/70">@<?= $e($me->username) ?> · <?= $e(Admin::roleLabel($me->role)) ?></p>
                </div>
              </div>
            </div>

            <!-- Right: system status (super admin) or account summary -->
            <div class="w-full lg:w-80">
              <?php if ($isSuper): ?>
                <p class="text-xs font-semibold uppercase tracking-wider text-white/75">Services configured</p>
                <div class="hero-glass mt-2 rounded-2xl bg-white/10 p-4 ring-1 ring-white/20 backdrop-blur-md sm:p-5">
                  <div class="flex items-end justify-between gap-3">
                    <p class="text-4xl font-extrabold leading-none tracking-tight tabular-nums xl:text-5xl"><?= $servicesOk ?><span class="text-xl font-bold text-white/60">/<?= $servicesTotal ?></span></p>
                    <p class="text-right text-xs text-white/75"><?= $servicesOk === $servicesTotal ? 'Everything is set up' : ($servicesTotal - $servicesOk) . ' need' . ($servicesTotal - $servicesOk === 1 ? 's' : '') . ' attention' ?></p>
                  </div>
                  <div class="hero-track mt-4 h-2 overflow-hidden rounded-full bg-white/15" role="progressbar" aria-label="Services configured" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $servicesRate ?>">
                    <div class="h-full rounded-full <?= $servicesOk === $servicesTotal ? 'bg-white' : 'bg-amber-300' ?>" style="width: <?= $servicesRate ?>%"></div>
                  </div>
                  <div class="mt-4 grid grid-cols-2 gap-2">
                    <div class="hero-tile rounded-xl bg-white/10 px-3 py-2.5">
                      <p class="text-[10px] font-medium uppercase tracking-wide text-white/70">Running evaluations</p>
                      <p class="mt-0.5 text-lg font-bold tabular-nums"><?= count($system['periods']) ?></p>
                    </div>
                    <div class="hero-tile rounded-xl bg-white/10 px-3 py-2.5">
                      <p class="text-[10px] font-medium uppercase tracking-wide text-white/70">Environment</p>
                      <p class="mt-0.5 truncate text-lg font-bold"><?= $e(ucfirst((string) ($_ENV['APP_ENV'] ?? 'production'))) ?></p>
                    </div>
                  </div>
                  <button type="button" data-go-tab="system"
                    class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-white/85 underline-offset-2 hover:text-white hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    View system information <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                  </button>
                </div>
              <?php else: ?>
                <p class="text-xs font-semibold uppercase tracking-wider text-white/75">Your account</p>
                <div class="hero-glass mt-2 rounded-2xl bg-white/10 p-4 ring-1 ring-white/20 backdrop-blur-md sm:p-5">
                  <div class="grid grid-cols-2 gap-2">
                    <div class="hero-tile rounded-xl bg-white/10 px-3 py-2.5">
                      <p class="text-[10px] font-medium uppercase tracking-wide text-white/70">Role</p>
                      <p class="mt-0.5 truncate text-sm font-bold"><?= $e(Admin::roleLabel($me->role)) ?></p>
                    </div>
                    <div class="hero-tile rounded-xl bg-white/10 px-3 py-2.5">
                      <p class="text-[10px] font-medium uppercase tracking-wide text-white/70">Member since</p>
                      <p class="mt-0.5 truncate text-sm font-bold"><?= $e($date($me->createdAt)) ?></p>
                    </div>
                  </div>
                  <p class="mt-3 text-xs text-white/75">Keep your email up to date: sign-in codes are sent there.</p>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </header>

        <?php if (count($tabs) > 1): ?>
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white px-3 sm:px-5">
              <div role="tablist" aria-label="Settings sections" class="-mb-px flex gap-1 overflow-x-auto" id="settingsTabs">
                <?php foreach ($tabs as $id => [$label, $icon]): ?>
                  <button type="button" role="tab" id="tab-<?= $id ?>" aria-controls="panel-<?= $id ?>" data-tab="<?= $id ?>"
                    aria-selected="<?= $id === 'account' ? 'true' : 'false' ?>" tabindex="<?= $id === 'account' ? '0' : '-1' ?>"
                    class="inline-flex shrink-0 items-center gap-2 border-b-2 border-transparent px-3 py-3.5 text-sm font-medium text-slate-500 transition hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#6010FF] aria-selected:border-[#6010FF] aria-selected:text-[#6010FF]">
                    <i class="fa-solid <?= $icon ?> text-xs" aria-hidden="true"></i>
                    <?= $e($label) ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>
        <?php endif; ?>

        <!-- =================================================================
             MY ACCOUNT
        ================================================================== -->
        <section id="panel-account" role="tabpanel" aria-labelledby="tab-account" data-panel="account" class="grid grid-cols-1 gap-6 lg:grid-cols-5">

          <div class="space-y-6 lg:col-span-3">
            <!-- Profile -->
            <form id="profileForm" class="<?= $card ?>" novalidate>
              <?= $cardHeader('fa-id-card', 'Profile', 'Your name and email appear in activity logs and receive sign-in codes.') ?>
              <div class="space-y-5 px-5 py-5 sm:px-6">
                <div class="flex items-center gap-4">
                  <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#7230FF] to-[#6010FF] text-lg font-bold text-white" aria-hidden="true" id="profileInitials"><?= $e($initials ?: '?') ?></span>
                  <div class="min-w-0">
                    <p class="truncate text-base font-semibold text-slate-900" id="profileName"><?= $e($me->fullName ?: $me->username) ?></p>
                    <p class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                      <span class="font-mono">@<?= $e($me->username) ?></span>
                      <span class="rounded-md bg-[#6010FF]/10 px-2 py-0.5 font-semibold text-[#6010FF]"><?= $e(Admin::roleLabel($me->role)) ?></span>
                      <span>Member since <?= $e($date($me->createdAt)) ?></span>
                    </p>
                  </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                  <div>
                    <label for="pfFullName" class="se-label">Full name <span class="se-required">*</span></label>
                    <input id="pfFullName" name="full_name" class="se-input" maxlength="100" autocomplete="name" value="<?= $e($me->fullName) ?>" required>
                    <p class="se-field-error" data-error-for="full_name" hidden></p>
                  </div>
                  <div>
                    <label for="pfEmail" class="se-label">Email <span class="se-required">*</span></label>
                    <input id="pfEmail" name="email" type="email" class="se-input" maxlength="100" autocomplete="email" value="<?= $e($me->email) ?>" required>
                    <p class="se-field-error" data-error-for="email" hidden></p>
                  </div>
                  <div class="sm:col-span-2">
                    <label for="pfUsername" class="se-label">Username</label>
                    <input id="pfUsername" class="se-input bg-slate-50 text-slate-500" value="<?= $e($me->username) ?>" readonly aria-describedby="pfUsernameHelp">
                    <p id="pfUsernameHelp" class="se-help"><?= $isSuper ? 'Change usernames in Account Management.' : 'Ask a super admin to change your username.' ?></p>
                  </div>
                </div>
              </div>
              <div class="flex justify-end border-t border-slate-100 px-5 py-3.5 sm:px-6">
                <button type="submit" class="se-btn se-btn--primary"><i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i> <span>Save profile</span></button>
              </div>
            </form>

            <!-- Password -->
            <form id="passwordForm" class="<?= $card ?>" novalidate>
              <?= $cardHeader('fa-lock', 'Change password', 'Use 8–72 characters with at least one letter and one number.') ?>
              <div class="grid grid-cols-1 gap-4 px-5 py-5 sm:grid-cols-2 sm:px-6">
                <input type="text" name="username" value="<?= $e($me->username) ?>" autocomplete="username" hidden>
                <div class="sm:col-span-2">
                  <label for="pwCurrent" class="se-label">Current password <span class="se-required">*</span></label>
                  <input id="pwCurrent" name="current_password" type="password" class="se-input" autocomplete="current-password" maxlength="72" required>
                  <p class="se-field-error" data-error-for="current_password" hidden></p>
                </div>
                <div>
                  <label for="pwNew" class="se-label">New password <span class="se-required">*</span></label>
                  <input id="pwNew" name="new_password" type="password" class="se-input" autocomplete="new-password" maxlength="72" required>
                  <p class="se-field-error" data-error-for="new_password" hidden></p>
                </div>
                <div>
                  <label for="pwConfirm" class="se-label">Confirm new password <span class="se-required">*</span></label>
                  <input id="pwConfirm" name="confirm_password" type="password" class="se-input" autocomplete="new-password" maxlength="72" required>
                  <p class="se-field-error" data-error-for="confirm_password" hidden></p>
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-500 sm:col-span-2">
                  <input type="checkbox" data-show-passwords class="h-4 w-4 rounded border-slate-300 accent-[#6010FF]"> Show passwords
                </label>
              </div>
              <div class="flex justify-end border-t border-slate-100 px-5 py-3.5 sm:px-6">
                <button type="submit" class="se-btn se-btn--primary"><i class="fa-solid fa-key text-xs" aria-hidden="true"></i> <span>Change password</span></button>
              </div>
            </form>
          </div>

          <div class="space-y-6 lg:col-span-2">
            <!-- Trusted devices -->
            <div class="<?= $card ?>" id="devicesCard">
              <?= $cardHeader('fa-laptop', 'Trusted devices', 'Browsers that skip the email verification code when you sign in.') ?>
              <ul id="deviceList" class="divide-y divide-slate-100" aria-live="polite">
                <li class="px-5 py-4 sm:px-6"><span class="inline-block h-4 w-40 animate-pulse rounded bg-slate-100"></span></li>
              </ul>
              <div class="flex justify-end border-t border-slate-100 px-5 py-3 sm:px-6">
                <button type="button" id="revokeAllDevices" class="se-btn se-btn--danger" hidden>
                  <i class="fa-solid fa-ban text-xs" aria-hidden="true"></i> Remove all
                </button>
              </div>
            </div>

            <?php if ($isSuper): ?>
              <!-- Account Management PIN -->
              <form id="pinForm" class="<?= $card ?>" novalidate>
                <?= $cardHeader('fa-key', 'Account Management PIN', $hasPin ? 'Change the 6-digit PIN that opens Account Management.' : 'You have not set a PIN yet. Set one here or the first time you open Account Management.') ?>
                <div class="grid grid-cols-2 gap-4 px-5 py-5 sm:px-6">
                  <div class="col-span-2">
                    <label for="pinPassword" class="se-label">Account password <span class="se-required">*</span></label>
                    <input id="pinPassword" name="account_password" type="password" class="se-input" autocomplete="current-password" maxlength="72" required>
                    <p class="se-field-error" data-error-for="pin_password" hidden></p>
                  </div>
                  <div>
                    <label for="pinNew" class="se-label">New PIN <span class="se-required">*</span></label>
                    <input id="pinNew" name="pin" type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" class="se-input text-center font-mono tracking-[0.4em]" required>
                  </div>
                  <div>
                    <label for="pinConfirm" class="se-label">Confirm PIN <span class="se-required">*</span></label>
                    <input id="pinConfirm" name="pin_confirm" type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" class="se-input text-center font-mono tracking-[0.4em]" required>
                  </div>
                  <p class="se-field-error col-span-2 -mt-2" data-error-for="new_pin" hidden></p>
                </div>
                <div class="flex justify-end border-t border-slate-100 px-5 py-3.5 sm:px-6">
                  <button type="submit" class="se-btn se-btn--primary"><i class="fa-solid fa-key text-xs" aria-hidden="true"></i> <span><?= $hasPin ? 'Change PIN' : 'Set PIN' ?></span></button>
                </div>
              </form>
            <?php endif; ?>

            <!-- Appearance -->
            <div class="<?= $card ?>">
              <?= $cardHeader('fa-circle-half-stroke', 'Appearance', 'Saved in this browser only.') ?>
              <div class="grid grid-cols-2 gap-3 px-5 py-5 sm:px-6" role="radiogroup" aria-label="Theme">
                <?php foreach (['light' => ['Light', 'fa-sun'], 'dark' => ['Dark', 'fa-moon']] as $theme => [$label, $icon]): ?>
                  <button type="button" role="radio" data-theme-choice="<?= $theme ?>" aria-checked="false"
                    class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-left text-sm font-medium text-slate-700 transition hover:border-[#6010FF]/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6010FF] aria-checked:border-[#6010FF] aria-checked:bg-[#6010FF]/5 aria-checked:text-[#6010FF]">
                    <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i> <?= $label ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </section>

        <?php if ($isSuper): ?>
        <!-- =================================================================
             EVALUATION
        ================================================================== -->
        <form id="panel-evaluation" role="tabpanel" aria-labelledby="tab-evaluation" data-panel="evaluation" data-section="evaluation" class="space-y-6" hidden novalidate>

          <div class="se-note se-note--info">
            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
            <div>
              <p class="se-note__title">Applies to the student evaluation form</p>
              <p>Changes show the next time a student opens the form. Answers already submitted are not changed.</p>
            </div>
          </div>

          <div class="<?= $card ?>">
            <?= $cardHeader('fa-face-smile', $definitions['evaluation.rating_labels']['label'], $definitions['evaluation.rating_labels']['help']) ?>
            <div class="grid grid-cols-1 gap-3 px-5 py-5 sm:grid-cols-5 sm:px-6" data-setting="evaluation.rating_labels" data-type="labels">
              <?php foreach (['😠', '🙁', '😐', '🙂', '🤩'] as $i => $emoji): ?>
                <label class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 sm:flex-col sm:items-stretch sm:text-center">
                  <span class="text-2xl sm:text-3xl" aria-hidden="true"><?= $emoji ?></span>
                  <span class="sr-only">Label for rating <?= $i + 1 ?></span>
                  <input class="se-input sm:text-center" data-index="<?= $i ?>" maxlength="30">
                  <span class="hidden text-[11px] font-semibold text-slate-400 sm:block"><?= $i + 1 ?></span>
                </label>
              <?php endforeach; ?>
              <p class="se-field-error sm:col-span-5" data-error-for="evaluation.rating_labels" hidden></p>
            </div>
          </div>

          <div class="<?= $card ?>">
            <?= $cardHeader('fa-comment-dots', 'Comment length', 'Each teacher needs a written comment within these limits.') ?>
            <div class="grid grid-cols-1 gap-4 px-5 py-5 sm:grid-cols-2 sm:px-6">
              <?php foreach (['evaluation.comment_min', 'evaluation.comment_max'] as $key): $d = $definitions[$key]; ?>
                <div data-setting="<?= $key ?>" data-type="int">
                  <label for="f-<?= $e($key) ?>" class="se-label"><?= $e($d['label']) ?></label>
                  <div class="relative">
                    <input id="f-<?= $e($key) ?>" type="number" inputmode="numeric" min="<?= $d['min'] ?>" max="<?= $d['max'] ?>" step="1" class="se-input pr-24">
                    <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"><?= $e($d['unit']) ?></span>
                  </div>
                  <p class="se-help"><?= $e($d['help']) ?> <?= $d['min'] ?>–<?= $d['max'] ?>, default <?= $e($d['default']) ?>.</p>
                  <p class="se-field-error" data-error-for="<?= $e($key) ?>" hidden></p>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="<?= $card ?>">
            <?php $d = $definitions['evaluation.starters']; ?>
            <?= $cardHeader('fa-bolt', $d['label'], $d['help'] . ' Up to ' . $d['max_items'] . '.') ?>
            <div class="space-y-3 px-5 py-5 sm:px-6" data-setting="evaluation.starters" data-type="starters" data-max="<?= $d['max_items'] ?>">
              <ol class="space-y-3" data-starter-list></ol>
              <p class="rounded-xl border border-dashed border-slate-200 px-4 py-6 text-center text-sm text-slate-500" data-starter-empty hidden>No quick starters. Students will write their comment from scratch.</p>
              <p class="se-field-error" data-error-for="evaluation.starters" hidden></p>
              <button type="button" class="se-btn se-btn--secondary" data-starter-add><i class="fa-solid fa-plus text-xs" aria-hidden="true"></i> Add quick starter</button>
            </div>
          </div>

          <?= $saveBar('evaluation') ?>
        </form>

        <!-- =================================================================
             SECURITY
        ================================================================== -->
        <form id="panel-security" role="tabpanel" aria-labelledby="tab-security" data-panel="security" data-section="security" class="space-y-6" hidden novalidate>

          <div class="se-note se-note--warn">
            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
            <div>
              <p class="se-note__title">These limits protect every account</p>
              <p>Changes apply to the next sign-in, verification code or page load. Each value has a safe minimum and maximum.</p>
            </div>
          </div>

          <?php foreach ($securityGroups as $group => $items): ?>
            <div class="<?= $card ?>">
              <?= $cardHeader($groupIcons[$group] ?? 'fa-shield-halved', $group, match ($group) {
                  'Administrator sign-in'  => 'Password attempts and the emailed verification code for administrators.',
                  'Student sign-in'        => 'The emailed verification code students receive on a new browser.',
                  'Sessions'               => 'Automatic sign-out after a period of inactivity.',
                  'Trusted devices'        => 'Browsers that skip the verification code after "Trust this browser".',
                  'Account Management PIN' => 'The 6-digit PIN that protects Account Management.',
                  default                  => '',
              }) ?>
              <div class="divide-y divide-slate-100">
                <?php foreach ($items as $key => $d): ?>
                  <div class="grid grid-cols-1 gap-3 px-5 py-4 sm:grid-cols-[1fr_200px] sm:items-center sm:px-6" data-setting="<?= $e($key) ?>" data-type="int">
                    <div>
                      <label for="f-<?= $e($key) ?>" class="text-sm font-medium text-slate-900"><?= $e($d['label']) ?></label>
                      <p class="mt-0.5 text-xs leading-relaxed text-slate-500"><?= $e($d['help']) ?></p>
                    </div>
                    <div>
                      <div class="relative">
                        <input id="f-<?= $e($key) ?>" type="number" inputmode="numeric" min="<?= $d['min'] ?>" max="<?= $d['max'] ?>" step="1" class="se-input pr-20">
                        <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"><?= $e($d['unit']) ?></span>
                      </div>
                      <p class="mt-1 text-[11px] text-slate-400"><?= $d['min'] ?>–<?= $d['max'] ?> · default <?= $e($d['default']) ?></p>
                      <p class="se-field-error" data-error-for="<?= $e($key) ?>" hidden></p>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>

          <?= $saveBar('security') ?>
        </form>

        <!-- =================================================================
             SYSTEM INFORMATION
        ================================================================== -->
        <section id="panel-system" role="tabpanel" aria-labelledby="tab-system" data-panel="system" class="space-y-6" hidden>

          <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
            <?php foreach ($system['data'] as [$label, $value, $note, $icon]): ?>
              <article class="<?= $card ?> p-4 sm:p-5">
                <div class="flex items-center justify-between">
                  <span class="<?= $iconBox ?>" aria-hidden="true"><i class="fa-solid <?= $icon ?> text-sm"></i></span>
                  <span class="text-[11px] font-medium text-slate-400"><?= $e($note) ?></span>
                </div>
                <p class="mt-4 text-[11px] font-semibold uppercase tracking-wide text-slate-500"><?= $e($label) ?></p>
                <p class="mt-1 text-2xl font-bold tabular-nums tracking-tight text-slate-900"><?= $value === null ? '—' : number_format((int) $value) ?></p>
              </article>
            <?php endforeach; ?>
          </div>

          <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <?php foreach (['application' => ['fa-cube', 'Application', 'Server and runtime the app is running on.'], 'database' => ['fa-database', 'Database', 'MySQL / MariaDB connection used by Smart-Eval.']] as $key => [$icon, $title, $subtitle]): ?>
              <div class="<?= $card ?>">
                <?= $cardHeader($icon, $title, $subtitle) ?>
                <dl class="divide-y divide-slate-100">
                  <?php foreach ($system[$key] as [$label, $value]): ?>
                    <div class="grid grid-cols-[140px_1fr] gap-3 px-5 py-3 text-sm sm:px-6">
                      <dt class="text-slate-500"><?= $e($label) ?></dt>
                      <dd class="min-w-0 break-words font-medium text-slate-800"><?= $e($value) ?></dd>
                    </div>
                  <?php endforeach; ?>
                </dl>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="<?= $card ?>">
              <?= $cardHeader('fa-plug', 'Services & configuration', 'Read from the server .env file. Keys and passwords are never shown.') ?>
              <ul class="divide-y divide-slate-100">
                <?php foreach ($system['services'] as [$label, $ok, $okText, $badText, $icon]): ?>
                  <li class="flex items-center gap-3 px-5 py-3 sm:px-6">
                    <i class="fa-solid <?= $icon ?> w-4 text-center text-sm text-slate-400" aria-hidden="true"></i>
                    <div class="min-w-0 flex-1">
                      <p class="text-sm font-medium text-slate-800"><?= $e($label) ?></p>
                      <p class="truncate text-xs text-slate-500"><?= $e($ok ? $okText : $badText) ?></p>
                    </div>
                    <?php if ($ok): ?>
                      <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>OK</span>
                    <?php else: ?>
                      <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Check</span>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
              <div class="flex flex-col gap-2 border-t border-slate-100 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-xs text-slate-500">Send a test message to <strong class="font-medium text-slate-700"><?= $e($me->email) ?></strong>.</p>
                <button type="button" id="testEmailBtn" class="se-btn se-btn--secondary"><i class="fa-solid fa-paper-plane text-xs" aria-hidden="true"></i> <span>Send test email</span></button>
              </div>
            </div>

            <div class="<?= $card ?>">
              <?= $cardHeader('fa-calendar-check', 'Open evaluation periods', 'Periods students can answer right now.') ?>
              <?php if ($system['periods']): ?>
                <ul class="divide-y divide-slate-100">
                  <?php foreach ($system['periods'] as $p): ?>
                    <li class="flex items-start gap-3 px-5 py-3.5 sm:px-6">
                      <span class="mt-0.5 rounded-md bg-[#6010FF]/10 px-2 py-0.5 text-[11px] font-semibold uppercase text-[#6010FF]"><?= $e($p['target_dept']) ?></span>
                      <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-800">A.Y. <?= $e($p['academic_year']) ?> · <?= $e($p['semester']) ?></p>
                        <p class="text-xs text-slate-500"><?= $e($date($p['start_date'], 'M j, Y g:i A')) ?> – <?= $e($date($p['end_date'], 'M j, Y g:i A')) ?></p>
                      </div>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php else: ?>
                <p class="px-5 py-8 text-center text-sm text-slate-500 sm:px-6">No evaluation period is open.</p>
              <?php endif; ?>
            </div>
          </div>
        </section>
        <?php endif; ?>

      </div>
    </main>
  </div>

<script>
window.BASE_URL = <?= json_encode(BASE_URL) ?>;
window.API_URL = <?= json_encode($_ENV['APP_API'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
window.SETTINGS_PAGE = <?= json_encode([
    'isSuper'  => $isSuper,
    'sections' => $settingsJson,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="<?= BASE_URL ?>assets/js/common/modal.js"></script>
<script src="<?= BASE_URL ?>assets/js/admin/settings/index.js" type="module"></script>
<?php $autoLogoutRole = 'admin';
require __DIR__ . '/../partials/auto_logout.php'; ?>
</body>
</html>
