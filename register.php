<?php
// register.php — User Registration
require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) redirect(SITE_URL . '/dashboard.php');

$pageTitle = 'Create Account';
$errors    = [];
$formData  = ['username'=>'','email'=>'','full_name'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect & sanitize
    $username  = trim($_POST['username']  ?? '');
    $email     = trim($_POST['email']     ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $password  = $_POST['password']       ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    $formData = compact('username','email','full_name');

    // Server-side validation
    if (empty($username))                        $errors[] = 'Username is required.';
    elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) $errors[] = 'Username: 3–30 chars,
    letters/numbers/underscores only.';

    if (empty($email))                           $errors[] = 'Email is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';

    if (empty($full_name))                       $errors[] = 'Full name is required.';

    if (strlen($password) < 6)                   $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm)                  $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        // Check uniqueness
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Username or email already exists. Please choose another.';
        } else {
            // Hash password & insert
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt2  = $conn->prepare("INSERT INTO users (username, email, password, full_name) VALUES (?,?,?,?)");
            $stmt2->bind_param("ssss", $username, $email, $hashed, $full_name);

            if ($stmt2->execute()) {
                $userId = $conn->insert_id;
                $_SESSION['user_id']   = $userId;
                $_SESSION['username']  = $username;
                flash('dashboard', 'Welcome to FreelanceHub, ' . $full_name . '! 🎉');
                redirect(SITE_URL . '/dashboard.php');
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="auth-page">
    <div class="form-card" style="width:100%;">
        <div class="auth-logo">⚡ FreelanceHub</div>
        <h2 style="text-align:center;margin-bottom:.3rem;">Create your account</h2>
        <p style="text-align:center;margin-bottom:1.5rem;">Join thousands of freelancers & clients</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?>
                    <div>• <?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST" data-form="register">
            <div class="form-group">
                <label class="form-label" for="full_name">Full Name <span class="req">*</span></label>
                <input type="text" id="full_name" name="full_name" class="form-control"
                       value="<?= e($formData['full_name']) ?>" placeholder="e.g. John Smith"
                       data-validate="required|minlength:2" data-label="Full name">
            </div>

            <div class="form-group">
                <label class="form-label" for="username">Username <span class="req">*</span></label>
                <input type="text" id="username" name="username" class="form-control"
                       value="<?= e($formData['username']) ?>" placeholder="e.g. john_dev"
                       data-validate="required|username" data-label="Username">
                <span class="form-hint">Letters, numbers, underscores. 3–30 chars.</span>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email Address <span class="req">*</span></label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= e($formData['email']) ?>" placeholder="you@example.com"
                       data-validate="required|email" data-label="Email">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="password">Password <span class="req">*</span></label>
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="Min. 6 characters"
                           data-validate="required|minlength:6" data-label="Password">
                </div>
                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirm Password <span class="req">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                           placeholder="Repeat password"
                           data-validate="required|match:password" data-label="Confirm password">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">Create Account</button>
        </form>

        <p class="auth-switch">
            Already have an account? <a href="login.php">Log in →</a>
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
