<?php
// Include auth, database, and header
require_once '../includes/auth.php';
require_once '../config/database.php';

// Force admin login
require_admin_login();

$stats = [
    'users' => 0,
    'posts' => 0,
    'lost' => 0,
    'found' => 0,
    'returned' => 0
];
$recent_users = [];
$recent_items = [];

try {
    // 1. Fetch Stats
    $stats['users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stats['posts'] = $pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();
    $stats['lost'] = $pdo->query("SELECT COUNT(*) FROM items WHERE type = 'lost'")->fetchColumn();
    $stats['found'] = $pdo->query("SELECT COUNT(*) FROM items WHERE type = 'found'")->fetchColumn();
    $stats['returned'] = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'returned'")->fetchColumn();

    // 2. Fetch Recent Users (latest 5)
    $stmt = $pdo->query("SELECT id, name, email, created_at FROM users ORDER BY created_at DESC LIMIT 5");
    $recent_users = $stmt->fetchAll();

    // 3. Fetch Recent Items (latest 5)
    $stmt = $pdo->query("
        SELECT i.id, i.title, i.type, i.status, i.created_at, u.name as owner_name 
        FROM items i 
        JOIN users u ON i.user_id = u.id 
        ORDER BY i.created_at DESC 
        LIMIT 5
    ");
    $recent_items = $stmt->fetchAll();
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
            <a href="dashboard.php" class="active">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9"></rect><rect x="14" y="3" width="7" height="5"></rect><rect x="14" y="12" width="7" height="9"></rect><rect x="3" y="16" width="7" height="5"></rect></svg>
                Admin Dashboard
            </a>
            <a href="users.php">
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
            <h2 class="section-title">System Statistics</h2>
        </div>

        <!-- Metric Cards -->
        <div class="admin-stats-grid">
            <div class="admin-stat-card">
                <div class="admin-stat-val"><?php echo $stats['users']; ?></div>
                <div class="admin-stat-lbl">Registered Students</div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-val" style="color: var(--primary);"><?php echo $stats['lost']; ?></div>
                <div class="admin-stat-lbl">Lost Postings</div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-val" style="color: var(--secondary);"><?php echo $stats['found']; ?></div>
                <div class="admin-stat-lbl">Found Postings</div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-val" style="color: var(--success);"><?php echo $stats['returned']; ?></div>
                <div class="admin-stat-lbl">Items Returned</div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 1rem;">
            <!-- Recent Users Table -->
            <div>
                <h3 style="font-size: 1.2rem; font-weight: 600; margin-bottom: 1rem; color: #0f172a;">Recent Student Registrations</h3>
                <?php if (empty($recent_users)): ?>
                    <div style="padding: 2rem; border: 1px dashed var(--border); border-radius: var(--radius-md); text-align: center; color: var(--text-muted);">
                        No students registered yet.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Registered Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_users as $user): ?>
                                    <tr>
                                        <td>
                                            <div style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($user['name']); ?></div>
                                            <div style="font-size: 0.8rem; color: var(--text-muted);"><?php echo htmlspecialchars($user['email']); ?></div>
                                        </td>
                                        <td style="font-size: 0.85rem;"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Posts Table -->
            <div>
                <h3 style="font-size: 1.2rem; font-weight: 600; margin-bottom: 1rem; color: #0f172a;">Recent Lost & Found Reports</h3>
                <?php if (empty($recent_items)): ?>
                    <div style="padding: 2rem; border: 1px dashed var(--border); border-radius: var(--radius-md); text-align: center; color: var(--text-muted);">
                        No postings made yet.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Item Title</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_items as $item): ?>
                                    <tr>
                                        <td>
                                            <div style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($item['title']); ?></div>
                                            <div style="font-size: 0.8rem; color: var(--text-muted);">By: <?php echo htmlspecialchars($item['owner_name']); ?></div>
                                        </td>
                                        <td>
                                            <?php if ($item['status'] == 'returned'): ?>
                                                <span class="badge-status badge-status-returned">Returned</span>
                                            <?php elseif ($item['type'] == 'lost'): ?>
                                                <span class="badge-status" style="background-color: var(--danger-light); color: var(--danger);">Lost</span>
                                            <?php else: ?>
                                                <span class="badge-status" style="background-color: var(--primary-light); color: var(--primary);">Found</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<?php
// Include footer
require_once '../includes/footer.php';
?>
