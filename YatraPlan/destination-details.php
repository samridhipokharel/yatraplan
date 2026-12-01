<?php
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/guides.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/payments.php';
$slug = (string) ($_GET['slug'] ?? '');
$destinations = get_destinations();
if (!isset($destinations[$slug])) {
    http_response_code(404);
    $pageTitle = 'Place not found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section-space container text-center"><h1>We can’t find that place.</h1><p>Try exploring all the destinations instead.</p><a href="destinations.php" class="btn btn-primary rounded-pill">Explore destinations</a></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$place = $destinations[$slug];
$guides = get_guides();
$vehicleTypes = ['Sumo', 'Bus', 'Bike', 'Car'];
$bookingError = '';
$inventoryError = '';
$paymentOptions = [];
$paymentMode = 'sandbox';
$paymentRate = 500.0;
$paymentRateError = '';
$livePricesConfirmed = false;
try {
    $paymentMode = yatra_payment_mode();
    $paymentRate = yatra_payment_rate();
    $livePricesConfirmed = yatra_payment_env('YATRAPLAN_LIVE_PRICES_CONFIRMED') === '1';
} catch (RuntimeException $exception) {
    $paymentMode = 'Unavailable';
    $paymentRateError = $exception->getMessage();
}
foreach (['esewa' => 'eSewa', 'khalti' => 'Khalti'] as $provider => $label) {
    $reason = $paymentRateError !== '' ? $paymentRateError : yatra_payment_unavailable_reason($provider);
    $paymentOptions[$provider] = ['label' => $label, 'available' => $reason === '', 'reason' => $reason];
}
$guideAvailability = [];
$availableVehicles = [];
try {
    foreach (db()->query('SELECT guide_slug, is_available FROM guide_inventory')->fetchAll() as $guideState) {
        $guideAvailability[$guideState['guide_slug']] = (bool) $guideState['is_available'];
    }
    $vehicleRows = db()->query(
        "SELECT v.vehicle_type, v.seat_capacity, v.total_units,
                COALESCE(r.reserved_units, 0) AS reserved_units
         FROM vehicle_inventory v
         LEFT JOIN (
             SELECT vehicle_type, SUM(vehicle_units_reserved) AS reserved_units
             FROM bookings
             WHERE status = 'Confirmed'
             GROUP BY vehicle_type
         ) r ON r.vehicle_type = v.vehicle_type
         WHERE v.is_active = 1"
    )->fetchAll();
    foreach ($vehicleRows as $vehicleRow) {
        $remaining = (int) $vehicleRow['total_units'] - (int) $vehicleRow['reserved_units'];
        if ($remaining > 0) {
            $availableVehicles[$vehicleRow['vehicle_type']] = [
                'capacity' => (int) $vehicleRow['seat_capacity'],
                'units' => $remaining,
            ];
        }
    }
} catch (PDOException $exception) {
    error_log('YatraPlan reservation inventory could not be loaded: ' . $exception->getMessage());
    $inventoryError = 'Reservation availability is temporarily unavailable. Please try again later.';
}
$requestedBooking = filter_input(INPUT_GET, 'booking', FILTER_VALIDATE_INT) ?: 0;
$bookingSuccess = 0;
if (empty($_SESSION['booking_request_token']) || !is_string($_SESSION['booking_request_token'])) {
    $_SESSION['booking_request_token'] = bin2hex(random_bytes(32));
}
$bookingRequestToken = (string) $_SESSION['booking_request_token'];
if ($requestedBooking > 0 && isset($_SESSION['booking_confirmation'])
    && hash_equals((string) $_SESSION['booking_confirmation'], (string) $requestedBooking)) {
    $bookingSuccess = $requestedBooking;
    unset($_SESSION['booking_confirmation']);
}
$paymentNotice = $_SESSION['payment_notice'] ?? null;
unset($_SESSION['payment_notice']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_booking') {
    $guestName = trim((string) ($_POST['guest_name'] ?? ''));
    $guestEmail = trim((string) ($_POST['guest_email'] ?? ''));
    $guestPhone = trim((string) ($_POST['guest_phone'] ?? ''));
    $startDate = trim((string) ($_POST['start_date'] ?? ''));
    $days = filter_input(INPUT_POST, 'days', FILTER_VALIDATE_INT);
    $travelers = filter_input(INPUT_POST, 'travelers', FILTER_VALIDATE_INT);
    $message = trim((string) ($_POST['message'] ?? ''));
    $guideSlug = trim((string) ($_POST['guide_slug'] ?? ''));
    $vehicleType = trim((string) ($_POST['vehicle_type'] ?? ''));
    $paymentProvider = isset($_POST['payment_provider']) && is_string($_POST['payment_provider'])
        ? trim($_POST['payment_provider'])
        : '';
    $selectedGuide = $guideSlug !== '' && isset($guides[$guideSlug]) ? $guides[$guideSlug] : null;
    $guideDailyRate = $selectedGuide ? (float) $selectedGuide['daily_rate'] : 0;
    $guideTotal = $guideDailyRate * (int) $days;
    $firstAidKit = $place['category'] === 'Trekking';
    $baseEstimate = $days ? round(((int) $place['price'] / max(1, (int) $place['days'])) * $days * (int) $travelers, 2) : 0;
    $estimatedTotal = round($baseEstimate + $guideTotal, 2);
    $validDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)
        && checkdate((int) substr($startDate, 5, 2), (int) substr($startDate, 8, 2), (int) substr($startDate, 0, 4))
        && $startDate >= date('Y-m-d');

    if ($inventoryError !== '') {
        $bookingError = $inventoryError;
    } elseif (!verify_csrf_token()) {
        $bookingError = 'Your form session expired. Refresh the page and try again.';
    } elseif (!isset($_POST['booking_request_token']) || !is_string($_POST['booking_request_token'])
        || !hash_equals($bookingRequestToken, $_POST['booking_request_token'])) {
        $bookingError = 'This reservation form was already submitted or expired. Refresh the page before trying again.';
    } elseif ($guestName === '' || strlen($guestName) > 100 || !filter_var($guestEmail, FILTER_VALIDATE_EMAIL) || strlen($guestEmail) > 190) {
        $bookingError = 'Enter your name and a valid email address.';
    } elseif ($guestPhone !== '' && (strlen($guestPhone) > 30 || !preg_match('/^\+?[0-9][0-9\s().-]{6,24}$/', $guestPhone))) {
        $bookingError = 'Enter a valid phone number or leave it blank.';
    } elseif (!$validDate || $days === false || $days < 1 || $days > 30 || $travelers === false || $travelers < 1 || $travelers > 12) {
        $bookingError = 'Choose a future start date, trip length (1–30 days), and group size (1–12).';
    } elseif (($guideSlug !== '' && (!$selectedGuide || !($guideAvailability[$guideSlug] ?? false)))
        || !in_array($vehicleType, array_merge([''], $vehicleTypes), true)
        || ($vehicleType !== '' && !isset($availableVehicles[$vehicleType]))) {
        $bookingError = 'Choose a valid guide and vehicle option.';
    } elseif ($vehicleType !== '' && (int) ceil((int) $travelers / $availableVehicles[$vehicleType]['capacity']) > $availableVehicles[$vehicleType]['units']) {
        $bookingError = 'There are not enough available vehicles for this group size.';
    } elseif (strlen($message) > 1000) {
        $bookingError = 'Keep your note to 1,000 characters or fewer.';
    } elseif (!in_array($paymentProvider, ['esewa', 'khalti'], true)) {
        $bookingError = 'Choose an available online payment method.';
    } elseif (($paymentOptions[$paymentProvider]['available'] ?? false) !== true) {
        $bookingError = $paymentOptions[$paymentProvider]['reason'] ?? 'This payment option is not available yet.';
    } else {
        try {
            $amountPaisa = yatra_payment_amount_paisa($estimatedTotal);
            $amountNpr = round($amountPaisa / 100, 2);
            $connection = db();
            $connection->beginTransaction();
            $statement = $connection->prepare(
                'INSERT INTO bookings (destination_slug, guide_slug, guide_name, guide_daily_rate, guide_total, vehicle_type, first_aid_kit, guest_name, guest_email, guest_phone, start_date, days, travelers, estimated_total, message, payment_method, payment_status)
                 VALUES (:destination_slug, :guide_slug, :guide_name, :guide_daily_rate, :guide_total, :vehicle_type, :first_aid_kit, :guest_name, :guest_email, :guest_phone, :start_date, :days, :travelers, :estimated_total, :message, :payment_method, :payment_status)'
            );
            $statement->execute([
                'destination_slug' => $slug,
                'guide_slug' => $selectedGuide ? $guideSlug : null,
                'guide_name' => $selectedGuide ? $selectedGuide['name'] : null,
                'guide_daily_rate' => $guideDailyRate,
                'guide_total' => $guideTotal,
                'vehicle_type' => $vehicleType !== '' ? $vehicleType : null,
                'first_aid_kit' => $firstAidKit ? 1 : 0,
                'guest_name' => $guestName,
                'guest_email' => $guestEmail,
                'guest_phone' => $guestPhone !== '' ? $guestPhone : null,
                'start_date' => $startDate,
                'days' => $days,
                'travelers' => $travelers,
                'estimated_total' => $estimatedTotal,
                'message' => $message !== '' ? $message : null,
                'payment_method' => $paymentProvider === 'esewa' ? 'eSewa' : 'Khalti',
                'payment_status' => 'Pending',
            ]);
            $bookingId = (int) $connection->lastInsertId();
            $orderReference = 'YP-' . $bookingId . '-' . bin2hex(random_bytes(6));
            $paymentStatement = $connection->prepare(
                'INSERT INTO booking_payments (booking_id, provider, order_reference, amount_npr, amount_paisa, status)
                 VALUES (:booking_id, :provider, :order_reference, :amount_npr, :amount_paisa, :status)'
            );
            $paymentStatement->execute([
                'booking_id' => $bookingId,
                'provider' => $paymentProvider,
                'order_reference' => $orderReference,
                'amount_npr' => $amountNpr,
                'amount_paisa' => $amountPaisa,
                'status' => 'Initiating',
            ]);
            $paymentId = (int) $connection->lastInsertId();
            $connection->commit();
            unset($_SESSION['booking_request_token']);
            $_SESSION['booking_confirmation'] = $bookingId;

            try {
                $checkout = yatra_payment_start($paymentId);
            } catch (RuntimeException $exception) {
                error_log('YatraPlan checkout could not be started: ' . $exception->getMessage());
                $_SESSION['payment_notice'] = [
                    'type' => 'danger',
                    'message' => 'The booking was saved, but checkout could not be confirmed. Do not submit another payment; contact us with your reservation reference.',
                ];
                header('Location: destination-details.php?slug=' . rawurlencode($slug) . '&booking=' . $bookingId . '#booking');
                exit;
            }

            if ($checkout['type'] === 'redirect') {
                header('Location: ' . $checkout['url'], true, 303);
                exit;
            }

            if ($checkout['type'] === 'post_form') {
                ?>
                <!doctype html>
                <html lang="en">
                <head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Continue to eSewa</title></head>
                <body>
                    <p>Redirecting securely to eSewa. If you are not redirected, use the button below.</p>
                    <form id="esewa-checkout" method="post" action="<?= e($checkout['url']) ?>">
                        <?php foreach ($checkout['fields'] as $fieldName => $fieldValue): ?>
                            <input type="hidden" name="<?= e((string) $fieldName) ?>" value="<?= e((string) $fieldValue) ?>">
                        <?php endforeach; ?>
                        <button type="submit">Continue to eSewa</button>
                    </form>
                    <script>document.getElementById('esewa-checkout').submit();</script>
                </body>
                </html>
                <?php
                exit;
            }

            throw new RuntimeException('The payment provider returned an unsupported checkout response.');
        } catch (PDOException $exception) {
            if (isset($connection) && $connection->inTransaction()) {
                $connection->rollBack();
            }
            error_log('YatraPlan booking payment could not be saved: ' . $exception->getMessage());
            $bookingError = 'Your reservation request could not be saved. Please try again later.';
        } catch (InvalidArgumentException $exception) {
            if (isset($connection) && $connection->inTransaction()) {
                $connection->rollBack();
            }
            $bookingError = $exception->getMessage();
        }
    }
}
$pageTitle = $place['name'];
$activePage = 'destinations';
$useLeaflet = true;
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="detail-cover" style="background-image:url('<?= e($place['image']) ?>')"><div class="detail-cover-shade"></div><div class="container detail-cover-content"><a href="destinations.php" class="back-link"><i class="bi bi-arrow-left"></i> All destinations</a><span class="detail-category"><?= e($place['category']) ?> · <?= e($place['region']) ?></span><h1><?= e($place['name']) ?></h1><p><i class="bi bi-star-fill"></i> <?= e((string) $place['rating']) ?> <span>·</span> <?= e($place['difficulty']) ?> <span>·</span> <?= (int) $place['days'] ?> days</p></div></section>
<section class="section-space"><div class="container"><div class="row g-5"><div class="col-lg-8"><span class="section-kicker">A journey worth taking</span><h2 class="detail-heading"><?= e($place['intro']) ?></h2><p class="detail-copy"><?= e($place['description']) ?></p><div class="detail-facts"><div><i class="bi bi-calendar2-week"></i><span>Best time</span><strong><?= e($place['best_time']) ?></strong></div><div><i class="bi bi-geo-alt"></i><span>Highest point</span><strong><?= e($place['altitude']) ?></strong></div><div><i class="bi bi-clock"></i><span>Suggested time</span><strong><?= (int) $place['days'] ?> days</strong></div></div><h3 class="mt-5 mb-3">The feeling of this place</h3><div class="tag-list"><?php foreach ($place['tags'] as $tag): ?><span><?= e($tag) ?></span><?php endforeach; ?></div><div id="destination-map" class="destination-map mt-4" data-lat="<?= e((string) $place['latitude']) ?>" data-lon="<?= e((string) $place['longitude']) ?>" data-title="<?= e($place['name']) ?>"></div></div>
<div class="col-lg-4"><div class="booking-card" id="booking"><span class="section-kicker">Request a reservation</span><div class="price-line"><strong>$<?= number_format((int) $place['price']) ?></strong><span> / person est.</span></div><div class="detail-price-npr"><?= e(format_npr((float) $place['price'] * YATRAPLAN_NPR_PER_USD)) ?> <span>at $1 = <?= number_format(YATRAPLAN_NPR_PER_USD, 2) ?> NPR</span></div><p>Estimated from-price for a <?= (int) $place['days'] ?>-day journey. Final reservation details are reviewed after payment; vehicle costs are confirmed separately.</p>
<?php if ($bookingSuccess > 0): ?><div class="alert alert-success" role="status">Reservation request received. Your reference number is <strong>#<?= (int) $bookingSuccess ?></strong>. Our team will review your request.</div><?php endif; ?>
<?php if (is_array($paymentNotice) && isset($paymentNotice['type'], $paymentNotice['message'])): ?><div class="alert alert-<?= e((string) $paymentNotice['type']) ?>" role="status"><?= e((string) $paymentNotice['message']) ?></div><?php endif; ?>
<?php if ($bookingError || $inventoryError): ?><div class="alert alert-danger" role="alert"><?= e($bookingError ?: $inventoryError) ?></div><?php endif; ?>
<form method="post" action="destination-details.php?slug=<?= e($slug) ?>#booking">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="booking_request_token" value="<?= e($bookingRequestToken) ?>"><input type="hidden" name="action" value="create_booking">
<label class="form-label" for="booking-name">Your name</label><input class="form-control mb-2" id="booking-name" name="guest_name" maxlength="100" autocomplete="name" required>
<label class="form-label" for="booking-email">Email address</label><input class="form-control mb-2" type="email" id="booking-email" name="guest_email" maxlength="190" autocomplete="email" required>
<label class="form-label" for="booking-phone">Phone (optional)</label><input class="form-control mb-2" type="tel" id="booking-phone" name="guest_phone" maxlength="30" autocomplete="tel">
<label class="form-label" for="booking-start">Start date</label><input class="form-control mb-2" type="date" id="booking-start" name="start_date" min="<?= date('Y-m-d') ?>" required>
<div class="row g-2"><div class="col-6"><label class="form-label" for="booking-days">Days</label><input class="form-control mb-2" type="number" id="booking-days" name="days" min="1" max="30" value="<?= (int) $place['days'] ?>" required></div><div class="col-6"><label class="form-label" for="booking-travelers">Travelers</label><input class="form-control mb-2" type="number" id="booking-travelers" name="travelers" min="1" max="12" value="1" required></div></div>
<label class="form-label" for="booking-guide">Local guide (optional)</label><select class="form-select mb-2" id="booking-guide" name="guide_slug"><option value="" data-rate="0">No guide</option><?php foreach ($guides as $guideSlugOption => $guide): if (!($guideAvailability[$guideSlugOption] ?? false)) { continue; } ?><option value="<?= e($guideSlugOption) ?>" data-rate="<?= e((string) $guide['daily_rate']) ?>"><?= e($guide['name']) ?> · $<?= number_format((float) $guide['daily_rate'], 2) ?>/day</option><?php endforeach; ?></select>
<label class="form-label" for="booking-vehicle">Vehicle preference (optional)</label><select class="form-select mb-2" id="booking-vehicle" name="vehicle_type"><option value="">No vehicle needed</option><?php foreach ($vehicleTypes as $vehicleTypeOption): if (!isset($availableVehicles[$vehicleTypeOption])) { continue; } ?><option value="<?= e($vehicleTypeOption) ?>"><?= e($vehicleTypeOption) ?> · <?= (int) $availableVehicles[$vehicleTypeOption]['capacity'] ?> seats · <?= (int) $availableVehicles[$vehicleTypeOption]['units'] ?> available</option><?php endforeach; ?></select><small class="form-text d-block mb-3">Transport pricing will be confirmed with your reservation.</small>
<?php if ($place['category'] === 'Trekking'): ?><div class="alert alert-success py-2"><i class="bi bi-gift me-1"></i> Complimentary first-aid kit included with trekking reservations.</div><?php endif; ?>
<p class="small mb-3">Estimated total: <strong id="booking-estimate" data-price="<?= (int) $place['price'] ?>" data-days="<?= (int) $place['days'] ?>">$<?= number_format((int) $place['price'], 2) ?></strong><br>Checkout estimate: <strong id="booking-estimate-npr" data-rate="<?= e(number_format($paymentRate, 2, '.', '')) ?>">NPR <?= number_format((int) round((int) $place['price'] * $paymentRate), 2) ?></strong> <span class="text-muted">using $1 = <?= number_format($paymentRate, 2) ?> NPR. The estimate includes a selected guide fee but excludes vehicle costs.</span></p>
<fieldset class="mb-3">
<legend class="form-label">Pay when you submit your request</legend>
<?php foreach ($paymentOptions as $provider => $option): ?>
    <div class="form-check">
        <input class="form-check-input" type="radio" name="payment_provider" id="payment-<?= e($provider) ?>" value="<?= e($provider) ?>" <?= $option['available'] ? 'required' : 'disabled' ?>>
        <label class="form-check-label" for="payment-<?= e($provider) ?>"><?= e($option['label']) ?><?= !$option['available'] ? ' — ' . e($option['reason']) : '' ?></label>
    </div>
<?php endforeach; ?>
<div class="form-check"><input class="form-check-input" type="radio" id="payment-fonepay" disabled><label class="form-check-label" for="payment-fonepay">Fonepay — waiting for its official merchant checkout guide</label></div>
<div class="form-check"><input class="form-check-input" type="radio" id="payment-visa" disabled><label class="form-check-label" for="payment-visa">Visa card — processor support has not been verified</label></div>
<small class="form-text d-block mt-2">Current checkout mode: <?= e(ucfirst($paymentMode)) ?>. <?php if ($paymentMode === 'production'): ?><?= $livePricesConfirmed ? 'Production mode is selected; providers still require valid live merchant configuration.' : 'Live checkout remains blocked until actual booking prices are confirmed.' ?><?php elseif ($paymentMode === 'sandbox'): ?>Only sandbox test payments are enabled.<?php else: ?>Checkout is unavailable until payment configuration is corrected.<?php endif; ?> A successful payment does not automatically confirm your reservation.</small>
</fieldset>
<label class="form-label" for="booking-message">Notes (optional)</label><textarea class="form-control mb-3" id="booking-message" name="message" rows="2" maxlength="1000"></textarea>
<button type="submit" class="btn btn-primary w-100 rounded-pill py-3" <?= $inventoryError !== '' || !array_filter($paymentOptions, static function (array $option): bool { return $option['available']; }) ? 'disabled' : '' ?>>Submit request and pay <i class="bi bi-arrow-up-right ms-2"></i></button>
</form><a href="trip-planner.php?destination=<?= e($slug) ?>" class="booking-secondary">Just planning? Save a trip idea <i class="bi bi-arrow-right"></i></a><div class="booking-note"><i class="bi bi-info-circle"></i> A reservation request is not confirmed until our team reviews it. The displayed price is an estimate and does not include vehicle costs.</div></div></div></div></div></section>
<script>document.addEventListener('DOMContentLoaded',function(){const el=document.getElementById('destination-map');if(el&&window.L){const lat=Number(el.dataset.lat),lon=Number(el.dataset.lon);const map=L.map(el).setView([lat,lon],8);L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap contributors'}).addTo(map);L.marker([lat,lon]).addTo(map).bindPopup(el.dataset.title).openPopup();}});</script>
<script>document.addEventListener('DOMContentLoaded',function(){const output=document.getElementById('booking-estimate');const nprOutput=document.getElementById('booking-estimate-npr');if(!output||!nprOutput)return;const form=output.closest('form');const basePrice=Number(output.dataset.price),baseDays=Number(output.dataset.days),rate=Number(nprOutput.dataset.rate);const update=function(){const days=Number(form.querySelector('[name="days"]').value)||1;const travelers=Number(form.querySelector('[name="travelers"]').value)||1;const guide=form.querySelector('[name="guide_slug"]');const guideRate=Number(guide.options[guide.selectedIndex].dataset.rate)||0;const baseEstimate=Math.round(((basePrice/baseDays)*days*travelers)*100)/100;const estimate=Math.round((baseEstimate+(guideRate*days))*100)/100;output.textContent='$'+estimate.toFixed(2);nprOutput.textContent='NPR '+(Math.round(estimate*rate*100)/100).toFixed(2);};form.addEventListener('input',update);form.addEventListener('change',update);update();});</script>
<?php require __DIR__ . '/includes/footer.php'; ?>