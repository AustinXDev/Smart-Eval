<?php
// Pre-built Tailwind (npm run build:css). Works on older iPhones (iOS < 16.4),
// where the in-browser script below cannot run and pages were left unstyled.
$tailwindCss = __DIR__ . '/../css/tailwind.css';
if (is_file($tailwindCss)): ?>
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/tailwind.css?v=<?= filemtime($tailwindCss) ?>">
<?php endif; ?>

<!-- Tailwind CSS (in-browser build; also covers classes added at runtime) -->
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4.3.5"></script>

<!-- Favicon -->
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/images/aite-logo.webp" />
