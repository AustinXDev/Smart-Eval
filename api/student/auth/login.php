<?php

require_once dirname(__DIR__, 3) . '/app/api_bootstrap.php';

require_once __DIR__ . '/../../../app/init.php';

use App\Controllers\Login\LoginController;
use App\Repositories\StudentRepo\StudentRepository;
use App\Repositories\StudentRepo\LoginAttemptRepository;
use App\Repositories\StudentRepo\TwoFactorRepository;
use App\Repositories\StudentRepo\EvaluationRepository;
use App\Repositories\TrustedDeviceRepo\TrustedDeviceRepository;
use App\Services\LoginServices\AuthService;
use App\Services\TrustedDeviceServices\TrustedDeviceService;
use App\Services\LoginServices\LoginRateLimiter;
use App\Services\LoginServices\EvaluationRedirectResolver;
use App\Services\TwoFactorServices\TwoFactorService;
use App\providers\EmailProvider;
use App\Session\SessionManager;

header('Content-Type: application/json');

$input = json_decode(
    file_get_contents('php://input'),
    true
) ?? [];


$ip = $_SERVER['REMOTE_ADDR'] ?? '';

try {

    /*
     * Database
     */
    require_once __DIR__ . '/../../../app/config/database.php';


    /*
     * Session
     */
    $session = new SessionManager();


    /*
     * Repositories
     */
    $students = new StudentRepository($pdo);

    $loginAttemptRepo = new LoginAttemptRepository($pdo);

    $twoFactorRepo = new TwoFactorRepository($pdo);

    $evaluationRepo = new EvaluationRepository($pdo);

    $trustedDeviceRepo = new TrustedDeviceRepository($pdo);


    /*
     * Email
     */
    $mailer = new EmailProvider();


    /*
     * 2FA Service
     */
    $twoFactor = new TwoFactorService(
        $students,
        $twoFactorRepo,
        $mailer
    );


    /*
     * Login rate limiter
     */
    $rateLimiter = new LoginRateLimiter(
        $loginAttemptRepo
    );


    /*
     * Evaluation redirect resolver
     */
    $redirectResolver = new EvaluationRedirectResolver(
        $students,
        $evaluationRepo
    );


    /*
     * Authentication service
     */
    $trustedDeviceService = new TrustedDeviceService($trustedDeviceRepo, $_ENV['APP_KEY']);

    $auth = new AuthService(
        $students,
        $rateLimiter,
        $redirectResolver,
        $session,
        $twoFactor,
        $trustedDeviceService
    );


    /*
     * Controller
     */
    $controller = new LoginController(
        $auth
    );


    /*
     * Login
     */
    $response = $controller->handle(
        $input,
        $ip
    );




    // The "Trust this browser for N days" checkbox shows the configured duration.
    if (is_array($response) && ($response['status'] ?? '') === '2fa_required') {
        $response['trust_days'] = \App\Services\Settings\Settings::int('security.student_trust_days');
    }

    http_response_code(200);

    echo json_encode($response);

} catch (Throwable $e) {

    http_response_code(400);

    // No file path in the response; database/engine errors get a generic message.
    echo json_encode([
        'status' => 'error',
        'message' => \App\middleware\ApiSecurity::publicMessage($e),
    ]);
}
