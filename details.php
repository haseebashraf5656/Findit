<?php
// Include auth, database, and header
require_once 'includes/header.php';
require_once 'config/database.php';

// Get item ID
$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$item = null;
$error = '';

if ($item_id <= 0) {
    header("Location: search.php");
    exit;
}

try {
    // Fetch item details along with category name and publisher info
    $stmt = $pdo->prepare("
        SELECT i.*, c.name as category_name, u.id as owner_id, u.name as owner_name, u.email as owner_email
        FROM items i 
        JOIN categories c ON i.category_id = c.id
        JOIN users u ON i.user_id = u.id
        WHERE i.id = ?
    ");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch();

    if (!$item) {
        $error = 'Item not found. It may have been deleted or the link is broken.';
    }
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Handle sending contact message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_inquiry'])) {
    if (!is_logged_in()) {
        set_flash_message('error', 'You must be logged in to send a message.');
        header("Location: login.php");
        exit;
    }

    $message_text = trim($_POST['message_text'] ?? '');
    $sender_id = $_SESSION['user_id'];
    $receiver_id = $item['owner_id'];

    if ($sender_id == $receiver_id) {
        set_flash_message('error', 'You cannot message yourself regarding your own listing.');
    } elseif (empty($message_text)) {
        $error = 'Message cannot be empty.';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO messages (item_id, sender_id, receiver_id, message_text) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$item_id, $sender_id, $receiver_id, $message_text]);

            set_flash_message('success', 'Your message has been sent successfully! You can track the conversation here.');
            header("Location: dashboard.php?tab=messages&item_id=" . $item_id . "&counterpart_id=" . $receiver_id);
            exit;
        } catch (PDOException $e) {
            $error = 'Failed to send message: ' . $e->getMessage();
        }
    }
}
?>

<?php if (!empty($error) || !$item): ?>
    <div style="max-width: 600px; margin: 4rem auto; text-align: center;">
        <div class="alert alert-danger" style="margin-bottom: 2rem;">
            <span><?php echo htmlspecialchars($error ?: 'Item not found.'); ?></span>
        </div>
        <a href="search.php" class="btn btn-primary">Return to Browse Items</a>
    </div>
<?php else: ?>
    <div class="item-details-layout">
        <!-- Gallery / Image view -->
        <div class="item-details-gallery">
            <?php if (!empty($item['image_path']) && file_exists($item['image_path'])): ?>
                <img src="<?php echo htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
            <?php else: ?>
                <div class="placeholder-img" style="font-size: 1.2rem;">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                    <span>No Image Uploaded</span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Details Information -->
        <div class="item-details-content">
            <!-- Badges -->
            <div style="margin-bottom: 1rem;">
                <?php if ($item['status'] == 'returned'): ?>
                    <span class="badge-status badge-status-returned" style="font-size: 0.9rem; padding: 0.4rem 1rem;">Returned</span>
                <?php elseif ($item['type'] == 'lost'): ?>
                    <span class="badge-status" style="background-color: var(--danger-light); color: var(--danger); font-size: 0.9rem; padding: 0.4rem 1rem;">Lost Item</span>
                <?php else: ?>
                    <span class="badge-status" style="background-color: var(--primary-light); color: var(--primary); font-size: 0.9rem; padding: 0.4rem 1rem;">Found Item</span>
                <?php endif; ?>
            </div>

            <h1><?php echo htmlspecialchars($item['title']); ?></h1>
            
            <table class="item-details-info-table">
                <tr>
                    <td>Category</td>
                    <td><strong><?php echo htmlspecialchars($item['category_name']); ?></strong></td>
                </tr>
                <tr>
                    <td>Location</td>
                    <td><?php echo htmlspecialchars($item['location']); ?></td>
                </tr>
                <tr>
                    <td>Date <?php echo $item['type'] == 'lost' ? 'Lost' : 'Found'; ?></td>
                    <td><?php echo date('F d, Y', strtotime($item['date_lost_found'])); ?></td>
                </tr>
                <tr>
                    <td>Reporter</td>
                    <td><?php echo htmlspecialchars($item['owner_name']); ?></td>
                </tr>
                <tr>
                    <td>Contact Info</td>
                    <td><em style="color: var(--text-main); font-style: normal;"><?php echo htmlspecialchars($item['contact_info']); ?></em></td>
                </tr>
            </table>

            <div class="item-details-description">
                <h3>Description</h3>
                <p><?php echo nl2br(htmlspecialchars($item['description'])); ?></p>
            </div>

            <!-- Contact Box -->
            <div class="contact-owner-card">
                <?php if (is_logged_in()): ?>
                    <?php if ($_SESSION['user_id'] == $item['owner_id']): ?>
                        <div style="text-align: center; padding: 0.5rem; color: var(--primary);">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 0.5rem;"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            <p><strong>This is your listing.</strong></p>
                            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
                                You can edit details or mark it as resolved on your <a href="dashboard.php" style="text-decoration: underline;">Dashboard</a>.
                            </p>
                        </div>
                    <?php else: ?>
                        <h3>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                            Send Message to <?php echo htmlspecialchars($item['owner_name']); ?>
                        </h3>
                        <form action="details.php?id=<?php echo $item['id']; ?>" method="POST">
                            <div class="form-group">
                                <textarea name="message_text" class="form-control" rows="3" placeholder="Hi, I have information regarding this item. Let's get in touch..." required></textarea>
                            </div>
                            <button type="submit" name="send_inquiry" class="btn btn-primary" style="width: 100%;">Send Message</button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 1rem 0.5rem;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-muted); margin-bottom: 0.5rem;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        <p><strong>Want to contact the reporter?</strong></p>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0.25rem 0 1rem 0;">You must be logged in to send a secure message regarding this item.</p>
                        <div style="display: flex; gap: 0.5rem; justify-content: center;">
                            <a href="login.php" class="btn btn-outline btn-sm">Log In</a>
                            <a href="register.php" class="btn btn-primary btn-sm">Register</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
// Include footer
require_once 'includes/footer.php';
?>
