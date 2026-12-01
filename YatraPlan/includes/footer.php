</main>
<footer class="site-footer">
    <div class="container">
        <div class="row gy-4 pb-5">
            <div class="col-lg-5">
                <a class="navbar-brand brand-mark text-white" href="index.php"><span class="brand-icon"><i class="bi bi-compass-fill"></i></span>Yatra<span>Plan</span></a>
                <p class="footer-copy mt-3">Discover hidden places. Experience Nepal. Plan your adventure with a little more wonder and a lot more intention.</p>
            </div>
            <div class="col-6 col-lg-2 offset-lg-1"><h3 class="footer-title">Explore</h3><a href="destinations.php">Destinations</a><a href="trip-planner.php">Trip planner</a><a href="route-planner.php">Explore map</a><a href="guides.php">Local guides</a><a href="gear-shop.php">Trek gear</a></div>
            <div class="col-6 col-lg-2"><h3 class="footer-title">YatraPlan</h3><a href="about.php">Our story</a><a href="contact.php">Contact us</a><a href="budget-calculator.php">Budget calculator</a></div>
            <div class="col-lg-2"><h3 class="footer-title">Follow the trail</h3><div class="social-links"><a href="https://instagram.com" aria-label="Instagram"><i class="bi bi-instagram"></i></a><a href="https://facebook.com" aria-label="Facebook"><i class="bi bi-facebook"></i></a><a href="https://youtube.com" aria-label="YouTube"><i class="bi bi-youtube"></i></a></div></div>
        </div>
        <div class="footer-bottom"><span>© <?= date('Y') ?> YatraPlan. Made for the love of Nepal.</span><span>Travel thoughtfully. Leave no trace.</span></div>
    </div>
</footer>
<?php if ($useLeaflet): ?><script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
</body>
</html>