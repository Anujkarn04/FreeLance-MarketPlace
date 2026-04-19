<?php
// my_services.php — Manage My Services
require_once 'config.php';
requireLogin();

$pageTitle = 'My Services';

// Fetch all services for this user
$stmt = $conn->prepare("
    SELECT s.*, c.name AS cat_name,
           (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.service_id = s.id) AS avg_rating,
           (SELECT COUNT(*) FROM reviews r WHERE r.service_id = s.id) AS review_count
    FROM services s
    LEFT JOIN categories c ON s.category_id = c.id
    WHERE s.user_id = ?
    ORDER BY s.created_at DESC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$services = $stmt->get_result();

include 'includes/header.php';
?>

<div class="page-hero">
    <div class="container">
        <div class="breadcrumb">
            <a href="dashboard.php">Dashboard</a>
            <span class="breadcrumb-sep">›</span>
            <span>My Services</span>
        </div>
        <h1>My Services</h1>
        <p>Manage all your posted services</p>
    </div>
</div>

<div class="container">
    <?php showFlash('my_services'); ?>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
        <h2 style="font-size:1.2rem;"><?= $services->num_rows ?> service<?= $services->num_rows != 1 ? 's' : '' ?> posted</h2>
        <a href="create_service.php" class="btn btn-primary">+ Post New Service</a>
    </div>

    <?php if ($services->num_rows === 0): ?>
        <div class="empty-state" style="padding:5rem 2rem;">
            <div class="icon">🛠️</div>
            <h3>You haven't posted any services yet</h3>
            <p>Start selling by posting your first service. It only takes a few minutes!</p>
            <a href="create_service.php" class="btn btn-primary mt-2">Post Your First Service</a>
        </div>
    <?php else: ?>
        <div class="grid grid-3">
            <?php while ($svc = $services->fetch_assoc()): ?>
                <div class="card">
                    <a href="service_detail.php?id=<?= $svc['id'] ?>">
                        <div class="card-img">
                            <?php if ($svc['image'] !== 'default_service.png'): ?>
                                <img src="<?= SITE_URL ?>/uploads/service_images/<?= e($svc['image']) ?>" alt="">
                            <?php else: ?>
                                <span>🖼️</span>
                            <?php endif; ?>
                        </div>
                    </a>
                    <div class="card-body">
                        <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.6rem;">
                            <span class="tag <?= $svc['status'] === 'active' ? 'tag-green' : 'tag-red' ?>">
                                <?= ucfirst($svc['status']) ?>
                            </span>
                            <?php if ($svc['cat_name']): ?>
                                <span class="tag tag-amber" style="font-size:.7rem;"><?= e($svc['cat_name']) ?></span>
                            <?php endif; ?>
                        </div>
                        <a href="service_detail.php?id=<?= $svc['id'] ?>" class="card-title" style="display:block;color:var(--white);text-decoration:none;">
                            <?= e($svc['title']) ?>
                        </a>
                        <div style="font-size:.8rem;color:var(--gray-3);margin-top:.5rem;">
                            📅 <?= timeAgo($svc['created_at']) ?>
                            &nbsp;·&nbsp; 👁 <?= $svc['views'] ?> views
                            <?php if ($svc['review_count'] > 0): ?>
                                &nbsp;·&nbsp; ⭐ <?= $svc['avg_rating'] ?> (<?= $svc['review_count'] ?>)
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-footer">
                        <span class="card-price"><?= formatPrice($svc['price']) ?></span>
                        <div style="display:flex;gap:.4rem;">
                            <a href="edit_service.php?id=<?= $svc['id'] ?>" class="btn btn-secondary btn-sm">✏️ Edit</a>
                            <a href="delete_service.php?id=<?= $svc['id'] ?>" class="btn btn-danger btn-sm"
                               data-confirm="Delete '<?= e(addslashes($svc['title'])) ?>'? This cannot be undone.">🗑</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
