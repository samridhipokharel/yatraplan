<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/gear-catalog.php';

$gearItems = get_gear_catalog();
$selectedItem = isset($_GET['item']) && is_string($_GET['item']) && isset($gearItems[$_GET['item']])
    ? $_GET['item']
    : '';
$errors = [];
$name = '';
$email = '';
$phone = '';
$quantity = 1;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_gear_request') {
    $itemSlug = isset($_POST['item_slug']) && is_string($_POST['item_slug']) ? trim($_POST['item_slug']) : '';
    $selectedItem = isset($gearItems[$itemSlug]) ? $itemSlug : '';
    $name = isset($_POST['customer_name']) && is_string($_POST['customer_name']) ? trim($_POST['customer_name']) : '';
    $email = isset($_POST['customer_email']) && is_string($_POST['customer_email']) ? trim($_POST['customer_email']) : '';
    $phone = isset($_POST['customer_phone']) && is_string($_POST['customer_phone']) ? trim($_POST['customer_phone']) : '';
    $quantityValue = isset($_POST['quantity']) && is_string($_POST['quantity']) ? filter_var($_POST['quantity'], FILTER_VALIDATE_INT) : false;
    $quantity = $quantityValue === false ? 0 : $quantityValue;
    $message = isset($_POST['message']) && is_string($_POST['message']) ? trim($_POST['message']) : '';

    if (!verify_csrf_token()) {
        $errors[] = 'Your form session expired. Refresh the page and try again.';
    }
    if ($selectedItem === '') {
        $errors[] = 'Choose an item from the gear suggestions.';
    }
    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Enter your name (up to 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($phone !== '' && (strlen($phone) > 30 || !preg_match('/^\+?[0-9][0-9\s().-]{6,24}$/', $phone))) {
        $errors[] = 'Enter a valid phone number or leave it blank.';
    }
    if ($quantity < 1 || $quantity > 10) {
        $errors[] = 'Choose a quantity between 1 and 10.';
    }
    if (strlen($message) > 1000) {
        $errors[] = 'Keep your note to 1,000 characters or fewer.';
    }

    if (!$errors) {
        try {
            $item = $gearItems[$selectedItem];
            $statement = db()->prepare(
                'INSERT INTO gear_requests
                    (item_slug, item_name, customer_name, customer_email, customer_phone, quantity, message)
                 VALUES
                    (:item_slug, :item_name, :customer_name, :customer_email, :customer_phone, :quantity, :message)'
            );
            $statement->execute([
                'item_slug' => $selectedItem,
                'item_name' => $item['name'],
                'customer_name' => $name,
                'customer_email' => $email,
                'customer_phone' => $phone !== '' ? $phone : null,
                'quantity' => $quantity,
                'message' => $message !== '' ? $message : null,
            ]);
            $requestId = (int) db()->lastInsertId();
            $_SESSION['gear_request_confirmation'] = $requestId;
            header('Location: gear-shop.php?requested=' . $requestId . '#request');
            exit;
        } catch (PDOException $exception) {
            error_log('YatraPlan gear request could not be saved: ' . $exception->getMessage());
            http_response_code(503);
            $errors[] = 'Your request could not be saved. Please try again later.';
        }
    }
}

$requestedId = filter_input(INPUT_GET, 'requested', FILTER_VALIDATE_INT) ?: 0;
$requestConfirmed = $requestedId > 0
    && isset($_SESSION['gear_request_confirmation'])
    && hash_equals((string) $_SESSION['gear_request_confirmation'], (string) $requestedId);
if ($requestConfirmed) {
    unset($_SESSION['gear_request_confirmation']);
}

$pageTitle = 'Trekking gear suggestions';
$activePage = 'gear';
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="page-hero gear-hero"><div class="container"><span class="section-kicker">Pack for the trail</span><h1>Gear ideas for your<br><em>Nepal trek.</em></h1><p>Browse practical first-aid and trekking clothing suggestions, then request an item for manual follow-up.</p></div></section>
<section class="section-space">
    <div class="container">
        <div class="alert alert-info" role="note">These are general gear suggestions, not a live store catalog. Prices, sellers, sizing, and stock must be confirmed before purchase. Sending a request does not complete an order or payment. The optional kit request is separate from the complimentary first-aid kit included with trekking reservations.</div>
        <?php if ($requestConfirmed): ?><div class="alert alert-success" role="status">Your gear request was received. Reference #<?= (int) $requestedId ?>. Our team will follow up manually to confirm availability and price.</div><?php endif; ?>
        <div class="row g-4 mt-2">
            <?php foreach ($gearItems as $itemSlug => $item): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="gear-card">
                        <div class="gear-icon"><i class="bi <?= e($item['icon']) ?>"></i></div>
                        <span class="section-kicker"><?= e($item['category']) ?></span>
                        <h2><?= e($item['name']) ?></h2>
                        <p><?= e($item['description']) ?></p>
                        <span class="gear-price-note">Price and availability confirmed on request</span>
                        <a class="btn btn-outline-dark rounded-pill mt-3" href="gear-shop.php?item=<?= e($itemSlug) ?>#request">Request to buy <i class="bi bi-arrow-up-right ms-1"></i></a>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<section class="section-space gear-request-section" id="request">
    <div class="container" style="max-width: 760px">
        <span class="section-kicker">Manual follow-up</span>
        <h2 class="h-section">Request gear for your <em>trip.</em></h2>
        <p class="text-muted">We’ll contact you to confirm the seller, price, and availability. No payment is taken here.</p>
        <?php if ($errors): ?><div class="alert alert-danger" role="alert"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" class="admin-table-card">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create_gear_request">
            <div class="mb-3">
                <label class="form-label" for="gear-item">Suggested item</label>
                <select class="form-select" id="gear-item" name="item_slug" required>
                    <option value="">Choose gear</option>
                    <?php foreach ($gearItems as $itemSlug => $item): ?>
                        <option value="<?= e($itemSlug) ?>" <?= $selectedItem === $itemSlug ? 'selected' : '' ?>><?= e($item['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="gear-name">Your name</label><input class="form-control" id="gear-name" name="customer_name" maxlength="100" value="<?= e($name) ?>" required></div>
                <div class="col-md-6"><label class="form-label" for="gear-email">Email address</label><input class="form-control" type="email" id="gear-email" name="customer_email" maxlength="190" value="<?= e($email) ?>" required></div>
                <div class="col-md-6"><label class="form-label" for="gear-phone">Phone (optional)</label><input class="form-control" type="tel" id="gear-phone" name="customer_phone" maxlength="30" value="<?= e($phone) ?>"></div>
                <div class="col-md-6"><label class="form-label" for="gear-quantity">Quantity</label><input class="form-control" type="number" id="gear-quantity" name="quantity" min="1" max="10" value="<?= $quantity > 0 ? (int) $quantity : 1 ?>" required></div>
                <div class="col-12"><label class="form-label" for="gear-message">Size or trip notes (optional)</label><textarea class="form-control" id="gear-message" name="message" rows="3" maxlength="1000"><?= e($message) ?></textarea></div>
                <div class="col-12"><p class="small text-muted">Your contact details will be stored with this request so the admin can follow up. This demo does not send email or collect payment details.</p><button class="btn btn-primary rounded-pill px-4" type="submit">Send gear request</button></div>
            </div>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
