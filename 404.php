<?php
// 404.php — Page Not Found
require_once 'config.php';
$pageTitle = '404 - Page Not Found';
http_response_code(404);
include 'includes/header.php';
?>

<div style="min-height:60vh;display:flex;align-items:center;justify-content:center;text-align:center;padding:3rem;">
    <div>
        <div style="font-size:6rem;margin-bottom:1rem;opacity:.6;">⚡</div>
        <h1 style="font-size:6rem;color:var(--amber);line-height:1;margin-bottom:.5rem;">404</h1>
        <h2 style="margin-bottom:1rem;">Page Not Found</h2>
        <p style="max-width:400px;margin:0 auto 2rem;">The page you're looking for doesn't exist or has been moved.</p>
        <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
            <a href="index.php"    class="btn btn-primary">🏠 Go Home</a>
            <a href="services.php" class="btn btn-outline">Browse Services</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
