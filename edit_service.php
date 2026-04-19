<?php
// edit_service.php — Edit Existing Service
require_once 'config.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(SITE_URL . '/my_services.php');

// Fetch service — ensure it belongs to current user
$stmt = $conn->prepare("SELECT * FROM services WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $_SESSION['user_id']);
$stmt->execute();
$service = $stmt->get_result()->fetch_assoc();
if (!$service) {
    flash('my_services', 'Service not found or access denied.', 'error');
    redirect(SITE_URL . '/my_services.php');
}

$pageTitle  = 'Edit Service';
$errors     = [];
$formData   = $service;
$categories = $conn->query("SELECT * FROM categories");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title']         ?? '');
    $description = trim($_POST['description']   ?? '');
    $price       = (float)($_POST['price']      ?? 0);
    $delivery    = (int)($_POST['delivery_days'] ?? 3);
    $category_id = (int)($_POST['category_id']  ?? 1);
    $status      = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';

    $formData = array_merge($formData, compact('title','description','price','category_id','status') +
     ['delivery_days' => $delivery]);

    if (strlen($title) < 10)       $errors[] = 'Title must be at least 10 characters.';
    if (strlen($description) < 50) $errors[] = 'Description must be at least 50 characters.';
    if ($price <= 0)               $errors[] = 'Price must be greater than 0.';
    if ($delivery < 1)             $errors[] = 'Delivery days must be at least 1.';

    // Image upload
    $imageName = $service['image'];
    if (!empty($_FILES['image']['name'])) {
        $file    = $_FILES['image'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (!in_array($ext, $allowed)) {
            $errors[] = 'Image must be JPG, PNG, GIF, or WEBP.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image must be under 2MB.';
        } else {
            $newImg = 'svc_' . time() . '_' . $_SESSION['user_id'] . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], UPLOAD_PATH . 'service_images/' . $newImg)) {
                // Remove old image if not default
                if ($imageName !== 'default_service.png') {
                    @unlink(UPLOAD_PATH . 'service_images/' . $imageName);
                }
                $imageName = $newImg;
            }
        }
    }

    if (empty($errors)) {
        $upd = $conn->prepare("
            UPDATE services SET title=?, description=?, price=?, delivery_days=?,
                category_id=?, image=?, status=?, updated_at=NOW()
            WHERE id=? AND user_id=?
        ");
        $upd->bind_param("ssdisiiii", $title, $description, $price, $delivery, $category_id, $imageName, $status,
         $id, $_SESSION['user_id']);
        if ($upd->execute()) {
            flash('service_detail','Service updated successfully! ✅');
            redirect(SITE_URL . '/service_detail.php?id=' . $id);
        } else {
            $errors[] = 'Update failed. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<div class="page-hero">
    <div class="container">
        <div class="breadcrumb">
            <a href="dashboard.php">Dashboard</a>
            <span class="breadcrumb-sep">›</span>
            <a href="my_services.php">My Services</a>
            <span class="breadcrumb-sep">›</span>
            <span>Edit</span>
        </div>
        <h1>Edit Service</h1>
        <p>Update your service details</p>
    </div>
</div>

<div class="container">
    <div class="form-card form-card-wide">

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?><div>• <?= e($err) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="edit_service.php?id=<?= $id ?>" method="POST" enctype="multipart/form-data" data-form="edit_service">

            <div class="form-group">
                <label class="form-label">Service Title <span class="req">*</span></label>
                <input type="text" name="title" class="form-control"
                       value="<?= e($formData['title']) ?>"
                       data-validate="required|minlength:10" data-label="Title" data-maxchars="200">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-control">
                        <?php $categories->data_seek(0); while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?= $cat['id'] ?>"
                                <?= $formData['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                <?= $cat['icon'] ?> <?= e($cat['name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="active"   <?= $formData['status']==='active'   ? 'selected' : '' ?>>
                            ✅ Active</option>
                        <option value="inactive" <?= $formData['status']==='inactive' ? 'selected' : '' ?>>
                            ⏸ Inactive</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Price (USD $) <span class="req">*</span></label>
                    <input type="number" name="price" class="form-control"
                           step="0.01" min="1" value="<?= e($formData['price']) ?>"
                           data-validate="required|min:1" data-label="Price">
                </div>
                <div class="form-group">
                    <label class="form-label">Delivery Days</label>
                    <input type="number" name="delivery_days" class="form-control"
                           min="1" max="90" value="<?= e($formData['delivery_days']) ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Description <span class="req">*</span></label>
                <textarea name="description" class="form-control" rows="8"
                          data-validate="required|minlength:50" data-label="Description"
                          data-maxchars="2000"><?= e($formData['description']) ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Update Image (optional)</label>
                <?php if ($formData['image'] !== 'default_service.png'): ?>
                    <img src="<?= SITE_URL ?>/uploads/service_images/<?= e($formData['image']) ?>"
                         style="width:100%;max-height:160px;object-fit:cover;border-radius:8px;margin-bottom:
                         .7rem;">
                <?php endif; ?>
                <input type="file" name="image" class="form-control" accept="image/*"
                       data-preview="imgPreview" style="padding:10px;">
                <img id="imgPreview" src="" style="display:none;width:100%;max-height:200px;object-fit:cover;
                border-radius:8px;margin-top:.7rem;">
            </div>

            <div style="display:flex;gap:1rem;flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                <a href="service_detail.php?id=<?= $id ?>" class="btn btn-secondary">Cancel</a>
                <a href="delete_service.php?id=<?= $id ?>" class="btn btn-danger" style="margin-left:auto;"
                   data-confirm="Delete this service permanently?">🗑 Delete</a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
