<?php
// Include auth, database, and header
require_once 'includes/auth.php';
require_once 'config/database.php';

// Force student to be logged in
require_login();

$user_id = $_SESSION['user_id'];
$tab = $_GET['tab'] ?? 'listings';
$total_unread_count = get_unread_messages_count($user_id);

// Handle Action: Mark as Returned
if (isset($_GET['action']) && $_GET['action'] == 'mark_returned' && isset($_GET['id'])) {
    $item_id = (int)$_GET['id'];
    try {
        // Double check ownership
        $stmt = $pdo->prepare("SELECT id FROM items WHERE id = ? AND user_id = ?");
        $stmt->execute([$item_id, $user_id]);
        $item = $stmt->fetch();

        if ($item) {
            $stmt = $pdo->prepare("UPDATE items SET status = 'returned' WHERE id = ?");
            $stmt->execute([$item_id]);
            set_flash_message('success', 'Item has been successfully marked as Returned!');
        } else {
            set_flash_message('error', 'Item not found or unauthorized access.');
        }
    } catch (PDOException $e) {
        set_flash_message('error', 'Error updating item: ' . $e->getMessage());
    }
    header("Location: dashboard.php?tab=listings");
    exit;
}

// Handle Action: Delete Item
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $item_id = (int)$_GET['id'];
    try {
        // Double check ownership and get image path to delete it
        $stmt = $pdo->prepare("SELECT image_path FROM items WHERE id = ? AND user_id = ?");
        $stmt->execute([$item_id, $user_id]);
        $item = $stmt->fetch();

        if ($item) {
            // Delete image file if it exists
            if (!empty($item['image_path']) && file_exists($item['image_path'])) {
                unlink($item['image_path']);
            }
            
            // Delete record
            $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
            $stmt->execute([$item_id]);
            set_flash_message('success', 'Post has been successfully deleted.');
        } else {
            set_flash_message('error', 'Item not found or unauthorized access.');
        }
    } catch (PDOException $e) {
        set_flash_message('error', 'Error deleting item: ' . $e->getMessage());
    }
    header("Location: dashboard.php?tab=listings");
    exit;
}

// Handle Action: Send Message (inside chat tab)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $receiver_id = (int)($_POST['receiver_id'] ?? 0);
    $message_text = trim($_POST['message_text'] ?? '');

    if ($item_id > 0 && $receiver_id > 0 && !empty($message_text)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO messages (item_id, sender_id, receiver_id, message_text) VALUES (?, ?, ?, ?)");
            $stmt->execute([$item_id, $user_id, $receiver_id, $message_text]);
            set_flash_message('success', 'Message sent successfully!');
            header("Location: dashboard.php?tab=messages&item_id=" . $item_id . "&counterpart_id=" . $receiver_id);
            exit;
        } catch (PDOException $e) {
            set_flash_message('error', 'Failed to send message: ' . $e->getMessage());
        }
    } else {
        set_flash_message('error', 'Message cannot be empty.');
    }
    header("Location: dashboard.php?tab=messages");
    exit;
}

// Fetch stats and lists for the student
$my_items = [];
$message_threads = [];
$active_messages = [];
$selected_thread_info = null;
$unread_message_ids = [];

try {
    // 1. Fetch Student Listings
    $stmt = $pdo->prepare("
        SELECT i.*, c.name as category_name 
        FROM items i 
        JOIN categories c ON i.category_id = c.id 
        WHERE i.user_id = ? 
        ORDER BY i.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $my_items = $stmt->fetchAll();

    // 2. Fetch Chat Threads for Sidebar (with unread count per thread)
    $thread_sql = "
        SELECT max_m.item_id, max_m.counterpart_id, msg.message_text, msg.created_at, 
               i.title as item_title, u.name as counterpart_name,
               (SELECT COUNT(*) FROM messages m2 
                WHERE m2.item_id = max_m.item_id 
                  AND m2.sender_id = max_m.counterpart_id 
                  AND m2.receiver_id = ? 
                  AND m2.is_read = 0) as unread_count
        FROM (
            SELECT item_id, 
                   CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END as counterpart_id,
                   MAX(id) as max_id
            FROM messages
            WHERE sender_id = ? OR receiver_id = ?
            GROUP BY item_id, CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END
        ) max_m
        JOIN messages msg ON max_m.max_id = msg.id
        JOIN items i ON max_m.item_id = i.id
        JOIN users u ON max_m.counterpart_id = u.id
        ORDER BY msg.created_at DESC
    ";
    $stmt = $pdo->prepare($thread_sql);
    $stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id]);
    $message_threads = $stmt->fetchAll();

    // 3. Fetch Active Thread Chat History if selected
    $sel_item_id = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;
    $sel_counterpart_id = isset($_GET['counterpart_id']) ? (int)$_GET['counterpart_id'] : 0;

    if ($sel_item_id > 0 && $sel_counterpart_id > 0) {
        // Get details of counterpart
        $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $stmt->execute([$sel_counterpart_id]);
        $counterpart = $stmt->fetch();

        // Get details of item
        $stmt = $pdo->prepare("SELECT title FROM items WHERE id = ?");
        $stmt->execute([$sel_item_id]);
        $item = $stmt->fetch();

        if ($counterpart && $item) {
            $selected_thread_info = [
                'item_id' => $sel_item_id,
                'item_title' => $item['title'],
                'counterpart_id' => $sel_counterpart_id,
                'counterpart_name' => $counterpart['name']
            ];

            // Collect IDs of unread messages in this thread (before marking read)
            $unread_sql = "
                SELECT id FROM messages
                WHERE item_id = ? AND sender_id = ? AND receiver_id = ? AND is_read = 0
            ";
            $stmt = $pdo->prepare($unread_sql);
            $stmt->execute([$sel_item_id, $sel_counterpart_id, $user_id]);
            $unread_message_ids = array_column($stmt->fetchAll(), 'id');

            // Mark those messages as read
            if (!empty($unread_message_ids)) {
                $placeholders = implode(',', array_fill(0, count($unread_message_ids), '?'));
                $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id IN ($placeholders)")->execute($unread_message_ids);
                // Refresh total unread count after marking read
                $total_unread_count = get_unread_messages_count($user_id);
            }

            // Load history
            $hist_sql = "
                SELECT m.*, u_send.name as sender_name
                FROM messages m
                JOIN users u_send ON m.sender_id = u_send.id
                WHERE m.item_id = ?
                  AND ((m.sender_id = ? AND m.receiver_id = ?) 
                       OR (m.sender_id = ? AND m.receiver_id = ?))
                ORDER BY m.created_at ASC
            ";
            $stmt = $pdo->prepare($hist_sql);
            $stmt->execute([$sel_item_id, $user_id, $sel_counterpart_id, $sel_counterpart_id, $user_id]);
            $active_messages = $stmt->fetchAll();
        }
    }
} catch (PDOException $e) {
    set_flash_message('error', 'Database error: ' . $e->getMessage());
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
            <a href="dashboard.php?tab=listings" class="<?php echo $tab == 'listings' ? 'active' : ''; ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="9" y1="3" x2="9" y2="21"></line></svg>
                My Listings
            </a>
            <a href="dashboard.php?tab=messages" class="<?php echo $tab == 'messages' ? 'active' : ''; ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                Messages Center
                <?php if ($total_unread_count > 0): ?>
                    <span class="sidebar-unread-badge"><?php echo $total_unread_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="profile.php">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                Profile Settings
            </a>
        </nav>
    </aside>

    <!-- Main Dashboard Area -->
    <section class="dashboard-main-content">
        <?php if ($tab == 'listings'): ?>
            <div class="section-header">
                <h2 class="section-title">My Lost & Found Listings</h2>
                <div style="display: flex; gap: 0.5rem;">
                    <a href="create-lost.php" class="btn btn-outline btn-sm">Report Lost</a>
                    <a href="create-found.php" class="btn btn-primary btn-sm">Report Found</a>
                </div>
            </div>

            <?php if (empty($my_items)): ?>
                <div style="text-align: center; padding: 4rem 2rem; border: 1px dashed var(--border); border-radius: var(--radius-md); background-color: var(--bg-sec);">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-muted); margin-bottom: 1rem;"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="9" y1="9" x2="15" y2="9"></line><line x1="9" y1="13" x2="15" y2="13"></line><line x1="9" y1="17" x2="13" y2="17"></line></svg>
                    <h3>You haven't posted any items yet</h3>
                    <p style="color: var(--text-muted); margin-top: 0.5rem;">If you lost or found something on campus, report it now to notify others!</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Item Title</th>
                                <th>Type</th>
                                <th>Category</th>
                                <th>Date Posted</th>
                                <th>Status</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($my_items as $item): ?>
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
                                            <a href="details.php?id=<?php echo $item['id']; ?>" class="btn btn-secondary btn-sm" title="View details">View</a>
                                            
                                            <?php if ($item['status'] == 'active'): ?>
                                                <a href="dashboard.php?action=mark_returned&id=<?php echo $item['id']; ?>" class="btn btn-success btn-sm btn-confirm-return" title="Mark as Returned">Mark Returned</a>
                                                <a href="edit-item.php?id=<?php echo $item['id']; ?>" class="btn btn-outline btn-sm" title="Edit Post">Edit</a>
                                            <?php endif; ?>
                                            
                                            <a href="dashboard.php?action=delete&id=<?php echo $item['id']; ?>" class="btn btn-danger btn-sm btn-confirm-delete" data-confirm-message="Are you sure you want to permanently delete this listing?" title="Delete Post">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        <?php elseif ($tab == 'messages'): ?>
            <div class="section-header">
                <h2 class="section-title">Messages Center</h2>
            </div>

            <div class="messages-layout">
                <!-- Threads List Sidebar -->
                <div class="threads-sidebar">
                    <div class="threads-header">Conversations</div>
                    <div class="threads-list">
                        <?php if (empty($message_threads)): ?>
                            <div style="text-align: center; padding: 3rem 1rem; color: var(--text-muted); font-size: 0.9rem;">
                                No conversations yet.
                            </div>
                        <?php else: ?>
                            <?php foreach ($message_threads as $thread): ?>
                                <?php 
                                $isActive = ($selected_thread_info && 
                                             $selected_thread_info['item_id'] == $thread['item_id'] && 
                                             $selected_thread_info['counterpart_id'] == $thread['counterpart_id']);
                                ?>
                                <?php $hasUnread = ($thread['unread_count'] > 0); ?>
                                <a href="dashboard.php?tab=messages&item_id=<?php echo $thread['item_id']; ?>&counterpart_id=<?php echo $thread['counterpart_id']; ?>" 
                                   class="thread-item <?php echo $isActive ? 'active' : ''; ?> <?php echo $hasUnread ? 'thread-unread' : ''; ?>">
                                    <div class="thread-item-name">
                                        <?php echo htmlspecialchars($thread['counterpart_name']); ?>
                                        <?php if ($hasUnread): ?>
                                            <span class="unread-badge"><?php echo $thread['unread_count']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="thread-item-preview"><?php echo htmlspecialchars($thread['message_text']); ?></div>
                                    <div class="thread-item-meta">
                                        <span>Re: <?php echo htmlspecialchars($thread['item_title']); ?></span>
                                        <span><?php echo date('M d, g:i A', strtotime($thread['created_at'])); ?></span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Chat Messages Window -->
                <div class="chat-window">
                    <?php if ($selected_thread_info): ?>
                        <div class="chat-header">
                            <div class="chat-header-info">
                                <h4><?php echo htmlspecialchars($selected_thread_info['counterpart_name']); ?></h4>
                                <p>Regarding: <strong><?php echo htmlspecialchars($selected_thread_info['item_title']); ?></strong></p>
                            </div>
                            <a href="details.php?id=<?php echo $selected_thread_info['item_id']; ?>" class="btn btn-secondary btn-sm">View Item</a>
                        </div>
                        
                        <div class="chat-messages">
                            <?php foreach ($active_messages as $message): ?>
                                <?php 
                                    $isSender = ($message['sender_id'] == $user_id); 
                                    $isUnread = in_array($message['id'], $unread_message_ids);
                                ?>
                                <div class="message-bubble <?php echo $isSender ? 'message-sent' : 'message-received'; ?><?php echo $isUnread ? ' message-unread' : ''; ?>">
                                    <p><?php echo nl2br(htmlspecialchars($message['message_text'])); ?></p>
                                    <span class="message-time">
                                        <?php echo date('M d, g:i A', strtotime($message['created_at'])); ?>
                                        <?php if ($isUnread): ?>
                                            <span class="unread-label">NEW</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="chat-input-area">
                            <form action="dashboard.php" method="POST" class="chat-form">
                                <input type="hidden" name="item_id" value="<?php echo $selected_thread_info['item_id']; ?>">
                                <input type="hidden" name="receiver_id" value="<?php echo $selected_thread_info['counterpart_id']; ?>">
                                <textarea name="message_text" placeholder="Type a message..." required></textarea>
                                <button type="submit" name="send_message" class="btn btn-primary">Send</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div style="flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; color: var(--text-muted); background-color: #f8fafc; padding: 2rem;">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                            <h3>Select a Conversation</h3>
                            <p style="margin-top: 0.5rem;">Choose a contact thread from the sidebar list to view messages and reply.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php
// Include footer
require_once 'includes/footer.php';
?>
