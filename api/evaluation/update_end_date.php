<?php

/**
 * POST (JSON) { period_id, end_date }
 * Changes only the end date of the active evaluation period (super admin).
 * Rules live in EvaluationService::updateActiveEndDate(): the period must be
 * active, the new end at least 15 minutes from now, and it must not overlap
 * another scheduled period of the same department.
 */

require_once dirname(__DIR__, 2) . '/app/api_bootstrap.php';

require_once __DIR__ . '/../../app/init.php';

use App\Controllers\periods\EvaluationController;
use App\Services\EvaluationServices\EvaluationService;
use App\Repositories\EvaluationRepo\EvaluationRepository;

header('Content-Type: application/json; charset=utf-8');

try {

    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        throw new RuntimeException('Invalid request.');
    }

    require_once __DIR__ . '/../../app/config/database.php';

    $controller = new EvaluationController(
        new EvaluationService(new EvaluationRepository($pdo), $pdo)
    );

    $updated = $controller->updateEndDate($data);

    echo json_encode([
        'status' => 'success',
        'message' => 'End date changed to ' . date('M j, Y g:i A', strtotime($updated->getEndDate())) . '.',
        'data' => $updated->toArray(),
    ]);

} catch (\Throwable $e) {

    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'message' => \App\middleware\ApiSecurity::publicMessage($e),
        'data' => [],
    ]);

}
