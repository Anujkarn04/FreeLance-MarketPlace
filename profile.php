<?php
// profile.php — View & Edit Profile
require_once 'config.php';
requireLogin();

$myId      = $_SESSION['user_id'];
$viewId    = (int)($_GET['id'] ?? $myId);   // if ?id= given, show that profile
$isOwn     = ($viewId === $myId);
$pageTitle = 'Profile';

// Fetch the profile user
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $viewId);
$stmt->execute();
$profileUser = $stmt->get_result()->fetch_assoc();
if (!$profileUser) {
    flash('dashboard', 'User not found.', 'error');
    redirect(SITE_URL . '/dashboard.php');
}

$pageTitle = e($profileUser['full_name']) . "'s Profile";
$errors    = [];

// Handle profile update (only for own profile)
if ($isOwn && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $bio       = trim($_POST['bio']       ?? '');
    $skills    = trim($_POST['skills']    ?? '');
    $location  = trim($_POST['location']  ?? '');

    if (empty($full_name)) $errors[] = 'Full name is required.';
    if (strlen($bio) > 1000) $errors[] = 'Bio must not exceed 1000 characters.';

    // Avatar upload
    $avatar = $profileUser['avatar'];
    if (!empty($_FILES['avatar']['name'])) {
        $file    = $_FILES['avatar'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (!in_array($ext, $allowed)) {
            $errors[] = 'Avatar must be JPG, PNG, GIF, or WEBP.';
        } elseif ($file['size'] > 1 * 1024 * 1024) {
            $errors[] = 'Avatar must be under 1MB.';
        } else {
            $newAvatar = 'avatar_' . $myId . '_' . time() . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], UPLOAD_PATH . 'avatars/' . $newAvatar)) {
                if ($avatar !== 'default.png') @unlink(UPLOAD_PATH . 'avatars/' . $avatar);
                $avatar = $newAvatar;
            }
        }
    }

    if (empty($errors)) {
        $upd = $conn->prepare("UPDATE users SET full_name=?, bio=?, skills=?, location=?, avatar=?, updated_at=NOW() WHERE id=?");
        $upd->bind_param("sssssi", $full_name, $bio, $skills, $location, $avatar, $myId);
        if ($upd->execute()) {
            flash('profile_msg', 'Profile updated successfully! ✅');
            redirect(SITE_URL . '/profile.php');
        } else {
            $errors[] = 'Update failed. Please try again.';
        }
    }
    // Refresh profileUser data after update attempt
    $profileUser = array_merge($profileUser, compact('full_name','bio','skills','location'));
}

// Handle password change
$pwErrors = [];
if ($isOwn && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $newpw   = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_new']       ?? '';

    if (!password_verify($current, $profileUser['password'])) {
        $pwErrors[] = 'Current password is incorrect.';
    } elseif (strlen($newpw) < 6) {
        $pwErrors[] = 'New password must be at least 6 characters.';
    } elseif ($newpw !== $confirm) {
        $pwErrors[] = 'Passwords do not match.';
    } else {
        $hashed = password_hash($newpw, PASSWORD_DEFAULT);
        $conn->prepare("UPDATE users SET password=? WHERE id=?")->bind_param("si", $hashed, $myId)->execute();
        flash('profile_msg', 'Password changed successfully! 🔐');
        redirect(SITE_URL . '/profile.php');
    }
}

// Fetch this user's services
$svcStmt = $conn->prepare("
    SELECT s.*, c.name AS cat_name,
        (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.service_id=s.id) AS avg_rating,
        (SELECT COUNT(*) FROM reviews r WHERE r.service_id=s.id) AS review_count
    FROM services s LEFT JOIN categories c ON s.category_id=c.id
    WHERE s.user_id=? AND s.status='active'
    ORDER BY s.created_at DESC
");
$svcStmt->bind_param("i", $viewId);
$svcStmt->execute();
$userServices = $svcStmt->get_result();

// Stats
$totalSvcs    = $conn->prepare("SELECT COUNT(*) c FROM services WHERE user_id=? AND status='active'"); $totalSvcs->bind_param("i",$viewId); $totalSvcs->execute(); $totalSvcsCnt = $totalSvcs->get_result()->fetch_assoc()['c'];
$totalReviews = $conn->prepare("SELECT COUNT(*) c, ROUND(AVG(r.rating),1) avg FROM reviews r JOIN services s ON r.service_id=s.id WHERE s.user_id=?"); $totalReviews->bind_param("i",$viewId); $totalReviews->execute(); $reviewStats = $totalReviews->get_result()->fetch_assoc();

include 'includes/header.php';
?>

<div class="container" style="padding-top:2rem;padding-bottom:3rem;">

    <?php showFlash('profile_msg'); ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error"><?php foreach ($errors as $e): ?><div>• <?= e($e) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <!-- Profile header card -->
    <div class="profile-header-card" style="margin-bottom:2rem;">
        <div class="profile-cover">
            <div style="position:absolute;inset:0;background:linear-gradient(135deg,rgba(245,158,11,.15) 0%,transparent 60%);"></div>
        </div>
        <div class="profile-info-area">
            <img class="profile-avatar-big"
                 src="<?= SITE_URL ?>/uploads/avatars/<?= e($profileUser['avatar']) ?>"
                 onerror="this.src='<?= SITE_URL ?>/uploads/avatars/default.png'"
                 alt="avatar">
            <div>
                <h1 class="profile-name"><?= e($profileUser['full_name']) ?></h1>
                <div class="profile-sub">@<?= e($profileUser['username']) ?>
                    <?php if ($profileUser['location']): ?> · 📍 <?= e($profileUser['location']) ?><?php endif; ?>
                </div>
                <div style="display:flex;gap:1rem;margin-top:.5rem;flex-wrap:wrap;">
                    <span style="font-size:.82rem;color:var(--gray-3);">🛠 <?= $totalSvcsCnt ?> Service<?= $totalSvcsCnt != 1 ? 's' : '' ?></span>
                    <?php if ($reviewStats['avg']): ?>
                        <span style="font-size:.82rem;color:var(--amber);">⭐ <?= $reviewStats['avg'] ?> avg rating (<?= $reviewStats['c'] ?> reviews)</span>
                    <?php endif; ?>
                    <span style="font-size:.82rem;color:var(--gray-3);">📅 Member since <?= date('M Y', strtotime($profileUser['created_at'])) ?></span>
                </div>
            </div>
            <div class="profile-actions">
                <?php if ($isOwn): ?>
                    <a href="#edit-profile" class="btn btn-primary">✏️ Edit Profile</a>
                <?php else: ?>
                    <a href="messages.php?user=<?= $profileUser['id'] ?>" class="btn btn-primary">💬 Message</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($profileUser['bio']): ?>
        <div style="padding:0 2rem 1.5rem;">
            <h4 style="margin-bottom:.4rem;">About</h4>
            <p style="color:var(--gray-2);"><?= nl2br(e($profileUser['bio'])) ?></p>
        </div>
        <?php endif; ?>

        <?php if ($profileUser['skills']): ?>
        <div style="padding:0 2rem 1.5rem;">
            <h4 style="margin-bottom:.6rem;">Skills</h4>
            <div style="display:flex;flex-wrap:wrap;gap:.5rem;">
                <?php foreach (explode(',', $profileUser['skills']) as $skill): ?>
                    <span class="tag tag-amber"><?= e(trim($skill)) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Services by this user -->
    <div style="margin-bottom:3rem;">
        <h2 style="margin-bottom:1.2rem;">
            <?= $isOwn ? 'My Active Services' : e($profileUser['full_name']) . "'s Services" ?>
        </h2>
        <?php if ($userServices->num_rows === 0): ?>
            <div class="empty-state" style="padding:3rem;">
                <div class="icon">🛠️</div>
                <h3>No active services yet</h3>
                <?php if ($isOwn): ?>
                    <a href="create_service.php" class="btn btn-primary mt-2">Post Your First Service</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php while ($svc = $userServices->fetch_assoc()): ?>
                    <a href="service_detail.php?id=<?= $svc['id'] ?>" class="card" style="text-decoration:none;
                    color:inherit;">
                        <div class="card-img">
                            <?php if ($svc['image'] !== 'default_service.png'): ?>
                                <img src="<?= SITE_URL ?>/uploads/service_images/<?= e($svc['image']) ?>" alt="">
                            <?php else: ?><span>🖼️</span><?php endif; ?>
                        </div>
                        <div class="card-body">
                            <?php if ($svc['cat_name']): ?>
                                <span class="tag tag-amber" style="font-size:.7rem;margin-bottom:.5rem;display:
                                inline-block;"><?= e($svc['cat_name']) ?></span>
                            <?php endif; ?>
                            <div class="card-title"><?= e($svc['title']) ?></div>
                        </div>
                        <div class="card-footer">
                            <span class="card-price"><?= formatPrice($svc['price']) ?></span>
                            <span class="card-rating">
                                <?php if ($svc['review_count'] > 0): ?>
                                    <span class="star">★</span> <?= $svc['avg_rating'] ?> 
                                    (<?= $svc['review_count'] ?>)
                                <?php else: ?><span style="color:var(--gray-4);">New</span><?php endif; ?>
                            </span>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- EDIT PROFILE SECTION (own profile only) -->
    <?php if ($isOwn): ?>
    <div id="edit-profile" style="scroll-margin-top:100px;">
        <h2 style="margin-bottom:1.5rem;">Edit Profile</h2>
        <div class="grid grid-2" style="gap:2rem;align-items:start;">

            <!-- Profile form -->
            <div class="form-card" style="max-width:none;">
                <h3 style="margin-bottom:1.2rem;">Profile Information</h3>
                <form method="POST" action="profile.php" enctype="multipart/form-data" data-form="profile">

                    <div style="text-align:center;margin-bottom:1.5rem;">
                        <img id="avatarPreview"
                             src="<?= SITE_URL ?>/uploads/avatars/<?= e($profileUser['avatar']) ?>"
                             onerror="this.src='<?= SITE_URL ?>/uploads/avatars/default.png'"
                             style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px 
                             solid var(--amber);margin-bottom:.8rem;display:block;margin-left:auto;margin-
                             right:auto;">
                        <label class="btn btn-secondary btn-sm" for="avatar" style="cursor:pointer;">📷
                             Change Avatar</label>
                        <input type="file" id="avatar" name="avatar" accept="image/*"
                               data-preview="avatarPreview" style="display:none;">
                        <span class="form-hint" style="display:block;margin-top:.3rem;">Max 1MB. 
                            JPG/PNG/WEBP.</span>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Full Name <span class="req">*</span></label>
                        <input type="text" name="full_name" class="form-control"
                               value="<?= e($profileUser['full_name']) ?>"
                               data-validate="required" data-label="Full name">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Location</label>
                        <input type="text" name="location" class="form-control"
                               value="<?= e($profileUser['location'] ?? '') ?>"
                               placeholder="e.g. New York, USA">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Skills</label>
                        <input type="text" name="skills" class="form-control"
                               value="<?= e($profileUser['skills'] ?? '') ?>"
                               placeholder="PHP, JavaScript, Graphic Design (comma separated)">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Bio</label>
                        <textarea name="bio" class="form-control" rows="4"
                                  placeholder="Tell buyers about yourself…"
                                  data-maxchars="1000"><?= e($profileUser['bio'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary">💾 Save Profile</button>
                </form>
            </div>

            <!-- Change password -->
            <div class="form-card" style="max-width:none;">
                <h3 style="margin-bottom:1.2rem;">Change Password</h3>
                <?php if (!empty($pwErrors)): ?>
                    <div class="alert alert-error">
                        <?php foreach ($pwErrors as $pe): ?><div>• <?= e($pe) ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="profile.php" data-form="change_password">
                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control"
                               placeholder="Your current password"
                               data-validate="required" data-label="Current password">
                    </div>
                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" id="new_password" class="form-control"
                               placeholder="Min. 6 characters"
                               data-validate="required|minlength:6" data-label="New password">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_new" class="form-control"
                               placeholder="Repeat new password"
                               data-validate="required|match:new_password" data-label="Confirm password">
                    </div>
                    <button type="submit" name="change_password" class="btn btn-secondary">🔐 Change Password</button>
                </form>

                <!-- Account info -->
                <div style="margin-top:2rem;padding-top:1.5rem;border-top:1px solid var(--navy-4);">
                    <h4 style="margin-bottom:.8rem;">Account Info</h4>
                    <div style="font-size:.85rem;color:var(--gray-3);display:flex;flex-direction:column;gap:.4rem;">
                        <span>👤 Username: <strong style="color:var(--white);">@<?= e($profileUser['username']) ?></strong></span>
                        <span>📧 Email: <strong style="color:var(--white);"><?= e($profileUser['email']) ?></strong></span>
                        <span>📅 Member since: <strong style="color:var(--white);"><?= date('F j, Y', strtotime($profileUser['created_at'])) ?></strong></span>
                    </div>
                    <div style="margin-top:1.2rem;">
                        <a href="logout.php" class="btn btn-danger btn-sm">🚪 Logout</a>
                    </div>
                </div>
            </div>

        </div>
    </div>
    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>
