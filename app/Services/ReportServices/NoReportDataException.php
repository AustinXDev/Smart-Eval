<?php

declare(strict_types=1);

namespace App\Services\ReportServices;

use RuntimeException;

/**
 * The requested report has no evaluation data to show.
 */
final class NoReportDataException extends RuntimeException
{
}
