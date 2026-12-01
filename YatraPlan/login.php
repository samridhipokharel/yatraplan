<?php
require_once __DIR__ . '/config/db.php';
$email = '';
$error = '';
if (!empty($_SESSION['user'])) {
    header('Location: ' . (!empty($_SESSION['user']['is_admin']) ? 'admin.php' : 'trip-planner.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if (!verify_csrf_token()) {
        $error = 'Your form session expired. Please refresh the page and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email address and password.';
    } else {
        try {
            $statement = db()->prepare('SELECT id, name, email, password_hash, is_admin FROM users WHERE email = :email AND is_admin = 0 AND is_active = 1 LIMIT 1');
            $statement->execute(['email' => $email]);
            $user = $statement->fetch();
            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'is_admin' => (bool) $user['is_admin'],
                ];
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Welcome back, ' . $user['name'] . '.'];
                header('Location: trip-planner.php');
                exit;
            }
            $error = 'That email and password combination was not recognized.';
        } catch (PDOException $exception) {
            $error = 'We could not connect to the account database. Import database/database.sql and check your MySQL settings.';
        }
    }
}
$pageTitle = 'Log in';
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="auth-section auth-login">
    <div class="auth-image" style="background-image:url('https://images.unsplash.com/photo-1519681393784-d120267933ba?auto=format&fit=crop&w=1400&q=85')">
        <div>
            <span class="section-kicker text-white-50">The mountains are calling</span>
            <h2>Keep your<br>next journey<br><em>close.</em></h2>
            <p class="auth-image-note"><i class="bi bi-compass"></i> Your next Nepal adventure starts here.</p>
        </div>
    </div>
    <div class="auth-form-wrap">
        <form method="post" class="auth-form">
            <a href="index.php" class="auth-brand" aria-label="YatraPlan home">
                <span class="auth-brand-symbol" aria-hidden="true"><i class="bi bi-compass-fill"></i></span>
                <span class="auth-brand-wordmark">Yatra<span>Plan</span><small>EXPLORE NEPAL · PLAN YOUR JOURNEY</small></span>
            </a>
            <span class="section-kicker">Welcome back</span>
            <h1>Log in to your account.</h1>
            <p>Pick up where your next adventure left off.</p>
            <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label class="form-label" for="email">Email address</label>
            <input class="form-control mb-3" type="email" name="email" id="email" autocomplete="email" maxlength="190" value="<?= e($email) ?>" required>
            <label class="form-label" for="password">Password</label>
            <input class="form-control mb-4" type="password" name="password" id="password" autocomplete="current-password" required>
            <button class="btn btn-primary rounded-pill w-100 py-3" type="submit">Log in <i class="bi bi-arrow-right ms-2"></i></button>
            <div class="auth-switch">New to YatraPlan? <a href="register.php">Create an account</a></div>
            <div class="auth-switch mt-2">Administrator? <a href="admin-login.php">Admin sign in</a></div>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>