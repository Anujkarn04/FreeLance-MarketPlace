<?php
// about.php — About page
require_once 'config.php';
$pageTitle = 'About FreelanceHub';

$totalServices = $conn->query("SELECT COUNT(*) c FROM services WHERE status='active'")->fetch_assoc()['c'];
$totalUsers    = $conn->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c'];

include 'includes/header.php';
?>

<div class="page-hero" style="text-align:center;">
    <div class="container">
        <div class="hero-label">🎓 College Web Project</div>
        <h1>About <span style="color:var(--amber);">FreelanceHub</span></h1>
        <p>A fully functional freelance marketplace built with Core PHP, MySQL, HTML, CSS & JavaScript.</p>
    </div>
</div>

<div class="container" style="max-width:900px;">

    <!-- Project info -->
    <div class="card" style="margin-bottom:2rem;padding:2rem;">
        <h2 style="margin-bottom:1rem;">📘 Project Overview</h2>
        <p style="margin-bottom:1rem;">
            FreelanceHub is a mini Fiverr-style marketplace built as a college Web Technologies project.
            It demonstrates a full-stack PHP/MySQL web application with user authentication, CRUD operations,
            file uploads, messaging, and a clean responsive UI.
        </p>
        <p>
            This project covers all core web development concepts including sessions, prepared statements
            for SQL injection prevention, password hashing, form validation (server-side &amp; client-side),
            RESTful-style URLs, and responsive CSS design.
        </p>
    </div>

    <!-- Tech stack -->
    <div class="card" style="margin-bottom:2rem;padding:2rem;">
        <h2 style="margin-bottom:1.2rem;">🛠️ Technology Stack</h2>
        <div class="grid grid-2">
            <div>
                <h4 style="margin-bottom:.8rem;color:var(--amber);">Backend</h4>
                <ul style="list-style:none;display:flex;flex-direction:column;gap:.5rem;color:var(--gray-2);">
                    <li>⚙️ PHP 8+ (Core PHP, no frameworks)</li>
                    <li>🗄️ MySQL 8+ with MySQLi extension</li>
                    <li>🔐 PHP Sessions for authentication</li>
                    <li>🛡️ Prepared Statements (SQL injection prevention)</li>
                    <li>🔒 password_hash() / password_verify()</li>
                </ul>
            </div>
            <div>
                <h4 style="margin-bottom:.8rem;color:var(--amber);">Frontend</h4>
                <ul style="list-style:none;display:flex;flex-direction:column;gap:.5rem;color:var(--gray-2);">
                    <li>🌐 HTML5 (semantic markup)</li>
                    <li>🎨 CSS3 (Flexbox, Grid, Variables, Animations)</li>
                    <li>⚡ Vanilla JavaScript (ES6+)</li>
                    <li>📱 Responsive design (mobile-first)</li>
                    <li>🔤 Google Fonts (Syne + Inter)</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Features -->
    <div class="card" style="margin-bottom:2rem;padding:2rem;">
        <h2 style="margin-bottom:1.2rem;">✅ Features Implemented</h2>
        <div class="grid grid-2">
            <div>
                <h4 style="margin-bottom:.8rem;">Pages (12 total)</h4>
                <ul style="list-style:none;color:var(--gray-2);display:flex;flex-direction:column;gap:.4rem;
                font-size:.9rem;">
                    <li>✅ index.php — Homepage</li>
                    <li>✅ register.php — User registration</li>
                    <li>✅ login.php — User login</li>
                    <li>✅ logout.php — Session destroy</li>
                    <li>✅ dashboard.php — User dashboard</li>
                    <li>✅ services.php — Browse services</li>
                    <li>✅ service_detail.php — Service view</li>
                    <li>✅ create_service.php — Create service</li>
                    <li>✅ edit_service.php — Edit service</li>
                    <li>✅ my_services.php — Manage services</li>
                    <li>✅ messages.php — Messaging inbox</li>
                    <li>✅ profile.php — View &amp; edit profile</li>
                    <li>✅ search.php — Search results</li>
                    <li>✅ about.php — This page</li>
                </ul>
            </div>
            <div>
                <h4 style="margin-bottom:.8rem;">Core Features</h4>
                <ul style="list-style:none;color:var(--gray-2);display:flex;flex-direction:column;gap:.4rem;
                font-size:.9rem;">
                    <li>✅ User registration &amp; login</li>
                    <li>✅ Session-based authentication</li>
                    <li>✅ CRUD for services</li>
                    <li>✅ File upload (avatar + service images)</li>
                    <li>✅ Messaging system</li>
                    <li>✅ Review &amp; rating system</li>
                    <li>✅ Search functionality</li>
                    <li>✅ Category filtering</li>
                    <li>✅ Pagination</li>
                    <li>✅ JS form validation</li>
                    <li>✅ Flash messages</li>
                    <li>✅ Responsive mobile design</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid" style="margin-bottom:2rem;">
        <div class="stat-card"><h3><?= $totalServices ?>+</h3><p>Active Services</p></div>
        <div class="stat-card"><h3><?= $totalUsers ?>+</h3><p>Users</p></div>
        <div class="stat-card"><h3>5</h3><p>DB Tables</p></div>
        <div class="stat-card"><h3>14</h3><p>PHP Pages</p></div>
    </div>

    <div class="text-center" style="padding:2rem 0;">
        <a href="services.php"   class="btn btn-primary btn-lg" style="margin-right:1rem;">Browse Services</a>
        <a href="register.php"   class="btn btn-outline btn-lg">Get Started Free</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
