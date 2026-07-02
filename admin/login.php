<?php
// Include auth initialization
require_once '../includes/auth.php';
require_once '../config/database.php';

// Redirect if already logged in as admin
if (is_admin_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$username = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                // Secure session initialization
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];

                set_flash_message('success', 'Admin session started successfully.');
                header("Location: dashboard.php");
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Include header (will adapt to admin path automatically)
require_once '../includes/header.php';
?>

<div class="admin-login-wrapper">
    <div style="text-align: center; margin-bottom: 2rem;">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #0f172a; margin-bottom: 0.5rem;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
        <h2 style="font-size: 1.8rem; font-weight: 700; color: #0f172a;">Admin Control Panel</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem;">Authorized personnel login only</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <div class="form-group">
            <label for="username">Admin Username</label>
            <input type="text" name="username" id="username" class="form-control" placeholder="username" value="<?php echo htmlspecialchars($username); ?>" required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem; background-color: #0f172a; border-color: #0f172a;">Log In As Admin</button>
    </form>

    <div style="text-align: center; margin-top: 1.5rem; font-size: 0.85rem;">
        <a href="../index.php" style="color: var(--text-muted);">← Back to Student Portal</a>
    </div>
</div>

<?php
// Include footer (will adapt to admin path automatically)
require_once '../includes/footer.php';
?>
