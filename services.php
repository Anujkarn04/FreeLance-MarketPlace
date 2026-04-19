<?php
// services.php — Browse All Services (with search & filter)
require_once 'config.php';

$pageTitle = 'Browse Services';

// Filters
$search   = trim($_GET['q']    ?? '');
$catId    = (int)($_GET['cat'] ?? 0);
$sortBy   = $_GET['sort']      ?? 'newest';
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 9;
$offset   = ($page - 1) * $perPage;

// Build query
$where  = ["s.status = 'active'"];
$params = [];
$types  = '';

if ($search) {
    $where[]  = "(s.title LIKE ? OR s.description LIKE ?)";
    $like     = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $types   .= 'ss';
}
if ($catId) {
    $where[]  = "s.category_id = ?";
    $params[] = $catId;
    $types   .= 'i';
}

$whereStr = implode(' AND ', $where);

$orderMap = [
    'newest'   => 's.created_at DESC',
    'oldest'   => 's.created_at ASC',
    'price_lo' => 's.price ASC',
    'price_hi' => 's.price DESC',
    'popular'  => 'avg_rating DESC',
];
$orderBy = $orderMap[$sortBy] ?? 's.created_at DESC';

// Count total for pagination
$countSql  = "SELECT COUNT(*) as total FROM services s WHERE $whereStr";
$countStmt = $conn->prepare($countSql);
if ($params) $countStmt->bind_param($types, ...$params);
$countStmt->execute();
$total = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($total / $perPage);

// Fetch services
$sql  = "
    SELECT s.*, u.username, u.avatar, u.full_name, c.name AS cat_name,
           (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.service_id = s.id) AS avg_rating,
           (SELECT COUNT(*) FROM reviews r WHERE r.service_id = s.id) AS review_count
    FROM services s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN categories c ON s.category_id = c.id
    WHERE $whereStr
    ORDER BY $orderBy
    LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
$allParams = array_merge($params, [$perPage, $offset]);
$allTypes  = $types . 'ii';
$stmt->bind_param($allTypes, ...$allParams);
$stmt->execute();
$services = $stmt->get_result();

// Categories for filter
$categories = $conn->query("SELECT * FROM categories");

// Build URL helper
function buildUrl($overrides = []) {
    $params = array_merge([
        'q'    => $_GET['q']    ?? '',
        'cat'  => $_GET['cat']  ?? '',
        'sort' => $_GET['sort'] ?? '',
        'page' => $_GET['page'] ?? 1,
    ], $overrides);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return 'services.php?' . http_build_query($params);
}

include 'includes/header.php';
?>

<div class="page-hero">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-sep">›</span>
            <span>Browse Services</span>
        </div>
        <h1>Browse Services</h1>
        <p><?= $total ?> service<?= $total != 1 ? 's' : '' ?> available<?= $search ? " for \"".e($search)."\"" : '' ?></p>
    </div>
</div>

<div class="container">

    <!-- Category pills -->
    <div class="category-grid">
        <a href="services.php" class="cat-pill <?= !$catId ? 'active' : '' ?>">🌐 All</a>
        <?php while ($cat = $categories->fetch_assoc()): ?>
            <a href="<?= buildUrl(['cat' => $cat['id'], 'page'=>1]) ?>"
               class="cat-pill <?= $catId == $cat['id'] ? 'active' : '' ?>">
                <?= $cat['icon'] ?> <?= e($cat['name']) ?>
            </a>
        <?php endwhile; ?>
    </div>

    <!-- Filters bar -->
    <form class="filters-bar" method="GET" action="services.php">
        <?php if ($catId): ?><input type="hidden" name="cat" value="<?= $catId ?>"><?php endif; ?>

        <label>Search:</label>
        <input type="text" name="q" id="liveSearch" class="form-control"
               style="max-width:240px;border-radius:50px;"
               placeholder="Keywords…" value="<?= e($search) ?>">

        <label>Sort by:</label>
        <select name="sort" class="filter-select" onchange="this.form.submit()">
            <option value="newest"   <?= $sortBy === 'newest'   ? 'selected' : '' ?>>Newest First</option>
            <option value="oldest"   <?= $sortBy === 'oldest'   ? 'selected' : '' ?>>Oldest First</option>
            <option value="price_lo" <?= $sortBy === 'price_lo' ? 'selected' : '' ?>>Price: Low → High</option>
            <option value="price_hi" <?= $sortBy === 'price_hi' ? 'selected' : '' ?>>Price: High → Low</option>
            <option value="popular"  <?= $sortBy === 'popular'  ? 'selected' : '' ?>>Top Rated</option>
        </select>

        <button type="submit" class="btn btn-primary btn-sm">Search</button>
        <?php if ($search || $catId): ?>
            <a href="services.php" class="btn btn-secondary btn-sm">✕ Clear</a>
        <?php endif; ?>

        <span class="results-count"><?= $total ?> result<?= $total != 1 ? 's' : '' ?></span>
    </form>

    <!-- Service grid -->
    <?php if ($services->num_rows === 0): ?>
        <div class="empty-state">
            <div class="icon">🔍</div>
            <h3>No services found</h3>
            <p>Try different keywords or remove filters.</p>
            <a href="services.php" class="btn btn-outline mt-2">Browse All Services</a>
        </div>
    <?php else: ?>
        <div class="grid grid-3">
            <?php while ($svc = $services->fetch_assoc()): ?>
            <a href="service_detail.php?id=<?= $svc['id'] ?>" class="card" style="text-decoration:none;color:
            inherit;">
                <div class="card-img">
                    <?php if ($svc['image'] !== 'default_service.png'): ?>
                        <img src="<?= SITE_URL ?>/uploads/service_images/<?= e($svc['image']) ?>"
                             alt="<?= e($svc['title']) ?>">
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
                            <span class="tag tag-amber" style="margin-left:auto;font-size:.7rem;"><?= 
                                e($svc['cat_name']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="card-title"><?= e($svc['title']) ?></div>
                    <div style="font-size:.8rem;color:var(--gray-3);">
                        🕐 <?= $svc['delivery_days'] ?> day<?= $svc['delivery_days'] != 1 ? 's' : '' ?> delivery
                    </div>
                </div>
                <div class="card-footer">
                    <div class="card-price">
                        <?= formatPrice($svc['price']) ?>
                        <small>Starting at</small>
                    </div>
                    <div class="card-rating">
                        <?php if ($svc['review_count'] > 0): ?>
                            <span class="star">★</span> <?= $svc['avg_rating'] ?>
                            <span style="color:var(--gray-4);">(<?= $svc['review_count'] ?>)</span>
                        <?php else: ?>
                            <span style="color:var(--gray-4);">New</span>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
            <?php endwhile; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="<?= buildUrl(['page' => $page - 1]) ?>" class="page-link">← Prev</a>
            <?php endif; ?>
            <?php for ($p = max(1, $page-2); $p <= min($totalPages, $page+2); $p++): ?>
                <a href="<?= buildUrl(['page' => $p]) ?>"
                   class="page-link <?= $p == $page ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
                <a href="<?= buildUrl(['page' => $page + 1]) ?>" class="page-link">Next →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>
