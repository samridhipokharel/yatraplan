<?php
require_once __DIR__ . '/config/db.php';

if (empty($_SESSION['user']['id'])) {
    $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Log in to change your password.'];
    header('Location: login.php');
    exit;
}

try {
    $accountStatement = db()->prepare('SELECT is_active FROM users WHERE id = :id LIMIT 1');
    $accountStatement->execute(['id' => (int) $_SESSION['user']['id']]);
    if (!(bool) $accountStatement->fetchColumn()) {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        $_SESSION['flash'] = ['type' => 'warning', 'message' => 'This account is inactive. Contact an administrator for help.'];
        header('Location: login.php');
        exit;
    }
} catch (PDOException $exception) {
    error_log('YatraPlan account status check failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('Account status could not be verified. Please try again later.');
}

$pageTitle = 'Change password';
$activePage = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = isset($_POST['current_password']) && is_string($_POST['current_password'])
        ? $_POST['current_password']
        : '';
    $newPassword = isset($_POST['new_password']) && is_string($_POST['new_password'])
        ? $_POST['new_password']
        : '';
    $confirmPassword = isset($_POST['confirm_password']) && is_string($_POST['confirm_password'])
        ? $_POST['confirm_password']
        : '';

    if (!verify_csrf_token()) {
        $error = 'Your form session expired. Please refresh the page and try again.';
    } elseif ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $error = 'Enter your current password and complete both new-password fields.';
    } elseif (strlen($newPassword) < 12 || strlen($newPassword) > 200) {
        $error = 'Choose a new password between 12 and 200 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'The new password and confirmation do not match.';
    } else {
        try {
            $statement = db()->prepare('SELECT password_hash, is_active FROM users WHERE id = :id LIMIT 1');
            $statement->execute(['id' => (int) $_SESSION['user']['id']]);
            $user = $statement->fetch();

            if (!$user || !(bool) $user['is_active'] || !password_verify($currentPassword, $user['password_hash'])) {
                $error = 'Your current password is incorrect.';
            } elseif (password_verify($newPassword, $user['password_hash'])) {
                $error = 'Choose a new password that is different from your current one.';
            } else {
                $update = db()->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
                $update->execute([
                    'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                    'id' => (int) $_SESSION['user']['id'],
                ]);
                session_regenerate_id(true);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Your password has been updated.'];
                header('Location: change-password.php');
                exit;
            }
        } catch (PDOException $exception) {
            error_log('YatraPlan password update failed: ' . $exception->getMessage());
            $error = 'Your password could not be updated. Check the database connection and try again.';
        }
    }
}
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="section-space">
    <div class="container" style="max-width: 640px">
        <span class="section-kicker">Account security</span>
        <h1 class="h-section">Change your <em>password.</em></h1>
        <p class="text-muted mb-4">Use your current password to set a new one for your account.</p>
        <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="admin-table-card">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="mb-3">
                <label class="form-label" for="current-password">Current password</label>
                <input class="form-control" type="password" id="current-password" name="current_password" autocomplete="current-password" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="new-password">New password</label>
                <input class="form-control" type="password" id="new-password" name="new_password" autocomplete="new-password" minlength="12" maxlength="200" required>
                <small class="text-muted">Use at least 12 characters.</small>
            </div>
            <div class="mb-4">
                <label class="form-label" for="confirm-password">Confirm new password</label>
                <input class="form-control" type="password" id="confirm-password" name="confirm_password" autocomplete="new-password" minlength="12" maxlength="200" required>
            </div>
            <button class="btn btn-primary rounded-pill px-4" type="submit">Update password</button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
