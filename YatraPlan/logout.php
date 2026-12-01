<?php
require_once __DIR__ . '/config/db.php';
$logoutError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token()) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: index.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $logoutError = 'Your sign-out request could not be verified. Please try again.';
}
$pageTitle = 'Sign out';
require __DIR__ . '/includes/header.php';
?>
<section class="section-space container text-center"><h1>Sign out of YatraPlan?</h1><?php if ($logoutError): ?><div class="alert alert-danger mt-4" role="alert"><?= e($logoutError) ?></div><?php endif; ?><form method="post" class="mt-4"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="btn btn-primary rounded-pill px-4 py-3" type="submit">Sign out</button> <a class="btn btn-outline-dark rounded-pill px-4 py-3" href="index.php">Stay here</a></form></section>
<?php require __DIR__ . '/includes/footer.php'; ?>