<?php
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/algorithms/dijkstra.php';
$destinations = get_destinations();
$graph = [
    'kathmandu' => ['pokhara' => 200, 'langtang-valley' => 120, 'everest-base-camp' => 140, 'chitwan' => 150, 'gosaikunda' => 115, 'bandipur' => 145, 'rara-lake' => 500, 'ilam' => 450, 'janakpur' => 225, 'khaptad' => 600, 'tsum-valley' => 360],
    'pokhara' => ['kathmandu' => 200, 'annapurna-circuit' => 170, 'chitwan' => 150, 'upper-mustang' => 180, 'ghandruk' => 50, 'bandipur' => 75, 'lumbini' => 180, 'mardi-himal' => 40, 'poon-hill' => 50],
    'annapurna-circuit' => ['pokhara' => 170, 'upper-mustang' => 70, 'ghandruk' => 80, 'mardi-himal' => 120, 'poon-hill' => 70, 'tsum-valley' => 250],
    'langtang-valley' => ['kathmandu' => 120, 'gosaikunda' => 40, 'tsum-valley' => 220],
    'everest-base-camp' => ['kathmandu' => 140],
    'chitwan' => ['kathmandu' => 150, 'pokhara' => 150, 'lumbini' => 130],
    'upper-mustang' => ['pokhara' => 180, 'annapurna-circuit' => 70, 'ghandruk' => 120],
    'ghandruk' => ['pokhara' => 50, 'annapurna-circuit' => 80, 'upper-mustang' => 120],
    'gosaikunda' => ['kathmandu' => 115, 'langtang-valley' => 40],
    'rara-lake' => ['kathmandu' => 500],
    'bandipur' => ['kathmandu' => 145, 'pokhara' => 75],
    'lumbini' => ['pokhara' => 180, 'chitwan' => 130],
    'ilam' => ['kathmandu' => 450],
    'mardi-himal' => ['pokhara' => 40, 'annapurna-circuit' => 120, 'poon-hill' => 45],
    'poon-hill' => ['pokhara' => 50, 'annapurna-circuit' => 70, 'mardi-himal' => 45],
    'khaptad' => ['kathmandu' => 600, 'rara-lake' => 190],
    'janakpur' => ['kathmandu' => 225, 'chitwan' => 230],
    'tsum-valley' => ['kathmandu' => 360, 'langtang-valley' => 220, 'annapurna-circuit' => 250],
];
$from = (string) ($_GET['from'] ?? 'kathmandu');
$to = (string) ($_GET['to'] ?? 'pokhara');
if (!isset($graph[$from])) {
    $from = 'kathmandu';
}
if (!isset($graph[$to])) {
    $to = 'pokhara';
}
$route = shortest_route($graph, $from, $to);
$routePoints = [];
if ($route) {
    foreach ($route['path'] as $slug) {
        $routePoints[] = ['name' => $destinations[$slug]['name'], 'lat' => $destinations[$slug]['latitude'], 'lon' => $destinations[$slug]['longitude']];
    }
}
$mapPlaces = [];
foreach ($destinations as $slug => $place) {
    $mapPlaces[] = ['slug' => $slug, 'name' => $place['name'], 'lat' => $place['latitude'], 'lon' => $place['longitude']];
}
$useLeaflet = true;
$pageTitle = 'Explore the map';
$activePage = 'routes';
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="page-hero map-hero"><div class="container"><span class="section-kicker">A little geography, a lot of possibility</span><h1>See where<br><em>the road goes.</em></h1><p>Explore some of Nepal’s favorite places and get a rough sense of the journey between them.</p></div></section>
<section class="section-space"><div class="container"><div class="route-layout"><div class="route-sidebar"><span class="section-kicker">Connect the dots</span><h2>Choose your<br><em>two places.</em></h2><form method="get" class="route-form"><label class="form-label" for="from">Starting near</label><select class="form-select mb-3" name="from" id="from"><?php foreach ($destinations as $slug => $place): ?><option value="<?= e($slug) ?>" <?= $from === $slug ? 'selected' : '' ?>><?= e($place['name']) ?></option><?php endforeach; ?></select><label class="form-label" for="to">Heading toward</label><select class="form-select mb-4" name="to" id="to"><?php foreach ($destinations as $slug => $place): ?><option value="<?= e($slug) ?>" <?= $to === $slug ? 'selected' : '' ?>><?= e($place['name']) ?></option><?php endforeach; ?></select><button class="btn btn-primary rounded-pill w-100 py-3" type="submit">Show the connection <i class="bi bi-arrow-right ms-2"></i></button></form>
<?php if ($route): ?><div class="route-result"><span>Illustrative connection estimate</span><strong>~<?= number_format((int) $route['distance']) ?> km</strong><p><?php foreach ($route['path'] as $index => $slug): ?><?= $index ? ' → ' : '' ?><?= e($destinations[$slug]['name']) ?><?php endforeach; ?></p><small>Indicative planning values, not measured distance or travel time. The map line is illustrative, not a navigational route.</small></div><?php else: ?><div class="alert alert-warning mt-4">There is no suggested connection between those places yet.</div><?php endif; ?>
</div><div class="route-map-wrap"><div id="route-map" class="route-map" data-places="<?= e(json_encode($mapPlaces, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>" data-route="<?= e(json_encode($routePoints, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>"></div><div class="map-caption"><i class="bi bi-info-circle"></i> Map tiles © OpenStreetMap contributors. Pins show destination centers, not trekking trails.</div></div></div></div></section>
<script src="assets/js/route-map.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>