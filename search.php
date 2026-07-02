<?php
// Include auth, database, and header
require_once 'includes/header.php';
require_once 'config/database.php';

// Fetch all categories for the filter sidebar
$all_categories = [];
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $all_categories = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fail silently
}

// Get filter inputs
$search_query = trim($_GET['query'] ?? '');
$filter_types = $_GET['types'] ?? []; // Array of selected types
$filter_categories = $_GET['categories'] ?? []; // Array of selected category IDs
$filter_status = $_GET['status'] ?? []; // Array of selected statuses

// Normalization & Defaults
if (!is_array($filter_types)) $filter_types = [];
if (!is_array($filter_categories)) $filter_categories = [];
if (!is_array($filter_status)) $filter_status = [];

// If status filter is empty, default to active postings only
$display_status = $filter_status;
if (empty($display_status)) {
    $display_status = ['active'];
}

// Build Dynamic SQL Query
$sql = "SELECT i.*, c.name as category_name 
        FROM items i 
        JOIN categories c ON i.category_id = c.id 
        WHERE 1 = 1";
$params = [];

// Search text filter
if (!empty($search_query)) {
    $sql .= " AND (i.title LIKE ? OR i.description LIKE ? OR i.location LIKE ?)";
    $search_param = "%" . $search_query . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

// Type filter ('lost' / 'found')
if (!empty($filter_types)) {
    $type_placeholders = implode(',', array_fill(0, count($filter_types), '?'));
    $sql .= " AND i.type IN ($type_placeholders)";
    foreach ($filter_types as $type) {
        $params[] = $type;
    }
}

// Category filter
if (!empty($filter_categories)) {
    $cat_placeholders = implode(',', array_fill(0, count($filter_categories), '?'));
    $sql .= " AND i.category_id IN ($cat_placeholders)";
    foreach ($filter_categories as $cat_id) {
        $params[] = (int)$cat_id;
    }
}

// Status filter ('active' / 'returned')
$status_placeholders = implode(',', array_fill(0, count($display_status), '?'));
$sql .= " AND i.status IN ($status_placeholders)";
foreach ($display_status as $stat) {
    $params[] = $stat;
}

// Sort by date
$sql .= " ORDER BY i.created_at DESC";

$items = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Query error: " . htmlspecialchars($e->getMessage()) . "</div>";
}
?>

<div class="search-container">
    <!-- Filters Sidebar -->
    <aside class="filter-sidebar">
        <form action="search.php" method="GET">
            <div class="filter-section">
                <h3>Keyword Search</h3>
                <input type="text" name="query" class="form-control" placeholder="Search..." value="<?php echo htmlspecialchars($search_query); ?>" style="padding: 0.5rem 0.75rem;">
            </div>

            <div class="filter-section">
                <h3>Item Type</h3>
                <label class="filter-option">
                    <input type="checkbox" name="types[]" value="lost" <?php echo in_array('lost', $filter_types) ? 'checked' : ''; ?>>
                    Lost Items
                </label>
                <label class="filter-option">
                    <input type="checkbox" name="types[]" value="found" <?php echo in_array('found', $filter_types) ? 'checked' : ''; ?>>
                    Found Items
                </label>
            </div>

            <div class="filter-section">
                <h3>Category</h3>
                <?php foreach ($all_categories as $cat): ?>
                    <label class="filter-option">
                        <input type="checkbox" name="categories[]" value="<?php echo $cat['id']; ?>" <?php echo in_array($cat['id'], $filter_categories) ? 'checked' : ''; ?>>
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="filter-section">
                <h3>Status</h3>
                <label class="filter-option">
                    <input type="checkbox" name="status[]" value="active" <?php echo in_array('active', $display_status) ? 'checked' : ''; ?>>
                    Active Listings
                </label>
                <label class="filter-option">
                    <input type="checkbox" name="status[]" value="returned" <?php echo in_array('returned', $display_status) ? 'checked' : ''; ?>>
                    Returned / Resolved
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-sm" style="width: 100%; margin-top: 1rem;">Apply Filters</button>
            <a href="search.php" class="btn btn-secondary btn-sm" style="width: 100%; margin-top: 0.5rem; text-align: center; display: block;">Clear Filters</a>
        </form>
    </aside>

    <!-- Main Results Panel -->
    <section class="results-panel">
        <div class="section-header">
            <h2 class="section-title">
                <?php 
                if (!empty($search_query)) {
                    echo 'Search Results for "' . htmlspecialchars($search_query) . '"';
                } else {
                    echo 'Browse All Listings';
                }
                ?>
            </h2>
            <span style="font-size: 0.9rem; color: var(--text-muted); font-weight: 500;">
                <?php echo count($items); ?> item(s) found
            </span>
        </div>

        <?php if (empty($items)): ?>
            <div style="text-align: center; padding: 5rem 2rem; border: 1px dashed var(--border); border-radius: var(--radius-md); background-color: var(--bg-sec);">
                <svg width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-muted); margin-bottom: 1rem;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <h3>No postings found matching criteria</h3>
                <p style="color: var(--text-muted); margin-top: 0.5rem; max-width: 400px; margin-left: auto; margin-right: auto;">
                    Try clearing some filters, searching for a broader term, or post a new lost/found report to notify the campus!
                </p>
            </div>
        <?php else: ?>
            <div class="items-grid">
                <?php foreach ($items as $item): ?>
                    <div class="item-card">
                        <div class="item-card-image">
                            <!-- Badges -->
                            <?php if ($item['status'] == 'returned'): ?>
                                <span class="badge badge-returned">Returned</span>
                            <?php elseif ($item['type'] == 'lost'): ?>
                                <span class="badge badge-lost">Lost</span>
                            <?php else: ?>
                                <span class="badge badge-found">Found</span>
                            <?php endif; ?>

                            <!-- Image -->
                            <?php if (!empty($item['image_path']) && file_exists($item['image_path'])): ?>
                                <img src="<?php echo htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                            <?php else: ?>
                                <div class="placeholder-img">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                                    <span>No Image Provided</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="item-card-content">
                            <span class="item-category"><?php echo htmlspecialchars($item['category_name']); ?></span>
                            <h3 class="item-card-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                            <p class="item-card-desc"><?php echo htmlspecialchars($item['description']); ?></p>
                            
                            <div class="item-meta-info">
                                <div class="item-meta-item">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                                    <span><?php echo htmlspecialchars($item['location']); ?></span>
                                </div>
                                <div class="item-meta-item">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                    <span><?php echo date('M d, Y', strtotime($item['date_lost_found'])); ?></span>
                                </div>
                            </div>

                            <a href="details.php?id=<?php echo $item['id']; ?>" class="btn btn-outline btn-sm" style="margin-top: 1.5rem; width: 100%;">View Details</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php
// Include footer
require_once 'includes/footer.php';
?>
