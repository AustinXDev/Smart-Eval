<?php

declare(strict_types=1);

// Settings · POST JSON {device_id} or {all: true}: stop trusting your device(s) (any administrator).
// Access, method and CSRF are enforced by ApiSecurity (app/api_bootstrap.php).

require_once dirname(__DIR__, 3) . '/app/api_bootstrap.php';

use App\Controllers\Admin\SettingsController;

SettingsController::respond(
    static fn () => SettingsController::make($pdo)->revokeDevice(SettingsController::input()),
    'Device removed.'
);
