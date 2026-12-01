<?php
require_once __DIR__ . '/includes/data.php';
$destinations = get_destinations();
$pageTitle = 'Explore Nepal, Plan Your Journey';
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="hero-section">
    <div class="hero-image" role="img" aria-label="Snow-covered Himalayan peaks in Nepal" style="background-image:url('https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=2200&q=90')"></div>
    <div class="hero-shade"></div>
    <div class="container hero-content">
        <div class="hero-eyebrow"><span class="eyebrow-line"></span> A little closer to extraordinary</div>
        <h1>Some journeys<br>stay with you <em>forever.</em></h1>
        <p>Find your kind of Nepal — from Himalayan trails to slow mornings beside the lake.</p>
        <a href="destinations.php" class="btn btn-light btn-lg rounded-pill hero-cta">Find your next journey <i class="bi bi-arrow-up-right ms-2"></i></a>
        <div class="hero-caption"><i class="bi bi-geo-alt-fill"></i> Khumbu Valley, Nepal <span>·</span> 5,364 m above the ordinary</div>
    </div>
    <div class="hero-scroll"><span>Scroll to discover</span><i class="bi bi-arrow-down"></i></div>
</section>
<section class="search-panel-wrap">
    <div class="container">
        <form action="destinations.php" method="get" class="search-panel">
            <label class="search-field"><span><i class="bi bi-compass"></i> I want to explore</span><select name="category" aria-label="Choose an experience"><option value="">Any experience</option><option>Trekking</option><option>Culture</option><option>Wildlife</option><option>City &amp; Nature</option><option>Nature</option></select></label>
            <label class="search-field"><span><i class="bi bi-calendar3"></i> I have around</span><select name="days" aria-label="Choose trip duration"><option value="">Any duration</option><option value="3">A long weekend</option><option value="7">About a week</option><option value="14">Two weeks</option></select></label>
            <button type="submit" class="btn btn-primary search-button"><i class="bi bi-search me-2"></i>Find a trip</button>
        </form>
    </div>
</section>
<section class="trail-pals-section">
    <div class="container">
        <div class="trail-pals-card">
            <div class="trail-pals-copy">
                <span class="section-kicker">Better together</span>
                <h2>Every trail’s better<br>with a <em>trail buddy.</em></h2>
                <p>Pack a little curiosity, take the scenic route, and enjoy the company along the way.</p>
                <a href="destinations.php?category=Trekking" class="text-link">Find a trail to share <i class="bi bi-arrow-up-right"></i></a>
            </div>
            <div class="trail-pals-scene">
                <svg class="trail-pals-art" viewBox="0 0 800 330" role="img" aria-labelledby="trail-pals-title trail-pals-desc">
                    <title id="trail-pals-title">Two friends walking together on a Himalayan trail</title>
                    <desc id="trail-pals-desc">An animated illustration of two hikers in colorful trekking clothes, backpacks, hats, and hiking poles, walking across a mountain path.</desc>
                    <path class="scene-sky" d="M0 0h800v330H0z"/>
                    <circle class="scene-sun" cx="650" cy="72" r="32"/>
                    <g class="scene-cloud cloud-one"><path d="M75 76c0-12 10-22 23-22 7-15 30-17 39-2 17-3 29 9 29 23H75z"/></g>
                    <g class="scene-cloud cloud-two"><path d="M520 116c0-9 8-17 18-17 6-12 24-13 31-2 13-2 22 7 22 19h-71z"/></g>
                    <path class="mountain-back" d="m0 226 117-104 68 59 117-132 88 102 74-58 121 130 86-73 129 83v97H0z"/>
                    <path class="mountain-snow" d="m302 149 40-100 49 67-28-12-19 18-16-13z"/>
                    <path class="mountain-front" d="m0 242 115-75 81 52 102-88 88 77 103-68 92 72 92-58 127 89v87H0z"/>
                    <path class="hill-ground" d="M0 258c145-30 215 27 345-2 145-33 242 17 455-12v86H0z"/>
                    <path class="trail-bed" d="M0 302c143-40 226-28 347-22 135 7 247-25 453-42v92H0z"/>
                    <path class="walking-trail" d="M20 314c146-41 225-27 352-31 137-4 254-30 416-59"/>
                    <g class="hiker-pair">
                        <g class="walker walker-one" transform="translate(282 90)">
                            <g class="walker-bob">
                                <path class="walker-backpack pack-one" d="M-25 71q-10 4-9 17l3 30q2 8 12 7l13-3V70z"/>
                                <path class="walker-body body-one" d="M-13 66q13-8 26 0l11 42-9 7h-31l-9-8z"/>
                                <path class="walker-strap" d="m-11 68 12 39"/>
                                <circle class="walker-face" cx="1" cy="39" r="15"/>
                                <path class="walker-hair" d="M-14 37q2-18 17-18t15 19l-7-6-16 1z"/>
                                <path class="walker-hat hat-one" d="M-19 27q20-10 39 1l-3 5q-17-5-34 1z"/>
                                <path class="walker-collar" d="m-7 64 8 12 8-13"/>
                            </g>
                            <g class="walker-arm arm-one"><path d="M-13 72-29 91-25 107"/></g>
                            <g class="walker-arm arm-two"><path d="M13 72 27 91 34 104"/></g>
                            <g class="walker-leg leg-one"><path d="m-7 111-8 21 5 19"/></g>
                            <g class="walker-leg leg-two"><path d="m8 111 9 20-5 20"/></g>
                            <path class="walker-boot" d="m-12 150-3 5-12 3 2 5h20l3-6zm23 0 1 5 11 4-1 4H4l-3-7z"/>
                            <path class="trek-pole pole-one" d="m-25 105-13 58"/>
                            <path class="trek-pole pole-two" d="m34 103 13 60"/>
                        </g>
                        <g class="walker walker-two" transform="translate(426 99)">
                            <g class="walker-bob">
                                <path class="walker-backpack pack-two" d="M-26 70q-10 4-9 17l3 30q2 8 12 7l13-3V69z"/>
                                <path class="walker-body body-two" d="M-13 65q13-8 26 0l11 43-9 7h-31l-9-8z"/>
                                <path class="walker-strap" d="m-11 67 12 40"/>
                                <circle class="walker-face" cx="1" cy="38" r="15"/>
                                <path class="walker-hair" d="M-14 36q2-17 17-17t15 19l-7-6-16 1z"/>
                                <path class="walker-hat hat-two" d="M-19 26q20-10 39 1l-3 5q-17-5-34 1z"/>
                                <path class="walker-collar" d="m-7 63 8 12 8-13"/>
                            </g>
                            <g class="walker-arm arm-one"><path d="M-13 71-29 90-25 106"/></g>
                            <g class="walker-arm arm-two"><path d="M13 71 27 90 34 103"/></g>
                            <g class="walker-leg leg-one"><path d="m-7 110-8 21 5 19"/></g>
                            <g class="walker-leg leg-two"><path d="m8 110 9 20-5 20"/></g>
                            <path class="walker-boot" d="m-12 149-3 5-12 3 2 5h20l3-6zm23 0 1 5 11 4-1 4H4l-3-7z"/>
                            <path class="trek-pole pole-one" d="m-25 104-13 58"/>
                            <path class="trek-pole pole-two" d="m34 102 13 60"/>
                        </g>
                    </g>
                    <g class="scene-pine pine-one"><path d="m74 263 18-43 18 43H99v24h-14v-24z"/></g>
                    <g class="scene-pine pine-two"><path d="m690 271 14-34 14 34h-9v21h-11v-21z"/></g>
                </svg>
                <span class="scene-caption"><i class="bi bi-signpost-2"></i> Take the long way. Together.</span>
            </div>
        </div>
    </div>
</section>
<section class="section-space">
    <div class="container">
        <div class="section-heading d-flex justify-content-between align-items-end gap-3">
            <div><span class="section-kicker">A country of many worlds</span><h2>Where will Nepal <em>take you?</em></h2><p>Big mountain dreams, little alleyway discoveries, and everything in between. NPR prices are approximate; adjust the reference rate in the budget calculator.</p></div>
            <a href="destinations.php" class="text-link d-none d-md-inline-flex">See all destinations <i class="bi bi-arrow-up-right"></i></a>
        </div>
        <div class="row g-4 mt-2">
            <?php foreach (array_slice($destinations, 0, 3, true) as $slug => $place): ?>
                <div class="col-md-6 col-lg-4">
                    <a class="destination-card" href="destination-details.php?slug=<?= e($slug) ?>">
                        <div class="destination-image" style="background-image:url('<?= e($place['image']) ?>')"><span class="image-label"><?= e($place['category']) ?></span><span class="favorite-mark"><i class="bi bi-heart"></i></span></div>
                        <div class="destination-card-body"><div class="card-title-row"><h3><?= e($place['name']) ?></h3><span class="rating"><i class="bi bi-star-fill"></i> <?= e((string) $place['rating']) ?></span></div><p><i class="bi bi-geo-alt"></i> <?= e($place['region']) ?></p><div class="card-meta"><span><i class="bi bi-clock"></i> <?= (int) $place['days'] ?> days</span><span>From <strong>$<?= number_format((int) $place['price']) ?></strong><small class="price-npr"><?= e(format_npr((float) $place['price'] * YATRAPLAN_NPR_PER_USD)) ?></small></span></div></div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<section class="story-band">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6"><div class="story-photo" style="background-image:url('https://images.unsplash.com/photo-1544735716-392fe2489ffa?auto=format&fit=crop&w=1200&q=85')"><span class="photo-note"><i class="bi bi-sunrise"></i> The first light feels different here.</span></div></div>
            <div class="col-lg-5 offset-lg-1"><span class="section-kicker">More than a place on the map</span><h2>Made for the way<br><em>you want to feel.</em></h2><p class="story-copy">A good trip isn't a checklist. It's a trail that fits your pace, a town that surprises you, and the people you meet along the way. YatraPlan helps you shape a Nepal journey that feels like yours.</p><a href="trip-planner.php" class="btn btn-primary rounded-pill px-4 py-3">Build your trip <i class="bi bi-arrow-up-right ms-2"></i></a></div>
        </div>
    </div>
</section>
<section class="section-space">
    <div class="container">
        <div class="section-heading text-center mx-auto"><span class="section-kicker">A few good ways to begin</span><h2>Your Nepal, your <em>own way.</em></h2><p>Whether you have a clear plan or just a daydream, there’s a good next step.</p></div>
        <div class="row g-4 mt-3">
            <div class="col-md-6 col-lg-3"><a class="feature-card" href="trip-planner.php"><span class="feature-icon"><i class="bi bi-signpost-split"></i></span><h3>Make it yours</h3><p>Tell us what you love. Get a few thoughtful ideas for your time in Nepal.</p><span class="feature-arrow"><i class="bi bi-arrow-up-right"></i></span></a></div>
            <div class="col-md-6 col-lg-3"><a class="feature-card" href="budget-calculator.php"><span class="feature-icon"><i class="bi bi-wallet2"></i></span><h3>Know your numbers</h3><p>Get a simple starting estimate in dollars and Nepalese rupees.</p><span class="feature-arrow"><i class="bi bi-arrow-up-right"></i></span></a></div>
            <div class="col-md-6 col-lg-3"><a class="feature-card" href="route-planner.php"><span class="feature-icon"><i class="bi bi-map"></i></span><h3>See the way there</h3><p>Get a sense of the landscape and distance between Nepal’s favorite places.</p><span class="feature-arrow"><i class="bi bi-arrow-up-right"></i></span></a></div>
            <div class="col-md-6 col-lg-3"><a class="feature-card" href="guides.php"><span class="feature-icon"><i class="bi bi-person-walking"></i></span><h3>Meet your guide</h3><p>Find a trail companion who knows the local paths, culture, and mountain pace.</p><span class="feature-arrow"><i class="bi bi-arrow-up-right"></i></span></a></div>
        </div>
    </div>
</section>
<section class="newsletter-band"><div class="container"><div class="newsletter-inner"><div><span class="section-kicker text-white-50">A little inspiration for the road</span><h2>Keep a little Nepal <em>in your inbox.</em></h2><p>Stories, seasonal ideas, and gentle reminders to take the scenic route.</p></div><a href="contact.php" class="btn btn-light rounded-pill px-4 py-3">Get in touch <i class="bi bi-arrow-up-right ms-2"></i></a></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>