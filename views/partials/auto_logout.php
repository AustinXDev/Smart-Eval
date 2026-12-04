<?php
$autoLogoutAuthenticated = $autoLogoutRole === 'admin'
    ? !empty($_SESSION['admin_authenticated']) && !empty($_SESSION['admin_id'])
    : !empty($_SESSION['student']);
if ($autoLogoutAuthenticated):
    $autoLogoutApi = rtrim($_ENV['APP_API'] ?? '', '/');
    // Settings > Security > Sessions (minutes of inactivity before the 30-second warning ends the session).
    // Falls back to 2 minutes (the setting's default) if the setting cannot be
    // read: AutoLogout.init() refuses a 0 timeout, which would switch auto-logout off.
    $autoLogoutIdleMs = 2 * 60000;
    try {
        $autoLogoutMinutes = \App\Services\Settings\Settings::int($autoLogoutRole === 'admin' ? 'security.admin_idle_minutes' : 'security.student_idle_minutes');
        if ($autoLogoutMinutes > 0) {
            $autoLogoutIdleMs = $autoLogoutMinutes * 60000;
        }
    } catch (\Throwable $autoLogoutError) {
        error_log('[AUTO LOGOUT] Idle setting unavailable, using 2 minutes: ' . $autoLogoutError->getMessage());
    }
    ?>

<script type="module">

import AutoLogout from <?= json_encode(BASE_URL . 'assets/js/common/autoLogout.js', JSON_HEX_TAG | JSON_HEX_AMP) ?>;

window.API_URL = <?= json_encode($autoLogoutApi, JSON_HEX_TAG | JSON_HEX_AMP) ?>;

AutoLogout.init({
    idleTimeout: <?= (int) $autoLogoutIdleMs ?>,
    warningDuration: 30000,
    logoutUrl: <?= json_encode($autoLogoutRole === 'admin' ? 'logout.php' : 'student/auth/logout.php') ?>,
    loginUrl: <?= json_encode(BASE_URL . ($autoLogoutRole === 'admin' ? 'admin-login' : 'login'), JSON_HEX_TAG | JSON_HEX_AMP) ?>,
    statusUrl: <?= json_encode($autoLogoutApi . '/session_status.php?role=' . $autoLogoutRole, JSON_HEX_TAG | JSON_HEX_AMP) ?>
});

</script>

<?php endif; ?>
