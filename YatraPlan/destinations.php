<?php
require_once __DIR__ . '/includes/data.php';
$allDestinations = get_destinations();
$category = trim((string) ($_GET['category'] ?? ''));
$search = trim((string) ($_GET['q'] ?? ''));
$days = filter_input(INPUT_GET, 'days', FILTER_VALIDATE_INT);
$allowedCategories = ['Trekking', 'Culture', 'Wildlife', 'City & Nature', 'Nature'];
$filtered = array_filter($allDestinations, static function (array $place) use ($category, $search, $days, $allowedCategories): bool {
    if ($category !== '' && in_array($category, $allowedCategories, true) && $place['category'] !== $category) {
        return false;
    }
    if ($search !== '' && stripos($place['name'] . ' ' . $place['region'] . ' ' . implode(' ', $place['tags']), $search) === false) {
        return false;
    }
    return !$days || $place['days'] <= $days;
});
$pageTitle = 'Find your Nepal';
$activePage = 'destinations';
$useLeaflet = true;
$mapPlaces = [];
foreach ($allDestinations as $slug => $place) {
    $mapPlaces[] = ['slug' => $slug, 'name' => $place['name'], 'lat' => $place['latitude'], 'lon' => $place['longitude']];
}
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="page-hero destinations-hero"><div class="container"><span class="section-kicker">The journey starts somewhere</span><h1>Find your kind<br>of <em>Nepal.</em></h1><p>From the high Himalaya to warm lowland forests, find the place that feels like your next story.</p></div></section>
<section class="section-space pt-5"><div class="container">
    <form method="get" class="filter-bar">
        <label class="filter-search"><i class="bi bi-search"></i><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search places, regions, experiences" aria-label="Search destinations"></label>
        <select name="category" class="form-select" aria-label="Filter by experience"><option value="">All experiences</option><?php foreach ($allowedCategories as $option): ?><option value="<?= e($option) ?>" <?= $category === $option ? 'selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?></select>
        <select name="days" class="form-select" aria-label="Filter by trip length"><option value="">Any duration</option><option value="3" <?= $days === 3 ? 'selected' : '' ?>>Up to 3 days</option><option value="7" <?= $days === 7 ? 'selected' : '' ?>>Up to 7 days</option><option value="14" <?= $days === 14 ? 'selected' : '' ?>>Up to 14 days</option></select>
        <button class="btn btn-primary rounded-pill px-4" type="submit">Explore</button>
    </form>
    <div class="d-flex justify-content-between align-items-center mt-5 mb-3"><div><span class="section-kicker">A few places to fall for</span><h2 class="h-section"><?= count($filtered) ?> places to <em>begin.</em></h2><small class="currency-rate-note">NPR prices use a sample rate of 140 NPR per USD; adjust the rate in the budget calculator.</small></div><a href="trip-planner.php" class="text-link">Need an idea? <i class="bi bi-arrow-up-right"></i></a></div>
    <?php if (!$filtered): ?><div class="empty-state"><i class="bi bi-compass"></i><h2>No places found just yet.</h2><p>Try a different search or clear a filter to see more of Nepal.</p><a class="btn btn-outline-dark rounded-pill px-4" href="destinations.php">Clear filters</a></div><?php else: ?>
    <div class="row g-4">
        <?php foreach ($filtered as $slug => $place): ?>
            <div class="col-md-6 col-lg-4"><a class="destination-card" href="destination-details.php?slug=<?= e($slug) ?>"><div class="destination-image" style="background-image:url('<?= e($place['image']) ?>')"><span class="image-label"><?= e($place['category']) ?></span><span class="favorite-mark"><i class="bi bi-heart"></i></span></div><div class="destination-card-body"><div class="card-title-row"><h3><?= e($place['name']) ?></h3><span class="rating"><i class="bi bi-star-fill"></i> <?= e((string) $place['rating']) ?></span></div><p><i class="bi bi-geo-alt"></i> <?= e($place['region']) ?></p><div class="card-meta"><span><i class="bi bi-clock"></i> <?= (int) $place['days'] ?> days · <?= e($place['difficulty']) ?></span><span>From <strong>$<?= number_format((int) $place['price']) ?></strong><small class="price-npr"><?= e(format_npr((float) $place['price'] * YATRAPLAN_NPR_PER_USD)) ?></small></span></div></div></a></div>
        <?php endforeach; ?>
    </div><?php endif; ?>
</div></section>
<section class="section-space destination-map-section"><div class="container"><div class="section-heading mb-4"><span class="section-kicker">The whole country, at a glance</span><h2>Find your place <em>on the map.</em></h2><p>Select a marker to explore a destination. Map pins show approximate destination centers.</p></div><div id="destinations-map" class="destination-index-map" data-places="<?= e(json_encode($mapPlaces, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>"></div></div></section>
<section class="small-cta"><div class="container"><div><span class="section-kicker">Can’t decide where to go?</span><h2>Let’s find your <em>starting point.</em></h2></div><a href="trip-planner.php" class="btn btn-light rounded-pill px-4 py-3">Get a few ideas <i class="bi bi-arrow-up-right ms-2"></i></a></div></section>
<script src="assets/js/route-map.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>