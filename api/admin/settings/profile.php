<?php

declare(strict_types=1);

// Settings · POST JSON {full_name, email}: your own profile (any administrator).
// Access, method and CSRF are enforced by ApiSecurity (app/api_bootstrap.php).

require_once dirname(__DIR__, 3) . '/app/api_bootstrap.php';

use App\Controllers\Admin\SettingsController;

SettingsController::respond(
    static fn () => SettingsController::make($pdo)->profile(SettingsController::input()),
    'Profile updated.'
);
