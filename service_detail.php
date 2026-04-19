<?php
// service_detail.php — Single Service View
require_once 'config.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { flash('services','Service not found.','error'); redirect(SITE_URL.'/services.php'); }

// Fetch service
$stmt = $conn->prepare("
    SELECT s.*, u.id AS seller_id, u.username, u.avatar, u.full_name, u.bio, u.skills, u.location,
           c.name AS cat_name, c.icon AS cat_icon
    FROM services s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN categories c ON s.category_id = c.id
    WHERE s.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$svc = $stmt->get_result()->fetch_assoc();
if (!$svc) { flash('services','Service not found.','error'); redirect(SITE_URL.'/services.php'); }

// Increment views
$conn->query("UPDATE services SET views = views + 1 WHERE id = $id");

// Reviews
$reviews = $conn->prepare("
    SELECT r.*, u.username, u.avatar
    FROM reviews r JOIN users u ON r.reviewer_id = u.id
    WHERE r.service_id = ? ORDER BY r.created_at DESC
");
$reviews->bind_param("i", $id);
$reviews->execute();
$reviewsRes = $reviews->get_result();
$avgRating  = $conn->prepare("SELECT ROUND(AVG(rating),1) as avg, COUNT(*) as cnt FROM reviews WHERE service_id 
= ?");
$avgRating->bind_param("i", $id);
$avgRating->execute();
$ratingData = $avgRating->get_result()->fetch_assoc();

// Other services by same seller
$otherSvcs = $conn->prepare("
    SELECT id, title, price FROM services
    WHERE user_id = ? AND id != ? AND status='active' LIMIT 3
");
$otherSvcs->bind_param("ii", $svc['seller_id'], $id);
$otherSvcs->execute();
$otherSvcsRes = $otherSvcs->get_result();

$pageTitle = e($svc['title']);
$isOwner   = isLoggedIn() && $_SESSION['user_id'] == $svc['seller_id'];

// Handle review submission
$reviewMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_submit'])) {
    requireLogin();
    $rating  = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    if ($rating >= 1 && $rating <= 5 && !empty($comment)) {
        $rstmt = $conn->prepare("INSERT INTO reviews (service_id, reviewer_id, rating, comment) VALUES (?,?,?,?)");
        $rstmt->bind_param("iiis", $id, $_SESSION['user_id'], $rating, $comment);
        if ($rstmt->execute()) {
            flash('review','Your review was submitted. Thank you!');
            redirect(SITE_URL . '/service_detail.php?id=' . $id);
        }
    } else {
        $reviewMsg = 'Please provide a rating (1–5) and a comment.';
    }
}

include 'includes/header.php';
?>

<div class="container" style="padding-top:2rem;padding-bottom:2rem;">
    <div class="breadcrumb" style="margin-bottom:1.5rem;">
        <a href="index.php">Home</a>
        <span class="breadcrumb-sep">›</span>
        <a href="services.php">Services</a>
        <?php if ($svc['cat_name']): ?>
            <span class="breadcrumb-sep">›</span>
            <a href="services.php?cat=<?= $svc['category_id'] ?>"><?= e($svc['cat_name']) ?></a>
        <?php endif; ?>
        <span class="breadcrumb-sep">›</span>
        <span><?= e(substr($svc['title'], 0, 40)) ?>...</span>
    </div>

    <?php showFlash('review'); ?>

    <div class="service-layout">

        <!-- LEFT: Main content -->
        <div>
            <div class="service-main">
                <!-- Service image -->
                <div class="service-img">
                    <?php if ($svc['image'] !== 'default_service.png'): ?>
                        <img src="<?= SITE_URL ?>/uploads/service_images/<?= e($svc['image']) ?>"
                             alt="<?= e($svc['title']) ?>">
                    <?php else: ?>
                        <span>🖼️</span>
                    <?php endif; ?>
                </div>

                <div class="service-content">
                    <!-- Category & title -->
                    <?php if ($svc['cat_name']): ?>
                        <span class="tag tag-amber" style="margin-bottom:.8rem;display:inline-block;">
                            <?= $svc['cat_icon'] ?> <?= e($svc['cat_name']) ?>
                        </span>
                    <?php endif; ?>

                    <h1 style="font-size:1.7rem;margin-bottom:1rem;"><?= e($svc['title']) ?></h1>

                    <!-- Rating summary -->
                    <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap;">
                        <?php if ($ratingData['cnt'] > 0): ?>
                            <span class="stars">
                                <?php for ($i=1;$i<=5;$i++) echo $i <= round($ratingData['avg']) ? '★' : '☆'; ?>
                            </span>
                            <span style="font-weight:700;color:var(--amber);"><?= $ratingData['avg'] ?></span>
                            <span style="color:var(--gray-3);font-size:.85rem;">(<?= $ratingData['cnt'] ?> review<
                            ?= $ratingData['cnt'] != 1 ? 's' : '' ?>)</span>
                        <?php else: ?>
                            <span style="color:var(--gray-3);font-size:.85rem;">No reviews yet</span>
                        <?php endif; ?>
                        <span style="color:var(--gray-4);font-size:.85rem;">👁 <?= $svc['views'] ?> views</span>
                    </div>

                    <!-- Meta info -->
                    <div class="service-meta">
                        <span class="service-meta-item">🕐 <?= $svc['delivery_days'] ?> day delivery</span>
                        <span class="service-meta-item">📅 Posted <?= timeAgo($svc['created_at']) ?></span>
                    </div>

                    <!-- Description -->
                    <div style="margin:1.5rem 0;">
                        <h3 style="margin-bottom:.8rem;">About this Service</h3>
                        <div style="color:var(--gray-2);line-height:1.8;white-space:pre-wrap;"><?= nl2br
                        (e($svc['description'])) ?></div>
                    </div>

                    <!-- Seller card -->
                    <h3 style="margin-bottom:.8rem;">About the Seller</h3>
                    <div class="seller-card">
                        <img class="seller-avatar"
                             src="<?= SITE_URL ?>/uploads/avatars/<?= e($svc['avatar']) ?>"
                             onerror="this.src='<?= SITE_URL ?>/uploads/avatars/default.png'"
                             alt="<?= e($svc['username']) ?>">
                        <div>
                            <div class="seller-name"><?= e($svc['full_name']) ?></div>
                            <div class="seller-sub">@<?= e($svc['username']) ?>
                                <?php if ($svc['location']): ?> · 📍 <?= e($svc['location']) ?><?php endif; ?>
                            </div>
                            <?php if ($svc['bio']): ?>
                                <div style="font-size:.82rem;color:var(--gray-3);margin-top:.3rem;"><?= 
                                    e(substr($svc['bio'],0,120)) ?></div>
                            <?php endif; ?>
                        </div>
                        <div style="margin-left:auto;">
                            <a href="profile.php?id=<?= $svc['seller_id'] ?>" class="btn btn-secondary btn-sm">
                                View Profile</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reviews section -->
            <div class="card" style="margin-top:1.5rem;">
                <div style="padding:1.2rem 1.5rem;border-bottom:1px solid var(--navy-4);">
                    <h3>Reviews <?= $ratingData['cnt'] > 0 ? "({$ratingData['cnt']})" : '' ?></h3>
                </div>

                <?php if ($reviewsRes->num_rows === 0): ?>
                    <div class="empty-state" style="padding:2rem;">
                        <div class="icon">⭐</div>
                        <h3>No reviews yet</h3>
                        <p>Be the first to leave a review!</p>
                    </div>
                <?php else: ?>
                    <?php while ($rev = $reviewsRes->fetch_assoc()): ?>
                        <div class="review-card">
                            <div class="reviewer-info">
                                <img src="<?= SITE_URL ?>/uploads/avatars/<?= e($rev['avatar']) ?>"
                                     onerror="this.src='<?= SITE_URL ?>/uploads/avatars/default.png'"
                                     alt="reviewer">
                                <div>
                                    <div class="reviewer-name"><?= e($rev['username']) ?></div>
                                    <div class="reviewer-date"><?= timeAgo($rev['created_at']) ?></div>
                                </div>
                                <div style="margin-left:auto;color:var(--amber);">
                                    <?php for ($i=1;$i<=5;$i++) echo $i <= $rev['rating'] ? '★' : '☆'; ?>
                                </div>
                            </div>
                            <p style="font-size:.88rem;color:var(--gray-2);"><?= e($rev['comment']) ?></p>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>

                <!-- Add review form -->
                <?php if (isLoggedIn() && !$isOwner): ?>
                    <div style="padding:1.2rem 1.5rem;border-top:1px solid var(--navy-4);">
                        <h4 style="margin-bottom:1rem;">Leave a Review</h4>
                        <?php if ($reviewMsg): ?><div class="alert alert-error"><?= e($reviewMsg) ?></div><?php 
                    endif; ?>
                        <form method="POST" action="service_detail.php?id=<?= $id ?>" data-form="review">
                            <div class="form-group">
                                <label class="form-label">Rating</label>
                                <div class="star-rating-input" style="display:flex;gap:.3rem;font-size:1.8rem;
                                cursor:pointer;">
                                    <?php for ($i=1;$i<=5;$i++): ?>
                                        <span class="star-btn" style="color:var(--gray-4);transition:color 
                                        .15s;">★</span>
                                    <?php endfor; ?>
                                    <input type="hidden" name="rating" id="ratingVal" value="">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="review_comment">Your Review</label>
                                <textarea id="review_comment" name="comment" class="form-control"
                                          rows="3" placeholder="Share your experience…"
                                          data-validate="required|minlength:10" data-label="Review"
                                          data-maxchars="500"></textarea>
                            </div>
                            <button type="submit" name="review_submit" class="btn btn-primary">Submit 
                                Review</button>
                        </form>
                    </div>
                <?php elseif (!isLoggedIn()): ?>
                    <div style="padding:1rem 1.5rem;border-top:1px solid var(--navy-4);text-align:center;
                    color:var(--gray-3);">
                        <a href="login.php">Login</a> to leave a review.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT: Sidebar / Order card -->
        <div>
            <div class="service-sidebar-card">
                <div style="margin-bottom:1rem;">
                    <span class="service-price-big"><?= formatPrice($svc['price']) ?></span>
                    <span style="color:var(--gray-3);font-size:.85rem;"> / project</span>
                </div>
                <div style="color:var(--gray-2);font-size:.9rem;margin-bottom:1.2rem;">🕐 <?= $svc
                ['delivery_days'] ?> day delivery</div>

                <?php if ($isOwner): ?>
                    <div class="alert alert-info" style="font-size:.82rem;">This is your service.</div>
                    <a href="edit_service.php?id=<?= $id ?>" class="btn btn-primary btn-block" style=
                    "margin-bottom:.6rem;">✏️ Edit Service</a>
                    <a href="delete_service.php?id=<?= $id ?>" class="btn btn-danger btn-block"
                       data-confirm="Delete this service permanently?">🗑️ Delete Service</a>
                <?php elseif (isLoggedIn()): ?>
                    <a href="messages.php?user=<?= $svc['seller_id'] ?>&service=<?= $id ?>"
                       class="btn btn-primary btn-block" style="margin-bottom:.6rem;">💬 Contact Seller</a>
                    <a href="messages.php?user=<?= $svc['seller_id'] ?>&service=<?= $id ?>"
                       class="btn btn-outline btn-block">🛒 Order Now</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary btn-block" style="margin-bottom:.6rem;">
                        Login to Order</a>
                    <a href="register.php" class="btn btn-outline btn-block">Register Free</a>
                <?php endif; ?>

                <div style="border-top:1px solid var(--navy-4);margin-top:1.2rem;padding-top:1.2rem;">
                    <div style="font-size:.8rem;color:var(--gray-3);display:flex;flex-direction:column;gap:.5rem;">
                        <span>✅ Secure messaging</span>
                        <span>✅ Direct communication</span>
                        <span>✅ Custom offers</span>
                    </div>
                </div>
            </div>

            <!-- Other services by seller -->
            <?php if ($otherSvcsRes->num_rows > 0): ?>
                <div class="card" style="margin-top:1.5rem;">
                    <div style="padding:1rem 1.2rem;border-bottom:1px solid var(--navy-4);">
                        <h4>More from @<?= e($svc['username']) ?></h4>
                    </div>
                    <?php while ($other = $otherSvcsRes->fetch_assoc()): ?>
                        <a href="service_detail.php?id=<?= $other['id'] ?>"
                           style="display:block;padding:.9rem 1.2rem;border-bottom:1px solid var(--navy-4);
                           color:var(--gray-1);font-size:.85rem;font-weight:500;text-decoration:none;">
                            <?= e(substr($other['title'], 0, 60)) ?>…
                            <span style="display:block;color:var(--amber);font-size:.8rem;margin-top:.2rem;">
                                <?= formatPrice($other['price']) ?></span>
                        </a>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </div>

    </div><!-- end service-layout -->
</div>

<style>
.star-btn { color: var(--gray-4); transition: color .15s; }
.star-btn.active, .star-btn.hover { color: var(--amber); }
</style>

<?php include 'includes/footer.php'; ?>
