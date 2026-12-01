<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/currency.php';
$pageTitle = $pageTitle ?? 'Explore Nepal, Plan Your Journey';
$activePage = $activePage ?? '';
$useLeaflet = $useLeaflet ?? false;
$currentUser = $_SESSION['user'] ?? null;
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Plan a more meaningful journey in Nepal. Find inspiring destinations, build your itinerary, and discover the Himalaya with YatraPlan.">
    <title><?= e($pageTitle) ?> | YatraPlan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php if ($useLeaflet): ?><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><?php endif; ?>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-xl navbar-light site-nav sticky-top">
    <div class="container">
        <a class="navbar-brand brand-mark" href="index.php"><span class="brand-icon"><i class="bi bi-compass-fill"></i></span>Yatra<span>Plan</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link <?= $activePage === 'destinations' ? 'active' : '' ?>" href="destinations.php">Destinations</a></li>
                <li class="nav-item"><a class="nav-link <?= $activePage === 'planner' ? 'active' : '' ?>" href="trip-planner.php">Trip planner</a></li>
                <li class="nav-item"><a class="nav-link <?= $activePage === 'routes' ? 'active' : '' ?>" href="route-planner.php">Explore map</a></li>
                <li class="nav-item"><a class="nav-link <?= $activePage === 'guides' ? 'active' : '' ?>" href="guides.php">Local guides</a></li>
                <li class="nav-item"><a class="nav-link <?= $activePage === 'gear' ? 'active' : '' ?>" href="gear-shop.php">Trek gear</a></li>
                <li class="nav-item"><a class="nav-link <?= $activePage === 'about' ? 'active' : '' ?>" href="about.php">Our story</a></li>
            </ul>
            <div class="nav-actions">
                <a class="nav-link utility-link" href="budget-calculator.php">Budget calculator</a>
                <?php if (!empty($currentUser['is_admin'])): ?>
                    <a class="nav-link utility-link" href="admin.php">Admin</a>
                <?php endif; ?>
                <?php if ($currentUser): ?>
                    <a class="nav-link utility-link" href="change-password.php">Change password</a>
                    <form method="post" action="logout.php" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button class="btn btn-outline-dark btn-sm rounded-pill px-3" type="submit">Log out</button>
                    </form>
                <?php else: ?>
                    <a class="nav-link utility-link" href="login.php">Log in</a>
                    <a class="btn btn-dark btn-sm rounded-pill px-3" href="register.php">Get started <i class="bi bi-arrow-up-right ms-1"></i></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<?php if ($flash): ?>
    <div class="container pt-3"><div class="alert alert-<?= e($flash['type'] ?? 'info') ?> alert-dismissible fade show mb-0" role="alert"><?= e($flash['message'] ?? '') ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div></div>
<?php endif; ?>
<main>