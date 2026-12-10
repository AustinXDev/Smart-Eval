<?php

namespace App\Services\ReportServices;

use App\Models\Teacher;
use App\Repositories\AnalyticsRepo\AnalyticsRepository;
use App\Services\AnalyticsServices\AnalyticsService;
use App\Services\TeacherServices\TeacherReportService;
use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

define('BASE_PATH', dirname(__DIR__, 3));

final class ReportService
{
    public function __construct(
        private AnalyticsRepository $analyticsRepo,
        private AnalyticsService $analyticsService,
        private TeacherReportService $teacherReportService
    ) {
    }

    /**
     * Generate the department evaluation summary PDF.
     */
    public function generateFacultySummaryPDF(
        string $department,
        ?int $periodId = null
    ): string {

        # Get analytics data

        $data = $this->analyticsService->getAnalyticsBundle(
            $department,
            $periodId
        );

        if ($data === null) {
            throw new NoReportDataException(
                'No evaluation data is available for this report.'
            );
        }


        # Render HTML template

        $html = $this->renderTemplate(
            'Evaluation/evaluation-summary',
            $data
        );


        # Configure Dompdf

        $options = new Options();

        $options->set([
            'isHtml5ParserEnabled'  => true,
            'isRemoteEnabled'       => false,
            'defaultFont'           => 'Arial',
            'defaultBackend'        => 'CPDF'
        ]);

        $dompdf = new Dompdf($options);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $canvas = $dompdf->getCanvas();

        $registerEvaluationFooter = require BASE_PATH
            . DIRECTORY_SEPARATOR
            . 'app'
            . DIRECTORY_SEPARATOR
            . 'Views'
            . DIRECTORY_SEPARATOR
            . 'Reports'
            . DIRECTORY_SEPARATOR
            . 'Evaluation'
            . DIRECTORY_SEPARATOR
            . 'sections'
            . DIRECTORY_SEPARATOR
            . 'footer.php';

        $footerPeriod = $data['period'] ?? [];
        $footerDept = strtolower((string) ($footerPeriod['target_dept'] ?? $department));

        $registerEvaluationFooter(
            $canvas,
            date('F j, Y \a\t h:i A'),
            trim(
                ($footerDept === 'shs' ? 'SHS' : ucfirst($footerDept))
                . ' · A.Y. ' . ($footerPeriod['academic_year'] ?? '')
                . ' · ' . ($footerPeriod['semester'] ?? ''),
                ' ·'
            )
        );


        # Lock Editing and Copying permission

        if (method_exists($canvas, 'get_cpdf')) {

            $canvas->get_cpdf()->setEncryption(
                '',
                $_ENV['PDF_PASS'],
                ['print']
            );

        } else {

            throw new RuntimeException(
                'Encryption failed because the active Dompdf canvas engine does not support CPDF.'
            );

        }


        return $dompdf->output();
    }


    /**
     * Generate individual teacher report pdf
     */
    public function generateIndiviudalTeacherReport(
        int $periodId,
        int $teacherId
    ): string {

        $data = $this->teacherReportService->getIndividualTeacherReport($periodId, $teacherId);

        if ($data === null) {
            throw new RuntimeException(
                "No report data is available for this teacher."
            );
        }


        //Render HTML Template

        $html = $this->renderTemplate(
            'Teacher/teacher-report',
            $data
        );


        //Configure Dompdf

        $options = new Options();

        $options->set([
            'isHtml5ParserEnabled'  => true,
            'isRemoteEnabled'       => false,
            'defaultFont'           => 'Arial',
            'defaultBackend'        => 'CPDF'
        ]);

        $dompdf = new Dompdf($options);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $canvas = $dompdf->getCanvas();

        $registerTeacherFooter = require BASE_PATH
            . DIRECTORY_SEPARATOR
            . 'app'
            . DIRECTORY_SEPARATOR
            . 'Views'
            . DIRECTORY_SEPARATOR
            . 'Reports'
            . DIRECTORY_SEPARATOR
            . 'Teacher'
            . DIRECTORY_SEPARATOR
            . 'sections'
            . DIRECTORY_SEPARATOR
            . 'footer.php';

        $footerInfo = is_array($data['info'] ?? null) ? $data['info'] : [];
        $footerMeta = is_array($data['meta'] ?? null) ? $data['meta'] : [];

        $registerTeacherFooter(
            $canvas,
            date('F j, Y \a\t h:i A'),
            trim(
                (string) ($footerInfo['full_name'] ?? $footerMeta['teacher'] ?? '')
                . ' · A.Y. ' . ($footerMeta['period'] ?? ''),
                ' ·'
            )
        );

        // Not encrypted: Gmail's preview and many phone PDF apps treat any
        // encrypted PDF as password-protected, even with no open password,
        // so teachers were asked for a password. (The faculty summary above
        // is still locked with PDF_PASS.)

        return $dompdf->output();

    }


    private function renderTemplate(
        string $template,
        array $data
    ): string {

        $templatePath = BASE_PATH
            . DIRECTORY_SEPARATOR
            . 'app'
            . DIRECTORY_SEPARATOR
            . 'Views'
            . DIRECTORY_SEPARATOR
            . 'Reports'
            . DIRECTORY_SEPARATOR
            . $template
            . '.php';

        if (!is_file($templatePath)) {
            throw new RuntimeException(
                "Template does not exist: {$templatePath}"
            );
        }

        extract($data, EXTR_SKIP);

        ob_start();

        try {
            require $templatePath;

            return ob_get_clean();

        } catch (\Throwable $e) {

            ob_end_clean();

            throw $e;
        }
    }


    public function renderScoreExcel(
        int $periodId,
        string $department
    ): string {

        // Validate parameters.
        if ($periodId <= 0 || trim($department) === '') {
            throw new \InvalidArgumentException(
                'A valid evaluation period and department are required.'
            );
        }

        // Retrieve analytics from the correct database.
        // Live period = live database.
        // Archived period = archive database.
        $bundle = $this->analyticsService->getAnalyticsBundle(
            $department,
            $periodId
        );

        // Get teacher ranking records from the analytics bundle.
        $data = $bundle['teacher_ranking'] ?? [];

        if (empty($data)) {
            throw new RuntimeException(
                'No ranking scores available for this evaluation period.'
            );
        }

        // Create a temporary CSV stream.
        $stream = fopen('php://temp', 'w+');

        if ($stream === false) {
            throw new RuntimeException(
                'Unable to create CSV stream.'
            );
        }

        try {

            // Add UTF-8 BOM for Excel compatibility.
            fwrite($stream, "\xEF\xBB\xBF");

            // CSV headers.
            fputcsv($stream, [
                'Rank',
                'Employee ID',
                'Teacher Name',
                'Mean Score',
                'Total Evaluated'
            ], ',', '"', '');

            $rank = 1;

            // Insert teacher ranking records.
            foreach ($data as $teacher) {

                // Prevent spreadsheet formula injection.
                $employeeId = (string) $teacher['employee_id'];
                $teacherName = (string) $teacher['full_name'];

                if (preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $employeeId)) {
                    $employeeId = "'" . $employeeId;
                }

                if (preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $teacherName)) {
                    $teacherName = "'" . $teacherName;
                }

                fputcsv($stream, [
                    $rank,
                    $employeeId,
                    $teacherName,
                    number_format(
                        (float) $teacher['mean_score'],
                        2,
                        '.',
                        ''
                    ),
                    (int) $teacher['total_evaluated']
                ], ',', '"', '');

                $rank++;
            }

            // Read CSV content.
            rewind($stream);

            $csv = stream_get_contents($stream);

            if ($csv === false) {
                throw new RuntimeException(
                    'Unable to read CSV content.'
                );
            }

            return $csv;

        } finally {
            fclose($stream);
        }
    }




    public function renderCommentExcel(
        int $periodId,
        int $teacherId
    ): string {

        // Get teacher comments.
        $data = $this->teacherReportService->getCommentList(
            $teacherId,
            $periodId
        );

        // Extract comments from service response.
        $comments = $data['comments'] ?? [];

        // Check if comments are available.
        if (empty($comments)) {
            throw new RuntimeException(
                "No teacher comments available for this evaluation period."
            );
        }

        // Create temporary CSV stream.
        $stream = fopen('php://temp', 'w+');

        if ($stream === false) {
            throw new RuntimeException(
                "Unable to create CSV stream."
            );
        }

        try {

            // UTF-8 BOM for Microsoft Excel compatibility.
            fwrite($stream, "\xEF\xBB\xBF");

            // CSV column headers.
            fputcsv($stream, [
                'Number',
                'Comment'
            ], ',', '"', '');

            $number = 1;

            // Write each student comment.
            foreach ($comments as $comment) {

                // Prevent spreadsheet formula injection.
                $comment = (string) $comment;

                if (preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $comment)) {
                    $comment = "'" . $comment;
                }

                fputcsv($stream, [
                    $number,
                    $comment
                ], ',', '"', '');

                $number++;
            }

            rewind($stream);

            $csv = stream_get_contents($stream);

            if ($csv === false) {
                throw new RuntimeException(
                    "Unable to read CSV content."
                );
            }

            return $csv;

        } finally {

            fclose($stream);

        }
    }

}
