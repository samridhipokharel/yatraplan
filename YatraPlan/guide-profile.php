<?php
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/guides.php';
$slug = (string) ($_GET['slug'] ?? '');
$guides = get_guides();
$destinations = get_destinations();
if (!isset($guides[$slug])) {
    http_response_code(404);
    $pageTitle = 'Guide profile not found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section-space container text-center"><h1>We can’t find that guide profile.</h1><p>Browse the guide directory to meet the sample profiles.</p><a href="guides.php" class="btn btn-primary rounded-pill">Browse local guides</a></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$guide = $guides[$slug];
$pageTitle = $guide['name'];
$activePage = 'guides';
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="guide-profile-hero"><div class="container"><a href="guides.php" class="back-link dark-link"><i class="bi bi-arrow-left"></i> All guides</a><div class="guide-profile-head"><div class="guide-profile-photo" style="background-image:url('<?= e($guide['image']) ?>')"></div><div><span class="section-kicker">Sample guide profile</span><h1><?= e($guide['name']) ?></h1><p><i class="bi bi-geo-alt"></i> <?= e($guide['home']) ?> <span>·</span> <?= (int) $guide['experience'] ?> years on the trail</p><div class="guide-rating"><i class="bi bi-star-fill"></i> <?= e((string) $guide['rating']) ?> <span>sample project rating</span></div></div></div></div></section>
<section class="section-space"><div class="container"><div class="row g-5"><div class="col-lg-7"><span class="section-kicker">A little about this guide</span><h2 class="detail-heading"><?= e($guide['bio']) ?></h2><blockquote class="guide-quote">“<?= e($guide['quote']) ?>”</blockquote><h3 class="mt-5 mb-3">Local experience</h3><div class="tag-list"><?php foreach ($guide['specialties'] as $specialty): ?><span><?= e($specialty) ?></span><?php endforeach; ?></div><h3 class="mt-5 mb-3">Languages</h3><div class="tag-list"><?php foreach ($guide['languages'] as $language): ?><span><?= e($language) ?></span><?php endforeach; ?></div><h3 class="mt-5 mb-3">Places they know</h3><div class="guide-destination-list"><?php foreach ($guide['destinations'] as $placeSlug): ?><?php if (isset($destinations[$placeSlug])): ?><a href="destination-details.php?slug=<?= e($placeSlug) ?>"><?= e($destinations[$placeSlug]['name']) ?><i class="bi bi-arrow-up-right"></i></a><?php endif; ?><?php endforeach; ?></div></div>
<div class="col-lg-5"><aside class="guide-hire-card"><span class="section-kicker">Plan an introduction</span><div class="guide-rate">$<?= number_format((int) $guide['daily_rate']) ?><span> / day, sample rate</span></div><div class="detail-price-npr"><?= e(format_npr((float) $guide['daily_rate'] * YATRAPLAN_NPR_PER_USD)) ?> <span>at the sample planning rate</span></div><div class="guide-contact-row"><i class="bi bi-telephone"></i><div><span>Guide contact (placeholder)</span><strong><?= e($guide['contact_number']) ?></strong></div></div><p>This masked number is not callable. Request a real, verified contact through YatraPlan after the guide confirms availability.</p><a href="contact.php?guide=<?= e($slug) ?>" class="btn btn-primary rounded-pill w-100 py-3">Request to hire this guide <i class="bi bi-arrow-up-right ms-2"></i></a><div class="booking-note mt-3"><i class="bi bi-shield-check"></i> A request is not a confirmed booking. Agree on permits, insurance, services, and fees directly before travel.</div></aside></div></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
