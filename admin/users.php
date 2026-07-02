<?php
// Include auth, database, and header
require_once '../includes/auth.php';
require_once '../config/database.php';

// Force admin login
require_admin_login();

// Handle User Deletion
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $delete_user_id = (int)$_GET['id'];
    try {
        // 1. Find all image files uploaded by this user and delete them from disk
        $stmt = $pdo->prepare("SELECT image_path FROM items WHERE user_id = ?");
        $stmt->execute([$delete_user_id]);
        $items = $stmt->fetchAll();
        foreach ($items as $item) {
            if (!empty($item['image_path']) && file_exists('../' . $item['image_path'])) {
                unlink('../' . $item['image_path']);
            }
        }

        // 2. Delete the user (cascading deletes will handle database rows for items & messages)
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$delete_user_id]);
        
        set_flash_message('success', 'Student account and all associated postings have been deleted.');
    } catch (PDOException $e) {
        set_flash_message('error', 'Error deleting user: ' . $e->getMessage());
    }
    header("Location: users.php");
    exit;
}

$students = [];
try {
    // Fetch all students and count their posts
    $stmt = $pdo->query("
        SELECT u.id, u.name, u.email, u.phone, u.created_at, COUNT(i.id) as posts_count
        FROM users u
        LEFT JOIN items i ON u.id = i.user_id
        GROUP BY u.id
        ORDER BY u.name ASC
    ");
    $students = $stmt->fetchAll();
} catch (PDOException $e) {
    set_flash_message('error', 'Database error: ' . $e->getMessage());
}

require_once '../includes/header.php';
?>

<div class="admin-grid">
    <!-- Admin Sidebar -->
    <aside class="admin-sidebar">
        <div class="admin-sidebar-header">
            <h3>FINDIT ADMIN</h3>
            <span>Control Center</span>
        </div>
        <nav class="admin-menu">
            <a href="dashboard.php">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9"></rect><rect x="14" y="3" width="7" height="5"></rect><rect x="14" y="12" width="7" height="9"></rect><rect x="3" y="16" width="7" height="5"></rect></svg>
                Admin Dashboard
            </a>
            <a href="users.php" class="active">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                Manage Users
            </a>
            <a href="posts.php">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="9" y1="3" x2="9" y2="21"></line></svg>
                Manage Posts
            </a>
        </nav>
    </aside>

    <!-- Main Content Panel -->
    <section class="admin-main-panel">
        <div class="section-header">
            <h2 class="section-title">Manage Students</h2>
            <span style="font-size: 0.9rem; color: var(--text-muted); font-weight: 500;">
                <?php echo count($students); ?> student(s) registered
            </span>
        </div>

        <?php if (empty($students)): ?>
            <div style="padding: 4rem 2rem; border: 1px dashed var(--border); border-radius: var(--radius-md); text-align: center; color: var(--text-muted); background-color: var(--bg-sec);">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                <h3>No students found</h3>
                <p style="margin-top: 0.5rem;">There are currently no student accounts registered in the database.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Email Address</th>
                            <th>Phone Number</th>
                            <th>Total Posts</th>
                            <th>Joined Date</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td>
                                    <span class="avatar-initials">
                                        <?php 
                                        $parts = explode(' ', $student['name']);
                                        $initials = '';
                                        foreach ($parts as $p) {
                                            $initials .= strtoupper(substr($p, 0, 1));
                                        }
                                        echo htmlspecialchars(substr($initials, 0, 2));
                                        ?>
                                    </span>
                                    <span style="margin-left: 0.5rem; font-weight: 600;">#<?php echo $student['id']; ?></span>
                                </td>
                                <td><strong style="color: var(--text-main);"><?php echo htmlspecialchars($student['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo htmlspecialchars($student['phone']); ?></td>
                                <td><span class="badge-status badge-status-active" style="font-weight: 600;"><?php echo (int)$student['posts_count']; ?> posts</span></td>
                                <td><?php echo date('M d, Y', strtotime($student['created_at'])); ?></td>
                                <td style="text-align: right;">
                                    <a href="users.php?action=delete&id=<?php echo $student['id']; ?>" 
                                       class="btn btn-danger btn-sm btn-confirm-delete" 
                                       data-confirm-message="WARNING: Deleting this student will permanently remove their profile, all their active/returned lost & found listings, and all their messages. Do you wish to proceed?">
                                       Delete Account
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php
// Include footer
require_once '../includes/footer.php';
?>
