<?php
require_once __DIR__ . '/config/db.php';
$name = '';
$email = '';
$error = '';
if (!empty($_SESSION['user'])) {
    header('Location: trip-planner.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if (!verify_csrf_token()) {
        $error = 'Your form session expired. Please refresh the page and try again.';
    } elseif ($name === '' || strlen($name) > 100) {
        $error = 'Please enter your name (up to 100 characters).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Choose a password with at least 8 characters.';
    } else {
        try {
            $statement = db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :password_hash)');
            $statement->execute(['name' => $name, 'email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int) db()->lastInsertId(), 'name' => $name, 'email' => $email, 'is_admin' => false];
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Your account is ready. Let’s find your next journey.'];
            header('Location: trip-planner.php');
            exit;
        } catch (PDOException $exception) {
            $error = $exception->getCode() === '23000'
                ? 'An account already exists for that email address.'
                : 'We could not create your account. Import database/database.sql and check your MySQL settings.';
        }
    }
}
$pageTitle = 'Create your account';
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="auth-section auth-register">
    <div class="auth-image register-image" style="background-image:url('https://images.unsplash.com/photo-1544735716-392fe2489ffa?auto=format&fit=crop&w=1400&q=85')">
        <div>
            <span class="section-kicker text-white-50">A new kind of journey</span>
            <h2>Make room<br>for a little<br><em>wonder.</em></h2>
            <p class="auth-image-note"><i class="bi bi-compass"></i> Save your ideas and find your own trail.</p>
        </div>
    </div>
    <div class="auth-form-wrap">
        <form method="post" class="auth-form">
            <a href="index.php" class="auth-brand" aria-label="YatraPlan home">
                <span class="auth-brand-symbol" aria-hidden="true"><i class="bi bi-compass-fill"></i></span>
                <span class="auth-brand-wordmark">Yatra<span>Plan</span><small>EXPLORE NEPAL · PLAN YOUR JOURNEY</small></span>
            </a>
            <span class="section-kicker">Let’s get started</span>
            <h1>Create your account.</h1>
            <p>Save your trip ideas and start planning at your own pace.</p>
            <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label class="form-label" for="name">Your name</label>
            <input class="form-control mb-3" type="text" name="name" id="name" autocomplete="name" maxlength="100" value="<?= e($name) ?>" required>
            <label class="form-label" for="email">Email address</label>
            <input class="form-control mb-3" type="email" name="email" id="email" autocomplete="email" maxlength="190" value="<?= e($email) ?>" required>
            <label class="form-label" for="password">Create a password</label>
            <input class="form-control mb-4" type="password" name="password" id="password" autocomplete="new-password" minlength="8" required>
            <button class="btn btn-primary rounded-pill w-100 py-3" type="submit">Create my account <i class="bi bi-arrow-right ms-2"></i></button>
            <div class="auth-switch">Already have an account? <a href="login.php">Log in</a></div>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>