<?php
// dashboard.php — User Dashboard
require_once 'config.php';
requireLogin();

$pageTitle = 'Dashboard';
$user      = getCurrentUser($conn);

// Stats
$svcCount = $conn->prepare("SELECT COUNT(*) as c FROM services WHERE user_id = ? AND status='active'");
$svcCount->bind_param("i", $user['id']);
$svcCount->execute();
$myServiceCount = $svcCount->get_result()->fetch_assoc()['c'];

$msgCount = $conn->prepare("SELECT COUNT(*) as c FROM messages WHERE receiver_id = ?");
$msgCount->bind_param("i", $user['id']);
$msgCount->execute();
$myMsgCount = $msgCount->get_result()->fetch_assoc()['c'];

$unreadCount = countUnreadMessages($conn);

$orderBuyCount = $conn->prepare("SELECT COUNT(*) as c FROM orders WHERE buyer_id = ?");
$orderBuyCount->bind_param("i", $user['id']);
$orderBuyCount->execute();
$myOrderCount = $orderBuyCount->get_result()->fetch_assoc()['c'];

// Recent services
$recentSvcs = $conn->prepare("
    SELECT s.*, c.name AS cat_name FROM services s
    LEFT JOIN categories c ON s.category_id = c.id
    WHERE s.user_id = ? ORDER BY s.created_at DESC LIMIT 4
");
$recentSvcs->bind_param("i", $user['id']);
$recentSvcs->execute();
$recentSvcsRes = $recentSvcs->get_result();

// Recent messages received
$recentMsgs = $conn->prepare("
    SELECT m.*, u.username AS sender_name, u.avatar AS sender_avatar
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE m.receiver_id = ?
    ORDER BY m.created_at DESC LIMIT 5
");
$recentMsgs->bind_param("i", $user['id']);
$recentMsgs->execute();
$recentMsgsRes = $recentMsgs->get_result();

include 'includes/header.php';
?>

<!-- Page header -->
<div class="page-hero">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-sep">›</span>
            <span>Dashboard</span>
        </div>
        <h1>My Dashboard</h1>
        <p>Welcome back, <strong style="color:var(--amber);"><?= e($user['full_name']) ?></strong> 👋</p>
    </div>
</div>

<div class="container">
    <?php showFlash('dashboard'); ?>

    <div class="dashboard-grid">

        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="sidebar-user">
                <img class="sidebar-avatar"
                     src="<?= SITE_URL ?>/uploads/avatars/<?= e($user['avatar']) ?>"
                     onerror="this.src='<?= SITE_URL ?>/uploads/avatars/default.png'"
                     alt="avatar">
                <div class="sidebar-username"><?= e($user['username']) ?></div>
                <div class="sidebar-role"><?= e($user['full_name']) ?></div>
                <?php if ($user['location']): ?>
                    <div style="font-size:.78rem;color:var(--gray-4);margin-top:.3rem;">📍 <?= e($user['location']) ?></div>
                <?php endif; ?>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="active"><span class="icon">📊</span> Dashboard</a>
                <a href="profile.php"><span class="icon">👤</span> My Profile</a>
                <a href="my_services.php"><span class="icon">🛠️</span> My Services</a>
                <a href="create_service.php"><span class="icon">➕</span> New Service</a>
                <a href="messages.php"><span class="icon">💬</span> Messages <?= $unreadCount > 0 ? "<span class='badge' style='position:static;display:inline;padding:2px 7px;'>$unreadCount</span>" : '' ?></a>
                <a href="services.php"><span class="icon">🔍</span> Browse</a>
                <a href="logout.php" class="text-danger"><span class="icon">🚪</span> Logout</a>
            </nav>
        </aside>

        <!-- MAIN -->
        <div>
            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?= $myServiceCount ?></h3>
                    <p>Active Services</p>
                </div>
                <div class="stat-card">
                    <h3><?= $myMsgCount ?></h3>
                    <p>Total Messages</p>
                </div>
                <div class="stat-card">
                    <h3><?= $unreadCount ?></h3>
                    <p>Unread Messages</p>
                </div>
                <div class="stat-card">
                    <h3><?= $myOrderCount ?></h3>
                    <p>Orders Placed</p>
                </div>
            </div>

            <!-- Quick actions -->
            <div style="display:flex;gap:1rem;flex-wrap:wrap;margin-bottom:2rem;">
                <a href="create_service.php" class="btn btn-primary">+ Post New Service</a>
                <a href="services.php" class="btn btn-secondary">Browse Services</a>
                <a href="messages.php" class="btn btn-secondary">
                    View Messages <?= $unreadCount > 0 ? "($unreadCount new)" : '' ?>
                </a>
            </div>

            <!-- Recent services -->
            <div class="card" style="margin-bottom:2rem;">
                <div style="padding:1.2rem 1.5rem;border-bottom:1px solid var(--navy-4);display:flex;align-items:center;justify-content:space-between;">
                    <h3>My Recent Services</h3>
                    <a href="my_services.php" class="btn btn-secondary btn-sm">View All</a>
                </div>
                <?php if ($recentSvcsRes->num_rows === 0): ?>
                    <div class="empty-state" style="padding:2rem;">
                        <div class="icon">🛠️</div>
                        <h3>No services yet</h3>
                        <p>Post your first service to start earning.</p>
                        <a href="create_service.php" class="btn btn-primary mt-2">Post a Service</a>
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($svc = $recentSvcsRes->fetch_assoc()): ?>
                                <tr>
                                    <td><a href="service_detail.php?id=<?= $svc['id'] ?>"><?= e($svc['title']) ?></a></td>
                                    <td><?= e($svc['cat_name'] ?? 'N/A') ?></td>
                                    <td><?= formatPrice($svc['price']) ?></td>
                                    <td>
                                        <span class="tag <?= $svc['status'] === 'active' ? 'tag-green' : 'tag-red' ?>">
                                            <?= ucfirst($svc['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="edit_service.php?id=<?= $svc['id'] ?>" class="btn btn-secondary 
                                        btn-sm">Edit</a>
                                        <a href="delete_service.php?id=<?= $svc['id'] ?>" class="btn btn-danger
                                         btn-sm"
                                           data-confirm="Delete this service? This cannot be undone.">Delete</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent messages -->
            <div class="card">
                <div style="padding:1.2rem 1.5rem;border-bottom:1px solid var(--navy-4);display:flex;align-items:center;justify-content:space-between;">
                    <h3>Recent Messages</h3>
                    <a href="messages.php" class="btn btn-secondary btn-sm">View All</a>
                </div>
                <?php if ($recentMsgsRes->num_rows === 0): ?>
                    <div class="empty-state" style="padding:2rem;">
                        <div class="icon">💬</div>
                        <h3>No messages yet</h3>
                    </div>
                <?php else: ?>
                    <?php while ($msg = $recentMsgsRes->fetch_assoc()): ?>
                        <div style="padding:.9rem 1.5rem;border-bottom:1px solid var(--navy-4);display:flex;gap:
                        .8rem;align-items:flex-start; <?= !$msg['is_read'] ? 'background:rgba(245,158,11,.04);' : '' ?>">
                            <img src="<?= SITE_URL ?>/uploads/avatars/<?= e($msg['sender_avatar']) ?>"
                                 onerror="this.src='<?= SITE_URL ?>/uploads/avatars/default.png'"
                                 style="width:36px;height:36px;border-radius:50%;object-fit:cover;flex-shrink:0;">

                            <div style="flex:1;min-width:0;">
                                <div style="display:flex;gap:.5rem;align-items:center;">
                                    <span style="font-weight:600;font-size:.88rem;"><?= e($msg['sender_name'])
                                     ?></span>
                                    <?php if (!$msg['is_read']): ?><span class="tag tag-amber" style="font-size:
                                    .65rem;padding:1px 7px;">New</span><?php endif; ?>
                                    <span style="margin-left:auto;font-size:.75rem;color:var(--gray-4);"><?= 
                                    timeAgo($msg['created_at']) ?></span>
                                </div>
                                <div style="font-size:.82rem;font-weight:600;color:var(--gray-1);"><?=
                                 e($msg['subject']) ?></div>
                                <div style="font-size:.8rem;color:var(--gray-3);white-space:nowrap;overflow:
                                hidden;text-overflow:ellipsis;"><?= e(substr($msg['message'],0,80)) ?>...</div>
                            </div>
                            <a href="messages.php?user=<?= $msg['sender_id'] ?>" class="btn btn-secondary 
                            btn-sm" style="flex-shrink:0;">Reply</a>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>

        </div><!-- end main -->
    </div>
</div>

<?php include 'includes/footer.php'; ?>
