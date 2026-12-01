<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}

$email = $argv[1] ?? '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php tools/grant-admin.php <existing-account-email>\n");
    exit(1);
}

require_once __DIR__ . '/../config/db.php';

try {
    $select = db()->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $select->execute(['email' => $email]);
    $userId = $select->fetchColumn();
    if ($userId === false) {
        fwrite(STDERR, "No account exists for that email. Register the account first.\n");
        exit(1);
    }

    $update = db()->prepare('UPDATE users SET is_admin = 1 WHERE id = :id');
    $update->execute(['id' => $userId]);
    echo "Admin access granted to {$email}. Sign out and sign back in to refresh the session.\n";
} catch (PDOException $exception) {
    fwrite(STDERR, "Could not grant admin access. Check the database connection and admin-role migration.\n");
    exit(1);
}
