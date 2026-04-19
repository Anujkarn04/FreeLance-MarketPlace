<?php
// create_service.php — Post New Service
require_once 'config.php';
requireLogin();

$pageTitle = 'Post a Service';
$errors    = [];
$formData  = ['title'=>'','description'=>'','price'=>'','delivery_days'=>'3','category_id'=>'1'];

$categories = $conn->query("SELECT * FROM categories");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title        = trim($_POST['title']        ?? '');
    $description  = trim($_POST['description']  ?? '');
    $price        = (float)($_POST['price']     ?? 0);
    $delivery     = (int)($_POST['delivery_days'] ?? 3);
    $category_id  = (int)($_POST['category_id'] ?? 1);

    $formData = compact('title','description','price','delivery_days','category_id') + ['delivery_days' => $delivery];

    // Validation
    if (strlen($title) < 10)          $errors[] = 'Title must be at least 10 characters.';
    if (strlen($title) > 200)         $errors[] = 'Title must not exceed 200 characters.';
    if (strlen($description) < 50)    $errors[] = 'Description must be at least 50 characters.';
    if ($price <= 0)                  $errors[] = 'Price must be greater than 0.';
    if ($price > 99999)               $errors[] = 'Price must be less than $99,999.';
    if ($delivery < 1 || $delivery > 90) $errors[] = 'Delivery days must be between 1 and 90.';

    // Image upload
    $imageName = 'default_service.png';
    if (!empty($_FILES['image']['name'])) {
        $file    = $_FILES['image'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (!in_array($ext, $allowed)) {
            $errors[] = 'Image must be JPG, PNG, GIF, or WEBP.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image must be under 2MB.';
        } else {
            $imageName = 'svc_' . time() . '_' . $_SESSION['user_id'] . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], UPLOAD_PATH . 'service_images/' . $imageName)) {
                $errors[] = 'Failed to upload image.';
                $imageName = 'default_service.png';
            }
        }
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("
            INSERT INTO services (user_id, category_id, title, description, price, delivery_days, image)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iissdis", $_SESSION['user_id'], $category_id, $title, $description, $price, $delivery, $imageName);
        if ($stmt->execute()) {
            $newId = $conn->insert_id;
            flash('service_created', 'Your service has been posted successfully! 🎉');
            redirect(SITE_URL . '/service_detail.php?id=' . $newId);
        } else {
            $errors[] = 'Failed to create service. Please try again.';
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
            <span>Post New Service</span>
        </div>
        <h1>Post a New Service</h1>
        <p>Tell buyers what you can do for them</p>
    </div>
</div>

<div class="container">
    <div class="form-card form-card-wide">

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?>
                    <div>• <?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php showFlash('service_created'); ?>

        <form action="create_service.php" method="POST" enctype="multipart/form-data" data-form="create_service">

            <div class="form-group">
                <label class="form-label" for="title">Service Title <span class="req">*</span></label>
                <input type="text" id="title" name="title" class="form-control"
                       placeholder="e.g. I will build a responsive PHP website for you"
                       value="<?= e($formData['title']) ?>"
                       data-validate="required|minlength:10|maxlength:200"
                       data-label="Title" data-maxchars="200">
                <span class="form-hint">Start with "I will…" for best results.</span>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="category_id">Category <span class="req">*</span></label>
                    <select id="category_id" name="category_id" class="form-control">
                        <?php
                        $categories->data_seek(0);
                        while ($cat = $categories->fetch_assoc()):
                        ?>
                            <option value="<?= $cat['id'] ?>"
                                <?= $formData['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                <?= $cat['icon'] ?> <?= e($cat['name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="delivery_days">Delivery Days <span class="req">*</span></label>
                    <input type="number" id="delivery_days" name="delivery_days" class="form-control"
                           min="1" max="90" value="<?= e($formData['delivery_days'] ?? 3) ?>"
                           data-validate="required|min:1" data-label="Delivery days">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="price">Starting Price (USD $) <span class="req">*</span></label>
                <input type="number" id="price" name="price" class="form-control"
                       step="0.01" min="1" max="99999"
                       placeholder="e.g. 49.99"
                       value="<?= e($formData['price']) ?>"
                       data-validate="required|min:1" data-label="Price">
            </div>

            <div class="form-group">
                <label class="form-label" for="description">Description <span class="req">*</span></label>
                <textarea id="description" name="description" class="form-control"
                          rows="8" placeholder="Describe your service in detail. What will buyers get? What do you need from them? What are your qualifications?"
                          data-validate="required|minlength:50"
                          data-label="Description" data-maxchars="2000"><?= e($formData['description']) ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="image">Service Image (optional)</label>
                <input type="file" id="image" name="image" class="form-control"
                       accept="image/*" data-preview="imgPreview" style="padding:10px;">
                <span class="form-hint">JPG, PNG, WEBP. Max 2MB. Recommended: 1280×720.</span>
                <img id="imgPreview" src="" alt="Preview"
                     style="display:none;width:100%;max-height:200px;object-fit:cover;border-radius:8px;margin-top:.7rem;">
            </div>

            <div style="display:flex;gap:1rem;flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary btn-lg">🚀 Post Service</button>
                <a href="my_services.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
