<?php // includes/footer.php — Shared footer ?>
</main><!-- end .main-content -->

<footer class="site-footer">
    <div class="container footer-inner">
        <div class="footer-brand">
            <span class="logo">⚡FreelanceHub</span>
            <p>The marketplace for college projects and beyond.<br>Connect, create, and collaborate.</p>
        </div>

        <div class="footer-links">
            <div>
                <h4>Explore</h4>
                <a href="<?= SITE_URL ?>/services.php">All Services</a>
                <a href="<?= SITE_URL ?>/services.php?cat=1">Web Development</a>
                <a href="<?= SITE_URL ?>/services.php?cat=2">Graphic Design</a>
                <a href="<?= SITE_URL ?>/services.php?cat=3">Writing</a>
            </div>
            <div>
                <h4>Account</h4>
                <a href="<?= SITE_URL ?>/register.php">Register</a>
                <a href="<?= SITE_URL ?>/login.php">Login</a>
                <a href="<?= SITE_URL ?>/dashboard.php">Dashboard</a>
                <a href="<?= SITE_URL ?>/create_service.php">Sell a Service</a>
            </div>
            <div>
                <h4>Project Info</h4>
                <p style="color:#aaa;font-size:.85rem;">Built with PHP, MySQL,<br>HTML,
                 CSS & JavaScript.<br>College Web Technologies Project.</p>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <p>© <?= date('Y') ?> <?= SITE_NAME ?>. Built for educational purposes.</p>
    </div>
</footer>

<script src="<?= SITE_URL ?>/js/main.js"></script>
<?= isset($extraScripts) ? $extraScripts : '' ?>
</body>
</html>
