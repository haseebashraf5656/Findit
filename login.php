<?php
// Include auth initialization
require_once 'includes/auth.php';
require_once 'config/database.php';

// Handle user logout
if (isset($_GET['logout'])) {
    if ($_GET['logout'] == 'user') {
        unset($_SESSION['user_id']);
        unset($_SESSION['user_name']);
        unset($_SESSION['user_email']);
        set_flash_message('success', 'You have been successfully logged out.');
    } elseif ($_GET['logout'] == 'admin') {
        unset($_SESSION['admin_id']);
        unset($_SESSION['admin_username']);
        set_flash_message('success', 'Admin session ended.');
    }
    header("Location: login.php");
    exit;
}

// Redirect if already logged in
if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Secure login
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];

                set_flash_message('success', 'Welcome back, ' . $user['name'] . '!');
                header("Location: dashboard.php");
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Include header
require_once 'includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-header">
        <h2>Log In to FINDIT</h2>
        <p>Reconnect with your items on campus</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <div class="form-group">
            <label for="email">University Email</label>
            <input type="email" name="email" id="email" class="form-control" placeholder="your.name@university.edu" value="<?php echo htmlspecialchars($email); ?>" required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">Log In</button>
    </form>

    <div class="auth-footer">
        Don't have an account? <a href="register.php">Register here</a>
    </div>
</div>

<?php
// Include footer
require_once 'includes/footer.php';
?>
