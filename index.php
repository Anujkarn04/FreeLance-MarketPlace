<?php
// index.php — Homepage
require_once 'config.php';
$pageTitle = 'Home';

// Fetch featured services
$featuredRes = $conn->query("
    SELECT s.*, u.username, u.avatar, u.full_name, c.name AS cat_name,
           (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.service_id = s.id) AS avg_rating,
           (SELECT COUNT(*) FROM reviews r WHERE r.service_id = s.id) AS review_count
    FROM services s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN categories c ON s.category_id = c.id
    WHERE s.status = 'active'
    ORDER BY s.created_at DESC
    LIMIT 6
");

// Fetch categories
$catsRes = $conn->query("SELECT * FROM categories LIMIT 8");

// Stats
$totalServices = $conn->query("SELECT COUNT(*) as c FROM services WHERE status='active'")->fetch_assoc()['c'];
$totalUsers    = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$totalOrders   = $conn->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];

include 'includes/header.php';
?>

<!-- ======= HERO ======= -->
<section class="hero">
    <div class="container">
        <div class="hero-label">✨ The Freelance Marketplace</div>
        <h1>Find Expert <span>Freelancers</span><br>for Every Project</h1>
        <p>Connect with talented professionals offering services in web development, design, writing, marketing 
            and more.</p>
        <div class="hero-cta">
            <a href="services.php" class="btn btn-primary btn-lg">Browse Services</a>
            <?php if (!isLoggedIn()): ?>
                <a href="register.php" class="btn btn-outline btn-lg">Start Selling →</a>
            <?php else: ?>
                <a href="create_service.php" class="btn btn-outline btn-lg">+ Post a Service</a>
            <?php endif; ?>
        </div>
        <div class="hero-stats">
            <div class="hero-stat"><h3><?= number_format($totalServices) ?>+</h3><p>Active Services</p></div>
            <div class="hero-stat"><h3><?= number_format($totalUsers) ?>+</h3><p>Freelancers</p></div>
            <div class="hero-stat"><h3>100%</h3><p>Secure Platform</p></div>
        </div>
    </div>
</section>

<!-- ======= CATEGORIES ======= -->
<section class="section" style="padding-top:0;">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">Browse Categories</h2>
                <p class="section-sub">Find services in any field</p>
            </div>
        </div>
        <div class="category-grid">
            <?php while ($cat = $catsRes->fetch_assoc()): ?>
                <a href="services.php?cat=<?= $cat['id'] ?>" class="cat-pill">
                    <?= $cat['icon'] ?> <?= e($cat['name']) ?>
                </a>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- ======= FEATURED SERVICES ======= -->
<section class="section" style="padding-top:0;">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">Featured Services</h2>
                <p class="section-sub">Hand-picked top services</p>
            </div>
            <a href="services.php" class="btn btn-outline btn-sm">View All →</a>
        </div>

        <?php if ($featuredRes->num_rows === 0): ?>
            <div class="empty-state">
                <div class="icon">🛒</div>
                <h3>No services yet</h3>
                <p>Be the first to post a service!</p>
                <a href="create_service.php" class="btn btn-primary mt-2">Post a Service</a>
            </div>
        <?php else: ?>
        <div class="grid grid-3">
            <?php while ($svc = $featuredRes->fetch_assoc()): ?>
            <a href="service_detail.php?id=<?= $svc['id'] ?>" class="card" style="text-decoration:none;color:inherit;">
                <div class="card-img">
                    <?php if ($svc['image'] !== 'default_service.png'): ?>
                        <img src="<?= SITE_URL ?>/uploads/service_images/<?= e($svc['image']) ?>" alt="<?= e($svc['title']) ?>">
                    <?php else: ?>
                        <span>🖼️</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="card-seller">
                        <img src="<?= SITE_URL ?>/uploads/avatars/<?= e($svc['avatar']) ?>"
                             onerror="this.src='<?= SITE_URL ?>/uploads/avatars/default.png'"
                             alt="seller">
                        <span><?= e($svc['username']) ?></span>
                        <?php if ($svc['cat_name']): ?>
                            <span class="tag tag-amber" style="margin-left:auto;font-size:.7rem;"><?= e($svc['cat_name']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="card-title"><?= e($svc['title']) ?></div>
                </div>
                <div class="card-footer">
                    <div>
                        <div class="card-price">
                            <?= formatPrice($svc['price']) ?>
                            <small>Starting at</small>
                        </div>
                    </div>
                    <div class="card-rating">
                        <?php if ($svc['review_count'] > 0): ?>
                            <span class="star">★</span> <?= $svc['avg_rating'] ?>
                            <span style="color:var(--gray-4);">(<?= $svc['review_count'] ?>)</span>
                        <?php else: ?>
                            <span style="color:var(--gray-4);">No reviews</span>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ======= HOW IT WORKS ======= -->
<section class="section" style="background:var(--navy-2);border-top:1px solid var(--navy-4);border-bottom:1px solid var(--navy-4);">
    <div class="container text-center">
        <h2 style="margin-bottom:.5rem;">How FreelanceHub Works</h2>
        <p style="margin-bottom:3rem;">Three simple steps to get your project done</p>
        <div class="grid grid-3">
            <div style="padding:1.5rem;">
                <div style="font-size:3rem;margin-bottom:1rem;">🔍</div>
                <h3>1. Find a Service</h3>
                <p>Browse hundreds of services across all categories. Use search and filters to find the perfect match.</p>
            </div>
            <div style="padding:1.5rem;">
                <div style="font-size:3rem;margin-bottom:1rem;">💬</div>
                <h3>2. Contact the Seller</h3>
                <p>Message the freelancer directly. Discuss requirements, timelines and get a custom offer.</p>
            </div>
            <div style="padding:1.5rem;">
                <div style="font-size:3rem;margin-bottom:1rem;">✅</div>
                <h3>3. Get it Done</h3>
                <p>Work with your freelancer, review the deliverables and leave a review when complete.</p>
            </div>
        </div>
    </div>
</section>

<!-- ======= CTA BANNER ======= -->
<?php if (!isLoggedIn()): ?>
<section class="section text-center">
    <div class="container">
        <h2>Ready to start?</h2>
        <p style="margin:.8rem 0 2rem;">Join thousands of freelancers and clients on FreelanceHub today.</p>
        <a href="register.php" class="btn btn-primary btn-lg">Create Free Account</a>
    </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
