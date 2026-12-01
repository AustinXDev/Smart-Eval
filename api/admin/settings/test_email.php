<?php

declare(strict_types=1);

// Settings · POST JSON {}: send a test email to your own address (super admin).
// Access, method and CSRF are enforced by ApiSecurity (app/api_bootstrap.php).

require_once dirname(__DIR__, 3) . '/app/api_bootstrap.php';

use App\Controllers\Admin\SettingsController;

SettingsController::respond(
    static fn () => SettingsController::make($pdo)->testEmail(),
    'Test email sent.'
);
