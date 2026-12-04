<?php

/**
 * Footer for the Faculty Evaluation Summary, drawn on every page:
 *   left:  "Smart-Eval · Faculty Evaluation Summary · <label>"  +  generated time
 *   right: "Page X of Y"  +  "CONFIDENTIAL"
 * The page bottom margin in style.php (56pt) leaves room for it.
 * (The teacher report keeps its own footer in Reports/Teacher/sections/footer.php.)
 */
return static function ($canvas, string $generatedAt, string $label = ''): void {
    $canvas->page_script(
        static function (int $pageNumber, int $pageCount, $canvas, $fontMetrics) use ($generatedAt, $label): void {
            $font = $fontMetrics->getFont('Arial', 'normal');
            $bold = $fontMetrics->getFont('Arial', 'bold');
            $width = $canvas->get_width();
            $height = $canvas->get_height();
            $inset = 38.0;
            $ruleY = $height - 40.0;
            $lineOne = $height - 30.0;
            $lineTwo = $height - 20.0;

            $brand = [0.17, 0.13, 0.44];
            $muted = [0.42, 0.40, 0.50];

            $canvas->line($inset, $ruleY, $width - $inset, $ruleY, [0.89, 0.88, 0.93], 0.75);

            $title = 'Smart-Eval  ·  Faculty Evaluation Summary' . ($label !== '' ? '  ·  ' . $label : '');
            $canvas->text($inset, $lineOne, $title, $bold, 7, $brand);
            $canvas->text($inset, $lineTwo, 'Generated ' . $generatedAt, $font, 6.5, $muted);

            $page = 'Page ' . $pageNumber . ' of ' . $pageCount;
            $canvas->text($width - $inset - $fontMetrics->getTextWidth($page, $bold, 7), $lineOne, $page, $bold, 7, $brand);

            $note = 'Asian Institute of Technology and Education  ·  CONFIDENTIAL';
            $canvas->text($width - $inset - $fontMetrics->getTextWidth($note, $font, 6.5), $lineTwo, $note, $font, 6.5, $muted);
        }
    );
};
