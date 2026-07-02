<?php
// Include auth, database, and header
require_once 'includes/auth.php';
require_once 'config/database.php';

// Force student login
require_login();

$user_id = $_SESSION['user_id'];
$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$item = null;
$categories = [];
$error = '';

if ($item_id <= 0) {
    header("Location: dashboard.php");
    exit;
}

try {
    // Fetch categories for dropdown
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll();

    // Fetch item details
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch();

    if (!$item) {
        set_flash_message('error', 'Post not found.');
        header("Location: dashboard.php");
        exit;
    }

    // Double check ownership
    if ($item['user_id'] != $user_id) {
        set_flash_message('error', 'Unauthorized access.');
        header("Location: dashboard.php");
        exit;
    }
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $location = trim($_POST['location'] ?? '');
    $date_lost_found = $_POST['date_lost_found'] ?? '';
    $contact_info = trim($_POST['contact_info'] ?? '');
    $image_path = $item['image_path']; // Maintain old image path by default

    // Server-side validation
    if (empty($title) || empty($description) || $category_id <= 0 || empty($location) || empty($date_lost_found) || empty($contact_info)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Handle optional new image upload
        if (isset($_FILES['image_upload']) && $_FILES['image_upload']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['image_upload']['tmp_name'];
            $file_name = $_FILES['image_upload']['name'];
            $file_size = $_FILES['image_upload']['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            $allowed_extensions = ['jpg', 'jpeg', 'png'];

            if (!in_array($file_ext, $allowed_extensions)) {
                $error = 'Invalid file type. Only JPG, JPEG, and PNG images are allowed.';
            } elseif ($file_size > 5 * 1024 * 1024) {
                $error = 'Image size is too large. Max limit is 5MB.';
            } else {
                // Ensure uploads directory exists
                if (!file_exists('uploads')) {
                    mkdir('uploads', 0777, true);
                }
                
                // Create unique path
                $new_file_name = uniqid('edit_', true) . '.' . $file_ext;
                $new_image_path = 'uploads/' . $new_file_name;

                if (move_uploaded_file($file_tmp, $new_image_path)) {
                    // Delete old image if it exists
                    if (!empty($item['image_path']) && file_exists($item['image_path'])) {
                        unlink($item['image_path']);
                    }
                    $image_path = $new_image_path;
                } else {
                    $error = 'Failed to upload new image. Please try again.';
                }
            }
        }

        // Save updates to DB
        if (empty($error)) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE items 
                    SET title = ?, description = ?, category_id = ?, location = ?, date_lost_found = ?, image_path = ?, contact_info = ? 
                    WHERE id = ? AND user_id = ?
                ");
                $stmt->execute([$title, $description, $category_id, $location, $date_lost_found, $image_path, $contact_info, $item_id, $user_id]);
                
                set_flash_message('success', 'Listing details updated successfully.');
                header("Location: dashboard.php");
                exit;
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div style="max-width: 700px; margin: 2rem auto; padding: 2.5rem; background-color: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-md);">
    <div style="margin-bottom: 2rem;">
        <h2 style="font-size: 1.8rem; font-weight: 700; color: var(--text-main);">Edit Listing Details</h2>
        <p style="color: var(--text-muted); margin-top: 0.25rem;">Modify the fields below to update your lost/found posting.</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <form action="edit-item.php?id=<?php echo $item_id; ?>" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label for="title">Item Title <span style="color: var(--danger);">*</span></label>
            <input type="text" name="title" id="title" class="form-control" placeholder="Item Title" value="<?php echo htmlspecialchars($item['title']); ?>" required>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category_id">Category <span style="color: var(--danger);">*</span></label>
                <select name="category_id" id="category_id" class="form-control" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($item['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="date_lost_found">Date <?php echo $item['type'] == 'lost' ? 'Lost' : 'Found'; ?> <span style="color: var(--danger);">*</span></label>
                <input type="date" name="date_lost_found" id="date_lost_found" class="form-control" max="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($item['date_lost_found']); ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label for="location">Location <span style="color: var(--danger);">*</span></label>
            <input type="text" name="location" id="location" class="form-control" placeholder="Location" value="<?php echo htmlspecialchars($item['location']); ?>" required>
        </div>

        <div class="form-group">
            <label for="description">Detailed Description <span style="color: var(--danger);">*</span></label>
            <textarea name="description" id="description" class="form-control" rows="4" placeholder="Description" required><?php echo htmlspecialchars($item['description']); ?></textarea>
        </div>

        <div class="form-group">
            <label for="contact_info">Contact Information <span style="color: var(--danger);">*</span></label>
            <input type="text" name="contact_info" id="contact_info" class="form-control" placeholder="Contact Details" value="<?php echo htmlspecialchars($item['contact_info']); ?>" required>
        </div>

        <div class="form-group">
            <label for="image_upload">Change Image (Optional)</label>
            <input type="file" name="image_upload" id="image_upload" class="form-control form-control-file" accept=".jpg,.jpeg,.png">
            <span style="font-size: 0.8rem; color: var(--text-muted); display: block; margin-top: 0.25rem;">Supported formats: JPG, JPEG, PNG. Max file size: 5MB. Leave empty to keep the current image.</span>
            
            <div id="image_preview_box" class="image-preview-box" style="display: <?php echo !empty($item['image_path']) && file_exists($item['image_path']) ? 'block' : 'none'; ?>;">
                <img id="image_preview" src="<?php echo !empty($item['image_path']) ? htmlspecialchars($item['image_path']) : ''; ?>" alt="Preview">
            </div>
        </div>

        <div style="display: flex; gap: 1rem; margin-top: 2rem;">
            <button type="submit" class="btn btn-primary" style="flex: 1;">Save Changes</button>
            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php
// Include footer
require_once 'includes/footer.php';
?>
