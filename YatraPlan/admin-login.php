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
            $statement = db()->prepare('SELECT id, name, email, password_hash FROM users WHERE email = :email AND is_admin = 1 AND is_active = 1 LIMIT 1');
            $statement->execute(['email' => $email]);
            $admin = $statement->fetch();
            if ($admin && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $admin['id'],
                    'name' => $admin['name'],
                    'email' => $admin['email'],
                    'is_admin' => true,
                ];
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Welcome back, ' . $admin['name'] . '.'];
                header('Location: admin.php');
                exit;
            }
            $error = 'That administrator email and password combination was not recognized.';
        } catch (PDOException $exception) {
            $error = 'We could not connect to the account database. Import database/database.sql and check your MySQL settings.';
        }
    }
}
$pageTitle = 'Admin sign in';
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="auth-section auth-login">
    <div class="auth-image" style="background-image:url('https://images.unsplash.com/photo-1519681393784-d120267933ba?auto=format&fit=crop&w=1400&q=85')">
        <div>
            <span class="section-kicker text-white-50">YatraPlan administration</span>
            <h2>Manage your<br>journey to<br><em>Nepal.</em></h2>
            <p class="auth-image-note"><i class="bi bi-compass"></i> Administrator access only.</p>
        </div>
    </div>
    <div class="auth-form-wrap">
        <form method="post" class="auth-form">
            <a href="index.php" class="auth-brand" aria-label="YatraPlan home">
                <span class="auth-brand-symbol" aria-hidden="true"><i class="bi bi-compass-fill"></i></span>
                <span class="auth-brand-wordmark">Yatra<span>Plan</span><small>ADMINISTRATOR SIGN IN</small></span>
            </a>
            <span class="section-kicker">Admin access</span>
            <h1>Sign in to the dashboard.</h1>
            <p>Use your administrator account to manage YatraPlan.</p>
            <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label class="form-label" for="email">Admin email address</label>
            <input class="form-control mb-3" type="email" name="email" id="email" autocomplete="username" maxlength="190" value="<?= e($email) ?>" required>
            <label class="form-label" for="password">Password</label>
            <input class="form-control mb-4" type="password" name="password" id="password" autocomplete="current-password" required>
            <button class="btn btn-primary rounded-pill w-100 py-3" type="submit">Admin sign in <i class="bi bi-arrow-right ms-2"></i></button>
            <div class="auth-switch">Regular traveler? <a href="login.php">User login</a></div>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
