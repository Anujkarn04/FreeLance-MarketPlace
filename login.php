<?php
// login.php — User Login
require_once 'config.php';

if (isLoggedIn()) redirect(SITE_URL . '/dashboard.php');

$pageTitle = 'Login';
$error     = '';
$email     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        // Use prepared statement to prevent SQL injection
        $stmt = $conn->prepare("SELECT id, username, password, full_name FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if ($user && password_verify($password, $user['password'])) {
            // Login successful — store in session
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            flash('dashboard', 'Welcome back, ' . $user['full_name'] . '! 👋');

            // Redirect to intended page if set
            $redirect = $_SESSION['redirect_after_login'] ?? (SITE_URL . '/dashboard.php');
            unset($_SESSION['redirect_after_login']);
            redirect($redirect);
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<div class="auth-page">
    <div class="form-card" style="width:100%;">
        <div class="auth-logo">⚡ FreelanceHub</div>
        <h2 style="text-align:center;margin-bottom:.3rem;">Welcome back</h2>
        <p style="text-align:center;margin-bottom:1.5rem;">Sign in to your account</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php showFlash('auth'); ?>

        <!-- Demo credentials hint -->
        <div class="alert alert-info" style="font-size:.82rem;">
            <strong>🧪 Demo accounts:</strong><br>
            john@example.com / password123 (Seller)<br>
            sara@example.com / password123 (Seller)<br>
            mike@example.com / password123 (Buyer)
        </div>

        <form action="login.php" method="POST" data-form="login">
            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= e($email) ?>" placeholder="you@example.com"
                       data-validate="required|email" data-label="Email">
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control"
                       placeholder="Your password"
                       data-validate="required" data-label="Password">
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg">Sign In</button>
        </form>

        <p class="auth-switch">
            Don't have an account? <a href="register.php">Register for free →</a>
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
