<?php
// Include auth, database, and header
require_once 'includes/auth.php';
require_once 'config/database.php';

// Force student login
require_login();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch current user details
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        set_flash_message('error', 'User not found.');
        header("Location: login.php?logout=user");
        exit;
    }
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

$total_unread_count = get_unread_messages_count($user_id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($phone)) {
        $error = 'Name, Email, and Phone fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            // Check if email is taken by another user
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            
            if ($stmt->fetch()) {
                $error = 'This email address is already registered by another user.';
            } else {
                // Update basic profile details
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
                $stmt->execute([$name, $email, $phone, $user_id]);
                
                // Update session variables
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;

                // Handle password update if provided
                if (!empty($new_password)) {
                    if (strlen($new_password) < 6) {
                        $error = 'New password must be at least 6 characters long.';
                    } elseif ($new_password !== $confirm_password) {
                        $error = 'New passwords do not match.';
                    } else {
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $stmt->execute([$hashed_password, $user_id]);
                        $success = 'Profile and password updated successfully!';
                    }
                } else {
                    $success = 'Profile details updated successfully!';
                }

                if (empty($error)) {
                    set_flash_message('success', $success);
                    header("Location: profile.php");
                    exit;
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<div class="dashboard-grid">
    <!-- Sidebar -->
    <aside class="sidebar-card">
        <div class="user-profile-summary">
            <div class="profile-avatar">
                <?php 
                $name_parts = explode(' ', $_SESSION['user_name']);
                $initials = '';
                foreach ($name_parts as $part) {
                    $initials .= strtoupper(substr($part, 0, 1));
                }
                echo htmlspecialchars(substr($initials, 0, 2));
                ?>
            </div>
            <h3><?php echo htmlspecialchars($_SESSION['user_name']); ?></h3>
            <p><?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
        </div>
        
        <nav class="sidebar-menu">
            <a href="dashboard.php?tab=listings">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="9" y1="3" x2="9" y2="21"></line></svg>
                My Listings
            </a>
            <a href="dashboard.php?tab=messages">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                Messages Center
                <?php if ($total_unread_count > 0): ?>
                    <span class="sidebar-unread-badge"><?php echo $total_unread_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="profile.php" class="active">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                Profile Settings
            </a>
        </nav>
    </aside>

    <!-- Main Content Area -->
    <section class="dashboard-main-content">
        <div class="section-header">
            <h2 class="section-title">Profile Settings</h2>
        </div>

        <div style="background-color: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-md); padding: 2rem; box-shadow: var(--shadow-sm);">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form action="profile.php" method="POST">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" name="name" id="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">University Email</label>
                        <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" name="phone" id="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                    </div>
                </div>

                <hr style="border: 0; border-top: 1px solid var(--border); margin: 2rem 0;">
                
                <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 1.25rem;">Change Password (Leave blank to keep current)</h3>

                <div class="form-row">
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" name="new_password" id="new_password" class="form-control" placeholder="••••••••">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="••••••••">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="margin-top: 1.5rem;">Save Changes</button>
            </form>
        </div>
    </section>
</div>

<?php
// Include footer
require_once 'includes/footer.php';
?>
