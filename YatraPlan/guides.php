<?php
require_once __DIR__ . '/includes/guides.php';
$guides = get_guides();
$pageTitle = 'Meet local trek guides';
$activePage = 'guides';
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="page-hero guides-hero"><div class="container"><span class="section-kicker">Good company makes a great journey</span><h1>Meet the people<br>who know <em>the way.</em></h1><p>Browse guide profiles, compare experience, and tell us who you’d like to meet before your trek.</p></div></section>
<section class="section-space"><div class="container">
    <div class="guide-notice"><i class="bi bi-info-circle"></i><p><strong>Sample profiles:</strong> These profiles and masked phone numbers are not verified or bookable. Confirm details and obtain consent before publishing or arranging an introduction.</p></div>
    <div class="d-flex justify-content-between align-items-end mt-5 mb-3"><div><span class="section-kicker">A little local know-how</span><h2 class="h-section">Meet your future <em>trail buddy.</em></h2></div><span class="saved-count"><?= count($guides) ?> sample profiles</span></div>
    <div class="row g-4 mt-2">
        <?php foreach ($guides as $slug => $guide): ?>
            <div class="col-md-6 col-lg-3"><article class="guide-card"><a class="guide-photo" href="guide-profile.php?slug=<?= e($slug) ?>" style="background-image:url('<?= e($guide['image']) ?>')" aria-label="View <?= e($guide['name']) ?>'s profile"></a><div class="guide-card-body"><div class="guide-rating"><i class="bi bi-star-fill"></i> <?= e((string) $guide['rating']) ?> <span>· <?= (int) $guide['experience'] ?> years’ experience</span></div><h3><?= e($guide['name']) ?></h3><p class="guide-home"><i class="bi bi-geo-alt"></i> <?= e($guide['home']) ?></p><div class="guide-specialties"><?php foreach (array_slice($guide['specialties'], 0, 2) as $specialty): ?><span><?= e($specialty) ?></span><?php endforeach; ?></div><div class="guide-card-foot"><span>From <strong>$<?= number_format((int) $guide['daily_rate']) ?>/day</strong><small class="price-npr"><?= e(format_npr((float) $guide['daily_rate'] * YATRAPLAN_NPR_PER_USD)) ?></small></span><a href="guide-profile.php?slug=<?= e($slug) ?>" class="guide-open" aria-label="View <?= e($guide['name']) ?>'s profile"><i class="bi bi-arrow-up-right"></i></a></div><a href="guide-profile.php?slug=<?= e($slug) ?>" class="btn btn-outline-dark rounded-pill w-100 mt-3">View profile</a></div></article></div>
        <?php endforeach; ?>
    </div>
</div></section>
<section class="small-cta"><div class="container"><div><span class="section-kicker">Not sure who to choose?</span><h2>Tell us about your <em>route.</em></h2></div><a href="contact.php" class="btn btn-light rounded-pill px-4 py-3">Ask for help <i class="bi bi-arrow-up-right ms-2"></i></a></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
