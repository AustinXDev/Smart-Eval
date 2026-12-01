<?php

declare(strict_types=1);

// Settings · POST JSON {account_password, pin, pin_confirm}: change the Account Management PIN (super admin).
// Access, method and CSRF are enforced by ApiSecurity (app/api_bootstrap.php).

require_once dirname(__DIR__, 3) . '/app/api_bootstrap.php';

use App\Controllers\Admin\SettingsController;

SettingsController::respond(
    static fn () => SettingsController::make($pdo)->pin(SettingsController::input()),
    'PIN changed.'
);
