<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/guides.php';
$guides = get_guides();
$guideSlug = (string) ($_POST['guide_slug'] ?? $_GET['guide'] ?? '');
$selectedGuide = $guides[$guideSlug] ?? null;
$errors = [];
$name = '';
$email = '';
$phone = '';
$message = '';
if ($selectedGuide && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $message = 'Hi, I am interested in requesting an introduction to ' . $selectedGuide['name'] . '. Please share their current availability and verified contact details.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    if (!verify_csrf_token()) {
        $errors[] = 'Your form session expired. Please refresh the page and try again.';
    }
    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Please enter your name (up to 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors[] = 'Please enter a valid email address.';
    }
    $phoneDigits = preg_replace('/\D+/', '', $phone);
    if (($selectedGuide && $phone === '') || ($phone !== '' && (
        !preg_match('/^\+?[0-9][0-9\s().-]{6,24}$/', $phone)
        || strlen($phoneDigits) < 7
        || strlen($phoneDigits) > 15
    ))) {
        $errors[] = $selectedGuide
            ? 'Enter a valid phone number so the guide team can reply to your request.'
            : 'If you provide a phone number, use 7–15 digits and a valid international format.';
    }
    if (strlen($message) < 10 || strlen($message) > 5000) {
        $errors[] = 'Your message should be between 10 and 5,000 characters.';
    }
    if (!$errors) {
        try {
            $statement = db()->prepare('INSERT INTO contact_messages (name, email, phone, message) VALUES (:name, :email, :phone, :message)');
            $statement->execute(['name' => $name, 'email' => $email, 'phone' => $phone !== '' ? $phone : null, 'message' => $message]);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Thanks for reaching out. Your message has been received.'];
            header('Location: contact.php');
            exit;
        } catch (PDOException $exception) {
            $errors[] = 'We could not send your message just now. Please try again after checking the database setup.';
        }
    }
}
$pageTitle = 'Get in touch';
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="page-hero contact-hero"><div class="container"><span class="section-kicker">We’d love to hear from you</span><h1>Every good journey<br>starts with <em>a hello.</em></h1><p>Questions, ideas, or a favorite hidden place? Drop us a note and we’ll be glad to hear it.</p></div></section>
<section class="section-space"><div class="container"><div class="row g-5 justify-content-center"><div class="col-lg-5"><span class="section-kicker">Say namaste</span><h2 class="h-section">Let’s talk <em>Nepal.</em></h2><p class="story-copy">We welcome your feedback, suggestions, and stories from your travels. Get in touch and tell us how we can help with your Nepal trip.</p><div class="contact-detail"><i class="bi bi-envelope"></i><div><span>Write to us</span><strong>hello@yatraplan.example</strong></div></div><div class="contact-detail"><i class="bi bi-geo-alt"></i><div><span>Made with love for</span><strong>Nepal 🇳🇵</strong></div></div><div class="contact-note"><i class="bi bi-clock"></i> This demo contact form stores messages in the local project database. It does not send email.</div></div><div class="col-lg-6"><form method="post" class="form-panel"><h2><?= $selectedGuide ? 'Request a guide introduction' : 'Send a note' ?></h2><p class="form-intro"><?= $selectedGuide ? 'Ask for current availability and verified contact details; this is not a confirmed booking.' : 'We’ll get back to you as soon as we can.' ?></p><?php if ($selectedGuide): ?><div class="guide-request-context"><i class="bi bi-person-check"></i> Guide requested: <strong><?= e($selectedGuide['name']) ?></strong></div><?php endif; ?><?php if ($errors): ?><div class="alert alert-danger" role="alert"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div><?php endif; ?><input type="hidden" name="guide_slug" value="<?= $selectedGuide ? e($guideSlug) : '' ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label class="form-label" for="name">Your name</label><input class="form-control mb-3" id="name" name="name" maxlength="100" value="<?= e($name) ?>" required><label class="form-label" for="email">Email address</label><input class="form-control mb-3" type="email" id="email" name="email" maxlength="190" value="<?= e($email) ?>" required><label class="form-label" for="phone">Phone number <?= $selectedGuide ? '(required)' : '(optional)' ?></label><input class="form-control mb-3" type="tel" id="phone" name="phone" value="<?= e($phone) ?>" maxlength="25" placeholder="+977 98XXXXXXXX" pattern="\+?[0-9][0-9\s\(\)\.\-]{6,24}" title="Use 7–15 digits, optionally with a country code." <?= $selectedGuide ? 'required' : '' ?>><label class="form-label" for="message">Your message</label><textarea class="form-control mb-4" id="message" name="message" rows="5" minlength="10" maxlength="5000" required><?= e($message) ?></textarea><button class="btn btn-primary rounded-pill w-100 py-3" type="submit"><?= $selectedGuide ? 'Send introduction request' : 'Send message' ?> <i class="bi bi-arrow-up-right ms-2"></i></button></form></div></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>