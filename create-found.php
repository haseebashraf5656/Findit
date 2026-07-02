<?php
// Include auth, database, and header
require_once 'includes/auth.php';
require_once 'config/database.php';

// Force student login
require_login();

$categories = [];
$error = '';

try {
    // Fetch categories for dropdown
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $location = trim($_POST['location'] ?? '');
    $date_found = $_POST['date_found'] ?? '';
    $contact_info = trim($_POST['contact_info'] ?? '');
    $user_id = $_SESSION['user_id'];
    $image_path = null;

    // Server-side validation
    if (empty($title) || empty($description) || $category_id <= 0 || empty($location) || empty($date_found) || empty($contact_info)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Handle optional image upload
        if (isset($_FILES['image_upload']) && $_FILES['image_upload']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['image_upload']['tmp_name'];
            $file_name = $_FILES['image_upload']['name'];
            $file_size = $_FILES['image_upload']['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            $allowed_extensions = ['jpg', 'jpeg', 'png'];

            if (!in_array($file_ext, $allowed_extensions)) {
                $error = 'Invalid file type. Only JPG, JPEG, and PNG images are allowed.';
            } elseif ($file_size > 5 * 1024 * 1024) { // 5MB limit
                $error = 'Image size is too large. Max limit is 5MB.';
            } else {
                // Ensure uploads folder exists
                if (!file_exists('uploads')) {
                    mkdir('uploads', 0777, true);
                }
                
                // Create unique path
                $new_file_name = uniqid('found_', true) . '.' . $file_ext;
                $image_path = 'uploads/' . $new_file_name;

                if (!move_uploaded_file($file_tmp, $image_path)) {
                    $error = 'Failed to upload image. Please try again.';
                    $image_path = null;
                }
            }
        }

        // Insert into items table if no image errors occurred
        if (empty($error)) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO items (title, description, type, category_id, location, date_lost_found, image_path, contact_info, status, user_id) 
                    VALUES (?, ?, 'found', ?, ?, ?, ?, ?, 'active', ?)
                ");
                $stmt->execute([$title, $description, $category_id, $location, $date_found, $image_path, $contact_info, $user_id]);
                
                set_flash_message('success', 'Found item report has been published successfully.');
                header("Location: dashboard.php");
                exit;
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
                // Rollback moved file if DB fails
                if ($image_path && file_exists($image_path)) {
                    unlink($image_path);
                }
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div style="max-width: 700px; margin: 2rem auto; padding: 2.5rem; background-color: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-md);">
    <div style="margin-bottom: 2rem;">
        <h2 style="font-size: 1.8rem; font-weight: 700; color: var(--text-main);">Report a Found Item</h2>
        <p style="color: var(--text-muted); margin-top: 0.25rem;">Share details about the item you found on campus to help its owner find it.</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <form action="create-found.php" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label for="title">Item Title <span style="color: var(--danger);">*</span></label>
            <input type="text" name="title" id="title" class="form-control" placeholder="e.g. Set of keys with a red keychain" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" required>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category_id">Category <span style="color: var(--danger);">*</span></label>
                <select name="category_id" id="category_id" class="form-control" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="date_found">Date Found <span style="color: var(--danger);">*</span></label>
                <input type="date" name="date_found" id="date_found" class="form-control" max="<?php echo date('Y-m-d'); ?>" value="<?php echo isset($_POST['date_found']) ? htmlspecialchars($_POST['date_found']) : date('Y-m-d'); ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label for="location">Location Found <span style="color: var(--danger);">*</span></label>
            <input type="text" name="location" id="location" class="form-control" placeholder="e.g. Lecture Hall C, Gym Bench, Athletic Field" value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>" required>
        </div>

        <div class="form-group">
            <label for="description">Detailed Description <span style="color: var(--danger);">*</span></label>
            <textarea name="description" id="description" class="form-control" rows="4" placeholder="Describe where you found it, what it looks like, and what the owner must do/tell you to prove it belongs to them (e.g. key count, phone lockscreen image)." required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
        </div>

        <div class="form-group">
            <label for="contact_info">Public Contact Information <span style="color: var(--danger);">*</span></label>
            <input type="text" name="contact_info" id="contact_info" class="form-control" placeholder="e.g. Leave message here or find me at Block B Security office" value="<?php echo isset($_POST['contact_info']) ? htmlspecialchars($_POST['contact_info']) : ''; ?>" required>
            <span style="font-size: 0.8rem; color: var(--text-muted); display: block; margin-top: 0.25rem;">Note: Other logged-in users can also use the internal chat messaging system to contact you directly.</span>
        </div>

        <div class="form-group">
            <label for="image_upload">Item Image (Optional)</label>
            <input type="file" name="image_upload" id="image_upload" class="form-control form-control-file" accept=".jpg,.jpeg,.png">
            <span style="font-size: 0.8rem; color: var(--text-muted); display: block; margin-top: 0.25rem;">Supported formats: JPG, JPEG, PNG. Max file size: 5MB.</span>
            
            <div id="image_preview_box" class="image-preview-box">
                <img id="image_preview" src="" alt="Preview">
            </div>
        </div>

        <div style="display: flex; gap: 1rem; margin-top: 2rem;">
            <button type="submit" class="btn btn-primary" style="flex: 1;">Publish Report</button>
            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php
// Include footer
require_once 'includes/footer.php';
?>
