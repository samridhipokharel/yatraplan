<?php
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/algorithms/recommendation.php';
require_once __DIR__ . '/config/db.php';
if (!empty($_SESSION['user']['id'])) {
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
}
$destinations = get_destinations();
$interests = ['Any', 'Trekking', 'Culture', 'Wildlife', 'City & Nature', 'Nature'];
$requestedSlug = (string) ($_GET['destination'] ?? '');
$requestedPlace = $destinations[$requestedSlug] ?? null;
$interest = (string) ($_GET['interest'] ?? ($requestedPlace['category'] ?? 'Any'));
$days = filter_input(INPUT_GET, 'days', FILTER_VALIDATE_INT) ?: ($requestedPlace['days'] ?? 7);
$days = max(1, min(30, $days));
$recommendations = recommend_destinations($destinations, in_array($interest, $interests, true) ? $interest : 'Any', $days);
$saveError = '';
$savedTrips = [];
$savedTripsError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_trip') {
    if (!verify_csrf_token()) {
        $saveError = 'Your form session expired. Please refresh the page and try again.';
    } elseif (empty($_SESSION['user'])) {
        $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Log in or create an account to save your trip idea.'];
        header('Location: login.php');
        exit;
    } else {
        $slug = (string) ($_POST['destination'] ?? '');
        $tripDays = filter_input(INPUT_POST, 'days', FILTER_VALIDATE_INT) ?: 0;
        $travelers = filter_input(INPUT_POST, 'travelers', FILTER_VALIDATE_INT) ?: 0;
        $startDate = trim((string) ($_POST['start_date'] ?? ''));
        if (!isset($destinations[$slug]) || $tripDays < 1 || $tripDays > 30 || $travelers < 1 || $travelers > 12) {
            $saveError = 'Please choose a valid destination, trip length, and group size.';
        } elseif ($startDate !== '' && (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)
            || !checkdate((int) substr($startDate, 5, 2), (int) substr($startDate, 8, 2), (int) substr($startDate, 0, 4))
        )) {
            $saveError = 'Please enter a valid start date.';
        } else {
            try {
                $statement = db()->prepare('INSERT INTO trips (user_id, destination_slug, trip_name, start_date, days, travelers) VALUES (:user_id, :destination_slug, :trip_name, :start_date, :days, :travelers)');
                $statement->execute([
                    'user_id' => (int) $_SESSION['user']['id'],
                    'destination_slug' => $slug,
                    'trip_name' => $destinations[$slug]['name'] . ' journey',
                    'start_date' => $startDate !== '' ? $startDate : null,
                    'days' => $tripDays,
                    'travelers' => $travelers,
                ]);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Your trip idea has been saved. You can keep planning whenever you’re ready.'];
                header('Location: trip-planner.php');
                exit;
            } catch (PDOException $exception) {
                $saveError = 'We could not save your trip right now. Check your database setup and try again.';
            }
        }
    }
}
if (!empty($_SESSION['user'])) {
    try {
        $statement = db()->prepare('SELECT destination_slug, trip_name, start_date, days, travelers, created_at FROM trips WHERE user_id = :user_id ORDER BY created_at DESC');
        $statement->execute(['user_id' => (int) $_SESSION['user']['id']]);
        $savedTrips = $statement->fetchAll();
    } catch (PDOException $exception) {
        $savedTripsError = 'Your saved trip ideas could not be loaded. Check your database setup and refresh this page.';
    }
}
$pageTitle = 'Plan your Nepal trip';
$activePage = 'planner';
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="page-hero planner-hero"><div class="container"><span class="section-kicker">Your next story, in the making</span><h1>Dream a little.<br><em>Plan a lot less.</em></h1><p>Tell us how you like to travel. We’ll find a few places that fit your time and your kind of adventure.</p></div></section>
<section class="section-space"><div class="container">
    <form method="get" class="planner-form"><div><label class="form-label" for="interest">What are you drawn to?</label><select class="form-select" name="interest" id="interest"><?php foreach ($interests as $option): ?><option value="<?= e($option) ?>" <?= $interest === $option ? 'selected' : '' ?>><?= e($option === 'Any' ? 'A little bit of everything' : $option) ?></option><?php endforeach; ?></select></div><div><label class="form-label" for="days">How long do you have?</label><div class="input-group"><input class="form-control" type="number" name="days" id="days" min="1" max="30" value="<?= (int) $days ?>"><span class="input-group-text">days</span></div></div><div class="align-self-end"><button class="btn btn-primary rounded-pill px-4 py-3" type="submit">Find my fit <i class="bi bi-arrow-right ms-2"></i></button></div></form>
    <?php if ($saveError): ?><div class="alert alert-danger mt-4" role="alert"><?= e($saveError) ?></div><?php endif; ?>
    <?php if (!empty($_SESSION['user'])): ?>
        <section class="saved-trips mt-5" aria-labelledby="saved-trips-title">
            <div class="d-flex justify-content-between align-items-end mb-3"><div><span class="section-kicker">Your saved ideas</span><h2 class="h-section" id="saved-trips-title">Keep the good ones <em>close.</em></h2></div><span class="saved-count"><?= count($savedTrips) ?> saved</span></div>
            <?php if ($savedTripsError): ?><div class="alert alert-danger" role="alert"><?= e($savedTripsError) ?></div>
            <?php elseif (!$savedTrips): ?><p class="saved-empty">You haven’t saved a trip idea yet. When a place feels right, keep it here for later.</p>
            <?php else: ?><div class="saved-trip-list"><?php foreach ($savedTrips as $trip): $savedPlace = $destinations[$trip['destination_slug']] ?? null; ?><article class="saved-trip-item"><div class="saved-trip-thumb" style="background-image:url('<?= e($savedPlace['image'] ?? '') ?>')"></div><div class="saved-trip-info"><h3><?= e($trip['trip_name']) ?></h3><span><?= (int) $trip['days'] ?> days · <?= (int) $trip['travelers'] ?> traveler<?= (int) $trip['travelers'] === 1 ? '' : 's' ?><?= $trip['start_date'] ? ' · ' . e(date('M j, Y', strtotime($trip['start_date']))) : '' ?></span></div><?php if ($savedPlace): ?><a href="destination-details.php?slug=<?= e($trip['destination_slug']) ?>" class="saved-trip-link">View place <i class="bi bi-arrow-up-right"></i></a><?php endif; ?></article><?php endforeach; ?></div><?php endif; ?>
        </section>
    <?php endif; ?>
    <div class="mt-5"><span class="section-kicker">A few places for your kind of trip</span><h2 class="h-section">Your next chapter might <em>start here.</em></h2></div>
    <div class="row g-4 mt-2"><?php foreach ($recommendations as $place): ?><div class="col-md-6 col-lg-4"><article class="suggestion-card"><a class="destination-image" style="background-image:url('<?= e($place['image']) ?>')" href="destination-details.php?slug=<?= e($place['slug']) ?>" aria-label="Discover <?= e($place['name']) ?>"></a><div class="suggestion-body"><span class="suggestion-match"><i class="bi bi-stars"></i> A good fit for you</span><h3><?= e($place['name']) ?></h3><p><?= e($place['intro']) ?></p><div class="suggestion-meta"><span><i class="bi bi-clock"></i> <?= (int) $place['days'] ?> days</span><span>From $<?= number_format((int) $place['price']) ?><small class="price-npr"><?= e(format_npr((float) $place['price'] * YATRAPLAN_NPR_PER_USD)) ?></small></span></div><form method="post" class="save-trip-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_trip"><input type="hidden" name="destination" value="<?= e($place['slug']) ?>"><input type="hidden" name="days" value="<?= (int) $place['days'] ?>"><label class="form-label small" for="travelers-<?= e($place['slug']) ?>">Travelers</label><select class="form-select form-select-sm mb-2" name="travelers" id="travelers-<?= e($place['slug']) ?>"><?php for ($count = 1; $count <= 12; $count++): ?><option value="<?= $count ?>" <?= $count === 2 ? 'selected' : '' ?>><?= $count ?></option><?php endfor; ?></select><label class="form-label small" for="date-<?= e($place['slug']) ?>">Start date (optional)</label><input class="form-control form-control-sm mb-3" type="date" name="start_date" id="date-<?= e($place['slug']) ?>" min="<?= date('Y-m-d') ?>"><button type="submit" class="btn btn-outline-dark rounded-pill w-100">Save this trip <i class="bi bi-bookmark-plus ms-1"></i></button></form></div></article></div><?php endforeach; ?></div>
    <div class="planner-note mt-5"><i class="bi bi-lightbulb"></i><p><strong>A note on planning:</strong> These recommendations are starting points, not a substitute for checking current permits, trail conditions, and travel advice before you go.</p></div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>