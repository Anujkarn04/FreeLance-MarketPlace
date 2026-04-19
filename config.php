<?php
// ============================================
//  config.php — Database Configuration
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Default XAMPP user
define('DB_PASS', '');            // Default XAMPP has no password
define('DB_NAME', 'freelance_marketplace');

define('SITE_NAME', 'FreelanceHub');
define('SITE_URL',  'http://localhost/freelance_marketplace');
define('UPLOAD_PATH', __DIR__ . '/uploads/');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Create MySQLi connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die('
    <div style="font-family:sans-serif;padding:40px;text-align:center;">
        <h2 style="color:#e74c3c;">⚠️ Database Connection Failed</h2>
        <p>' . $conn->connect_error . '</p>
        <p>Please check your <code>config.php</code> credentials and ensure MySQL is running.</p>
    </div>
    ');
}

// Set charset to prevent encoding issues
$conn->set_charset('utf8mb4');

// ============================================
//  Helper Functions
// ============================================

/**
 * Sanitize output to prevent XSS
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a URL
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Require login — redirect to login page if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        redirect(SITE_URL . '/login.php');
    }
}

/**
 * Get current logged-in user data
 */
function getCurrentUser($conn) {
    if (!isLoggedIn()) return null;
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Flash message: set or get
 */
function flash($key, $message = null, $type = 'success') {
    if ($message !== null) {
        $_SESSION['flash'][$key] = ['msg' => $message, 'type' => $type];
    } else {
        if (isset($_SESSION['flash'][$key])) {
            $flash = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $flash;
        }
        return null;
    }
}

/**
 * Display flash message HTML
 */
function showFlash($key) {
    $flash = flash($key);
    if ($flash) {
        $cls = ($flash['type'] === 'error') ? 'alert-error' : (($flash['type'] === 'warning') ? 'alert-warning' : 'alert-success');
        echo '<div class="alert ' . $cls . '">' . e($flash['msg']) . '</div>';
    }
}

/**
 * Format price to display
 */
function formatPrice($price) {
    return '$' . number_format($price, 2);
}

/**
 * Time ago formatting
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60)     return 'Just now';
    if ($diff < 3600)   return floor($diff/60) . ' min ago';
    if ($diff < 86400)  return floor($diff/3600) . ' hr ago';
    if ($diff < 604800) return floor($diff/86400) . ' days ago';
    return date('M j, Y', $time);
}

/**
 * Count unread messages for current user
 */
function countUnreadMessages($conn) {
    if (!isLoggedIn()) return 0;
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row['cnt'];
}
?>
