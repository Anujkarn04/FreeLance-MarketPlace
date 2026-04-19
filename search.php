<?php
// search.php — Dedicated Search Results Page
require_once 'config.php';

$q         = trim($_GET['q'] ?? '');
$pageTitle = $q ? "Search: " . e($q) : 'Search Services';

$services = [];
$users    = [];
$total    = 0;

if ($q) {
    $like = "%$q%";

    // Search services
    $ss = $conn->prepare("
        SELECT s.*, u.username, u.avatar, c.name AS cat_name,
               (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.service_id = s.id) AS avg_rating,
               (SELECT COUNT(*) FROM reviews r WHERE r.service_id = s.id) AS review_count
        FROM services s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN categories c ON s.category_id = c.id
        WHERE s.status = 'active' AND (s.title LIKE ? OR s.description LIKE ? OR c.name LIKE ?)
        ORDER BY s.created_at DESC LIMIT 12
    ");
    $ss->bind_param("sss", $like, $like, $like);
    $ss->execute();
    $services = $ss->get_result()->fetch_all(MYSQLI_ASSOC);

    // Search users/sellers
    $us = $conn->prepare("
        SELECT id, username, full_name, avatar, bio, skills, location
        FROM users
        WHERE username LIKE ? OR full_name LIKE ? OR skills LIKE ?
        LIMIT 6
    ");
    $us->bind_param("sss", $like, $like, $like);
    $us->execute();
    $users = $us->get_result()->fetch_all(MYSQLI_ASSOC);

    $total = count($services) + count($users);
}

include 'includes/header.php';
?>

<div class="page-hero">
    <div class="container">
        <h1>Search Results <?= $q ? 'for "' . e($q) . '"' : '' ?></h1>
        <p><?= $total ?> result<?= $total != 1 ? 's' : '' ?> found</p>
    </div>
</div>

<div class="container">

    <!-- Search bar -->
    <form action="search.php" method="GET" style="margin-bottom:2rem;max-width:600px;">
        <div style="display:flex;gap:.6rem;">
            <input type="text" name="q" class="form-control" value="<?= e($q) ?>"
                   placeholder="Search services, sellers, skills…" style="flex:1;border-radius:50px;">
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($q): ?><a href="search.php" class="btn btn-secondary">Clear</a><?php endif; ?>
        </div>
    </form>

    <?php if (!$q): ?>
        <div class="empty-state" style="padding:4rem;">
            <div class="icon">🔍</div>
            <h3>What are you looking for?</h3>
            <p>Type above to search for services and freelancers.</p>
        </div>

    <?php elseif ($total === 0): ?>
        <div class="empty-state" style="padding:4rem;">
            <div class="icon">😕</div>
            <h3>No results for "<?= e($q) ?>"</h3>
            <p>Try different keywords or browse all services.</p>
            <a href="services.php" class="btn btn-primary mt-2">Browse All Services</a>
        </div>

    <?php else: ?>

        <!-- Services results -->
        <?php if (!empty($services)): ?>
        <div class="section-header">
            <div>
                <h2 class="section-title">Services (<?= count($services) ?>)</h2>
            </div>
            <a href="services.php?q=<?= urlencode($q) ?>" class="btn btn-secondary btn-sm">View All →</a>
        </div>
        <div class="grid grid-3" style="margin-bottom:3rem;">
            <?php foreach ($services as $svc): ?>
                <a href="service_detail.php?id=<?= $svc['id'] ?>" class="card" style="text-decoration:none;color:inherit;">
                    <div class="card-img">
                        <?php if ($svc['image'] !== 'default_service.png'): ?>
                            <img src="<?= SITE_URL ?>/uploads/service_images/<?= e($svc['image']) ?>" alt="">
                        <?php else: ?><span>🖼️</span><?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="card-seller">
                            <img src="<?= SITE_URL ?>/uploads/avatars/<?= e($svc['avatar']) ?>"
                                 onerror="this.src='<?= SITE_URL ?>/uploads/avatars/default.png'" alt="">
                            <span><?= e($svc['username']) ?></span>
                            <?php if ($svc['cat_name']): ?>
                                <span class="tag tag-amber" style="margin-left:auto;font-size:.7rem;"><?= e($svc['cat_name']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="card-title"><?= e($svc['title']) ?></div>
                    </div>
                    <div class="card-footer">
                        <span class="card-price"><?= formatPrice($svc['price']) ?></span>
                        <span class="card-rating">
                            <?php if ($svc['review_count'] > 0): ?>
                                <span class="star">★</span> <?= $svc['avg_rating'] ?> (<?= $svc['review_count'] ?>)
                            <?php else: ?><span style="color:var(--gray-4);">New</span><?php endif; ?>
                        </span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Users / Sellers results -->
        <?php if (!empty($users)): ?>
        <div class="section-header">
            <div>
                <h2 class="section-title">Freelancers (<?= count($users) ?>)</h2>
            </div>
        </div>
        <div class="grid grid-3">
            <?php foreach ($users as $u): ?>
                <a href="profile.php?id=<?= $u['id'] ?>" class="card" style="text-decoration:none;color:inherit;">
                    <div class="card-body" style="text-align:center;padding:1.8rem;">
                        <img src="<?= SITE_URL ?>/uploads/avatars/<?= e($u['avatar']) ?>"
                             onerror="this.src='<?= SITE_URL ?>/uploads/avatars/default.png'"
                             style="width:72px;height:72px;border-radius:50%;object-fit:cover;border:3px solid var(--amber);margin:0 auto .8rem;">
                        <h3 style="font-size:1rem;"><?= e($u['full_name']) ?></h3>
                        <div style="font-size:.8rem;color:var(--gray-3);margin-bottom:.6rem;">@<?= e($u['username']) ?>
                            <?php if ($u['location']): ?> · <?= e($u['location']) ?><?php endif; ?>
                        </div>
                        <?php if ($u['skills']): ?>
                            <div style="display:flex;flex-wrap:wrap;gap:.3rem;justify-content:center;">
                                <?php foreach (array_slice(explode(',', $u['skills']), 0, 3) as $skill): ?>
                                    <span class="tag tag-amber" style="font-size:.7rem;"><?= e(trim($skill)) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer" style="justify-content:center;">
                        <span class="btn btn-secondary btn-sm">View Profile →</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
