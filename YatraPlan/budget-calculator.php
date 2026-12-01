<?php
require_once __DIR__ . '/algorithms/budget.php';
require_once __DIR__ . '/includes/currency.php';
$days = 7;
$travelers = 2;
$style = 'comfort';
$includeGuide = true;
$exchangeRate = YATRAPLAN_NPR_PER_USD;
$result = null;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $days = filter_input(INPUT_POST, 'days', FILTER_VALIDATE_INT) ?: 0;
    $travelers = filter_input(INPUT_POST, 'travelers', FILTER_VALIDATE_INT) ?: 0;
    $style = (string) ($_POST['style'] ?? '');
    $rateInput = trim((string) ($_POST['exchange_rate'] ?? ''));
    if (!is_numeric($rateInput) || (float) $rateInput < 50 || (float) $rateInput > 300) {
        $errors[] = 'Enter a conversion rate between NPR 50 and NPR 300 per US dollar.';
    } else {
        $exchangeRate = (float) $rateInput;
    }
    $includeGuide = isset($_POST['guide']);
    if ($days < 1 || $days > 30) {
        $errors[] = 'Choose a trip length between 1 and 30 days.';
    }
    if ($travelers < 1 || $travelers > 12) {
        $errors[] = 'Choose between 1 and 12 travelers.';
    }
    if (!in_array($style, ['budget', 'comfort', 'premium'], true)) {
        $errors[] = 'Choose one of the listed travel styles.';
    }
    if (!$errors) {
        $result = estimate_trip_budget($days, $travelers, $style, $includeGuide);
    }
}
$pageTitle = 'Trip budget calculator';
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="page-hero calculator-hero"><div class="container"><span class="section-kicker">A little clarity before you go</span><h1>Make room for<br><em>the good stuff.</em></h1><p>Get a simple starting estimate for your Nepal trip. Real costs vary by route, season, transport, and the choices you make.</p></div></section>
<section class="section-space"><div class="container"><div class="row justify-content-center g-5"><div class="col-lg-6"><form method="post" class="form-panel"><h2>Shape your estimate</h2><p class="form-intro">A few details are all we need to get started.</p>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div><?php endif; ?>
    <label class="form-label" for="days">How many days?</label><div class="input-group mb-4"><input class="form-control" type="number" id="days" name="days" min="1" max="30" value="<?= e((string) $days) ?>" required><span class="input-group-text">days</span></div>
    <label class="form-label" for="travelers">How many travelers?</label><div class="input-group mb-4"><input class="form-control" type="number" id="travelers" name="travelers" min="1" max="12" value="<?= e((string) $travelers) ?>" required><span class="input-group-text">people</span></div>
    <label class="form-label" for="style">Your travel style</label><select class="form-select mb-4" id="style" name="style"><option value="budget" <?= $style === 'budget' ? 'selected' : '' ?>>Easygoing — simple stays and local meals</option><option value="comfort" <?= $style === 'comfort' ? 'selected' : '' ?>>Comfortable — a little more room to breathe</option><option value="premium" <?= $style === 'premium' ? 'selected' : '' ?>>Premium — elevated stays and experiences</option></select>
    <label class="form-label" for="exchange_rate">Planning exchange rate</label><div class="input-group mb-4"><span class="input-group-text">1 USD =</span><input class="form-control" type="number" id="exchange_rate" name="exchange_rate" min="50" max="300" step="0.01" value="<?= e(number_format($exchangeRate, 2, '.', '')) ?>" required><span class="input-group-text">NPR</span></div>
    <div class="form-check mb-4"><input class="form-check-input" type="checkbox" name="guide" id="guide" <?= $includeGuide ? 'checked' : '' ?>><label class="form-check-label" for="guide">Include a local guide estimate</label></div>
    <button class="btn btn-primary rounded-pill w-100 py-3" type="submit">Calculate my estimate <i class="bi bi-arrow-right ms-2"></i></button>
</form></div><div class="col-lg-5">
    <?php if ($result): ?><div class="estimate-card"><span class="section-kicker text-white-50">A starting estimate</span><h2>About <strong>$<?= number_format($result['total']) ?></strong><span class="estimate-npr"><?= e(format_npr($result['total'] * $exchangeRate)) ?></span></h2><p>For <?= (int) $travelers ?> traveler<?= $travelers === 1 ? '' : 's' ?> over <?= (int) $days ?> days.</p><div class="estimate-line"><span>Estimated per person</span><strong>$<?= number_format($result['per_person']) ?> <small>· <?= e(format_npr($result['per_person'] * $exchangeRate)) ?></small></strong></div><div class="estimate-line"><span>Trip subtotal</span><strong>$<?= number_format($result['subtotal']) ?> <small>· <?= e(format_npr($result['subtotal'] * $exchangeRate)) ?></small></strong></div><div class="estimate-line"><span>10% flexibility cushion</span><strong>$<?= number_format($result['contingency']) ?> <small>· <?= e(format_npr($result['contingency'] * $exchangeRate)) ?></small></strong></div><div class="estimate-disclaimer"><i class="bi bi-info-circle"></i> Converted at $1 = <?= number_format($exchangeRate, 2) ?> NPR, your editable planning rate. Not a live quote. Flights, permits, insurance, and seasonal price changes are not included.</div><a href="trip-planner.php" class="btn btn-light rounded-pill w-100 py-3 mt-4">Plan the rest of your trip <i class="bi bi-arrow-up-right ms-2"></i></a></div><?php else: ?><div class="calculator-aside"><div class="aside-icon"><i class="bi bi-wallet2"></i></div><h2>Good plans start with a guide.</h2><p>Our estimate uses simple average daily rates — a helpful first step, not a quote. Mountain routes and city breaks can have very different costs.</p><ul><li><i class="bi bi-check2"></i> Choose a comfortable travel style</li><li><i class="bi bi-check2"></i> Add a guide if you’d like one</li><li><i class="bi bi-check2"></i> Keep a little room for surprises</li></ul></div><?php endif; ?>
    <div class="currency-converter" id="currency-converter" data-default-rate="<?= e((string) YATRAPLAN_NPR_PER_USD) ?>">
        <div><span class="section-kicker">Quick currency check</span><h3>USD ↔ NPR</h3></div>
        <label class="form-label" for="currency-amount">Amount</label>
        <input class="form-control mb-3" type="number" id="currency-amount" min="0" step="0.01" value="100">
        <div class="currency-converter-row">
            <select class="form-select" id="currency-from" aria-label="Convert from"><option value="USD">USD</option><option value="NPR">NPR</option></select>
            <i class="bi bi-arrow-right"></i>
            <select class="form-select" id="currency-to" aria-label="Convert to"><option value="NPR">NPR</option><option value="USD">USD</option></select>
        </div>
        <label class="form-label mt-3" for="currency-rate">Planning rate (NPR per $1)</label>
        <input class="form-control" type="number" id="currency-rate" min="50" max="300" step="0.01" value="<?= e(number_format(YATRAPLAN_NPR_PER_USD, 2, '.', '')) ?>">
        <output class="currency-output" id="currency-result" aria-live="polite"></output>
        <p class="currency-note">Reference rate only, not a live bank rate. Update it to match the rate you want to use.</p>
    </div>
</div></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>