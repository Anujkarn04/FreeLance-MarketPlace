<?php
// delete_service.php — Delete a Service
require_once 'config.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(SITE_URL . '/my_services.php');

// Only allow owner to delete
$stmt = $conn->prepare("SELECT id, image FROM services WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $_SESSION['user_id']);
$stmt->execute();
$service = $stmt->get_result()->fetch_assoc();

if (!$service) {
    flash('my_services', 'Service not found or access denied.', 'error');
    redirect(SITE_URL . '/my_services.php');
}

// Delete the image file if it's not the default
if ($service['image'] !== 'default_service.png') {
    $imgPath = UPLOAD_PATH . 'service_images/' . $service['image'];
    if (file_exists($imgPath)) @unlink($imgPath);
}

// Delete from database (CASCADE will remove reviews/orders)
$del = $conn->prepare("DELETE FROM services WHERE id = ? AND user_id = ?");
$del->bind_param("ii", $id, $_SESSION['user_id']);
$del->execute();

flash('my_services', 'Service deleted successfully.');
redirect(SITE_URL . '/my_services.php');
