<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Admin;
use App\Repositories\AdminRepo\AdminRepository;
use App\Repositories\TrustedDeviceRepo\TrustedDeviceRepository;
use App\Services\Admin\AccountPinService;
use App\Services\Admin\AdminAccountService;
use App\Services\Settings\Settings;
use App\Services\Settings\SettingsValidationException;
use App\Services\TrustedDeviceServices\TrustedDeviceService;
use PDO;
use RuntimeException;

/**
 * Settings page endpoints (api/admin/settings/*).
 *
 * My Account (profile, password, trusted devices) is open to every signed-in
 * administrator and only ever touches their own account. Saving Evaluation /
 * Security settings, the PIN and the test email are super admin only; that
 * is enforced by ApiSecurity::policy before these methods run.
 */
final class SettingsController
{
    /** Wrong current passwords allowed per session before it is signed out. */
    private const MAX_PASSWORD_FAILURES = 5;

    public function __construct(
        private PDO $pdo,
        private AdminRepository $admins
    ) {
    }

    /* ---------------- Evaluation / Security (super admin) ---------------- */

    public function save(array $input): array
    {
        $section = (string) ($input['section'] ?? '');
        if (!in_array($section, ['evaluation', 'security'], true)) {
            throw new RuntimeException('Unknown settings section.');
        }

        $values = is_array($input['values'] ?? null) ? $input['values'] : [];
        $changed = Settings::save($section, $values, $this->me()->adminId);

        return [
            'section' => $section,
            'changed' => count($changed),
            'values'  => Settings::values($section),
        ];
    }

    /* ---------------- My Account (every administrator) ---------------- */

    public function profile(array $input): array
    {
        $me = $this->me();
        $fullName = trim(preg_replace('/\s+/u', ' ', (string) ($input['full_name'] ?? '')) ?? '');
        $email = strtolower(trim((string) ($input['email'] ?? '')));

        $errors = [];
        if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
            $errors['full_name'] = 'Enter your full name (2–100 characters).';
        }
        if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif ($this->admins->emailExists($email, $me->adminId)) {
            $errors['email'] = 'This email is already used by another administrator.';
        }
        if ($errors) {
            throw new SettingsValidationException($errors);
        }

        $this->admins->updateProfile($me->adminId, $fullName, $email);

        return ['full_name' => $fullName, 'email' => $email];
    }

    public function password(array $input): array
    {
        $me = $this->me();
        $current = (string) ($input['current_password'] ?? '');
        $new = (string) ($input['new_password'] ?? '');
        $confirm = (string) ($input['confirm_password'] ?? '');

        if ($current === '' || !password_verify($current, $me->passwordHash)) {
            $failures = (int) ($_SESSION['settings_password_failures'] ?? 0) + 1;
            $_SESSION['settings_password_failures'] = $failures;

            if ($failures >= self::MAX_PASSWORD_FAILURES) {
                unset($_SESSION['admin_authenticated'], $_SESSION['admin_id'], $_SESSION['settings_password_failures']);
                throw new RuntimeException('Too many incorrect passwords. You have been signed out for your security.');
            }

            throw new SettingsValidationException(['current_password' => 'Your current password is incorrect.']);
        }

        $errors = [];
        if (($problem = AdminAccountService::passwordError($new)) !== null) {
            $errors['new_password'] = $problem;
        } elseif (password_verify($new, $me->passwordHash)) {
            $errors['new_password'] = 'Choose a password different from your current one.';
        } elseif (!hash_equals($new, $confirm)) {
            $errors['confirm_password'] = 'The passwords do not match.';
        }
        if ($errors) {
            throw new SettingsValidationException($errors);
        }

        $this->admins->updatePassword($me->adminId, password_hash($new, PASSWORD_DEFAULT));
        unset($_SESSION['settings_password_failures']);
        session_regenerate_id(true);

        return [];
    }

    /** Super admin: change the Account Management PIN (needs the account password). */
    public function pin(array $input): array
    {
        $field = static fn (string $message): array => [str_contains($message, 'password') ? 'pin_password' : 'new_pin' => $message];

        try {
            (new AccountPinService($this->admins))->setPin(
                $this->me(),
                (string) ($input['account_password'] ?? ''),
                (string) ($input['pin'] ?? ''),
                (string) ($input['pin_confirm'] ?? '')
            );
        } catch (RuntimeException $e) {
            // Show PIN problems next to the right field; lockout stays a page message.
            if (str_contains($e->getMessage(), 'Too many attempts')) {
                throw $e;
            }
            throw new SettingsValidationException($field($e->getMessage()));
        }

        return [];
    }

    public function devices(): array
    {
        $devices = $this->trustedDevices()->listDevices('admin', (string) $this->me()->adminId);

        return [
            'devices' => array_map(static fn (array $d): array => [
                'device_id'    => (int) $d['device_id'],
                'device_name'  => (string) ($d['device_name'] ?: 'Unknown browser'),
                'created_at'   => $d['created_at'] ?? null,
                'last_used_at' => $d['last_used_at'] ?? null,
                'expires_at'   => $d['expires_at'] ?? null,
                'is_current'   => (bool) ($d['is_current'] ?? false),
            ], $devices),
        ];
    }

    public function revokeDevice(array $input): array
    {
        $adminId = (string) $this->me()->adminId;
        $service = $this->trustedDevices();
        $current = array_column(
            array_filter($service->listDevices('admin', $adminId), static fn ($d) => !empty($d['is_current'])),
            'device_id'
        );

        if (!empty($input['all'])) {
            $count = $service->revokeAll('admin', $adminId);
            $service->clearCurrentCookie('admin', $adminId);
            return ['removed' => $count];
        }

        $deviceId = (int) ($input['device_id'] ?? 0);
        if ($deviceId <= 0 || !$service->revoke('admin', $adminId, $deviceId)) {
            throw new RuntimeException('That device is no longer trusted.');
        }
        if (in_array($deviceId, array_map('intval', $current), true)) {
            $service->clearCurrentCookie('admin', $adminId);
        }

        return ['removed' => 1];
    }

    /* ---------------- System information (super admin) ---------------- */

    public function testEmail(): array
    {
        $me = $this->me();
        $name = htmlspecialchars($me->fullName ?: $me->username, ENT_QUOTES, 'UTF-8');
        $time = date('F j, Y g:i A');

        $sent = (new \App\providers\EmailProvider())->send(
            $me->email,
            'Smart-Eval test email',
            "<div style=\"font-family:Arial,sans-serif;font-size:14px;color:#1f2937;line-height:1.6\">
               <p>Hi {$name},</p>
               <p>This is a test email from <strong>Smart-Eval</strong> Settings. If you are reading it, outgoing email is working.</p>
               <p style=\"color:#6b7280;font-size:12px\">Sent {$time}</p>
             </div>"
        );

        if (!$sent) {
            throw new RuntimeException('The test email could not be sent. Check the SMTP settings in the server .env file.');
        }

        return ['email' => $me->email];
    }

    /* ---------------- Helpers ---------------- */

    private function me(): Admin
    {
        return $this->admins->findById((int) ($_SESSION['admin_id'] ?? 0))
            ?? throw new RuntimeException('Administrator account not found.');
    }

    private function trustedDevices(): TrustedDeviceService
    {
        return new TrustedDeviceService(new TrustedDeviceRepository($this->pdo), (string) ($_ENV['APP_KEY'] ?? ''));
    }

    public static function make(PDO $pdo): self
    {
        return new self($pdo, new AdminRepository($pdo));
    }

    /** JSON body of the request (ApiSecurity has already checked it is JSON). */
    public static function input(): array
    {
        $data = json_decode((string) file_get_contents('php://input'), true);

        return is_array($data) ? $data : [];
    }

    /** 200 success · 422 field errors · 400 rule message · 500 other. */
    public static function respond(callable $action, string $successMessage = ''): void
    {
        try {
            echo json_encode(['status' => 'success', 'message' => $successMessage, 'data' => $action()]);
        } catch (SettingsValidationException $e) {
            http_response_code(422);
            echo json_encode(['status' => 'error', 'message' => $e->getMessage(), 'errors' => $e->errors()]);
        } catch (\Throwable $e) {
            http_response_code($e instanceof RuntimeException ? 400 : 500);
            echo json_encode(['status' => 'error', 'message' => \App\middleware\ApiSecurity::publicMessage($e)]);
        }
    }
}
