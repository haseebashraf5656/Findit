<?php
// Include auth, database, and header
require_once '../includes/auth.php';
require_once '../config/database.php';

// Force admin login
require_admin_login();

// Handle Post Deletion
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $delete_item_id = (int)$_GET['id'];
    try {
        // Find and delete the uploaded image file if it exists
        $stmt = $pdo->prepare("SELECT image_path FROM items WHERE id = ?");
        $stmt->execute([$delete_item_id]);
        $item = $stmt->fetch();

        if ($item) {
            if (!empty($item['image_path']) && file_exists('../' . $item['image_path'])) {
                unlink('../' . $item['image_path']);
            }

            $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
            $stmt->execute([$delete_item_id]);
            
            set_flash_message('success', 'Posting has been successfully deleted.');
        } else {
            set_flash_message('error', 'Posting not found.');
        }
    } catch (PDOException $e) {
        set_flash_message('error', 'Error deleting posting: ' . $e->getMessage());
    }
    header("Location: posts.php");
    exit;
}

$items = [];
try {
    // Fetch all postings
    $stmt = $pdo->query("
        SELECT i.*, c.name as category_name, u.name as publisher_name 
        FROM items i 
        JOIN categories c ON i.category_id = c.id 
        JOIN users u ON i.user_id = u.id 
        ORDER BY i.created_at DESC
    ");
    $items = $stmt->fetchAll();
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
            <a href="users.php">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                Manage Users
            </a>
            <a href="posts.php" class="active">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="9" y1="3" x2="9" y2="21"></line></svg>
                Manage Posts
            </a>
        </nav>
    </aside>

    <!-- Main Content Panel -->
    <section class="admin-main-panel">
        <div class="section-header">
            <h2 class="section-title">Manage Postings</h2>
            <span style="font-size: 0.9rem; color: var(--text-muted); font-weight: 500;">
                <?php echo count($items); ?> post(s) found
            </span>
        </div>

        <?php if (empty($items)): ?>
            <div style="padding: 4rem 2rem; border: 1px dashed var(--border); border-radius: var(--radius-md); text-align: center; color: var(--text-muted); background-color: var(--bg-sec);">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem;"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="9" y1="3" x2="9" y2="21"></line></svg>
                <h3>No postings listed</h3>
                <p style="margin-top: 0.5rem;">There are currently no reports published on the system.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item Title</th>
                            <th>Type</th>
                            <th>Category</th>
                            <th>Reporter</th>
                            <th>Date Created</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($item['title']); ?></div>
                                    <div style="font-size: 0.8rem; color: var(--text-muted);"><?php echo htmlspecialchars($item['location']); ?></div>
                                </td>
                                <td>
                                    <?php if ($item['type'] == 'lost'): ?>
                                        <span class="badge-status" style="background-color: var(--danger-light); color: var(--danger);">Lost</span>
                                    <?php else: ?>
                                        <span class="badge-status" style="background-color: var(--primary-light); color: var(--primary);">Found</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                                <td><?php echo htmlspecialchars($item['publisher_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($item['created_at'])); ?></td>
                                <td>
                                    <?php if ($item['status'] == 'active'): ?>
                                        <span class="badge-status badge-status-active">Active</span>
                                    <?php else: ?>
                                        <span class="badge-status badge-status-returned">Returned</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 0.5rem; justify-content: flex-end;">
                                        <a href="../details.php?id=<?php echo $item['id']; ?>" class="btn btn-secondary btn-sm" target="_blank" title="Preview item page">View</a>
                                        <a href="posts.php?action=delete&id=<?php echo $item['id']; ?>" 
                                           class="btn btn-danger btn-sm btn-confirm-delete" 
                                           data-confirm-message="Are you sure you want to permanently delete this posting? This will remove all image files and communication history.">
                                           Delete
                                        </a>
                                    </div>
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
