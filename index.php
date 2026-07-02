<?php
// Include header
require_once 'includes/header.php';

// Fetch stats
$total_lost = 0;
$total_found = 0;
$total_returned = 0;

try {
    // Count active lost
    $stmt = $pdo->query("SELECT COUNT(*) FROM items WHERE type = 'lost' AND status = 'active'");
    $total_lost = $stmt->fetchColumn();

    // Count active found
    $stmt = $pdo->query("SELECT COUNT(*) FROM items WHERE type = 'found' AND status = 'active'");
    $total_found = $stmt->fetchColumn();

    // Count returned
    $stmt = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'returned'");
    $total_returned = $stmt->fetchColumn();
    
    // Fetch 6 recent active items
    $stmt = $pdo->query("
        SELECT i.*, c.name as category_name 
        FROM items i 
        JOIN categories c ON i.category_id = c.id 
        WHERE i.status = 'active' 
        ORDER BY i.created_at DESC 
        LIMIT 6
    ");
    $recent_items = $stmt->fetchAll();
} catch (PDOException $e) {
    // Silently handle database missing during first load
    $recent_items = [];
}
?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-content">
        <h1>Lost it? Found it? <span>FINDIT</span> helps you get it back.</h1>
        <p>The central hub for lost & found items on campus. Post details, browse listings, and contact reporters to reclaim your belongings.</p>
        
        <form action="search.php" method="GET" class="hero-search">
            <input type="text" name="query" placeholder="What did you lose or find? (e.g. key, wallet, iPhone)..." required>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
        
        <div class="hero-actions">
            <a href="create-lost.php" class="btn btn-outline">I Lost Something</a>
            <a href="create-found.php" class="btn btn-primary">I Found Something</a>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="stats-container" style="max-width: 1280px; margin: -2.5rem auto 4rem auto; padding: 0 1rem; position: relative; z-index: 10;">
    <div class="stats-grid">
        <div class="stat-card" style="background-color: #ffffff; box-shadow: var(--shadow-lg);">
            <div class="stat-number"><?php echo (int)$total_lost; ?></div>
            <div class="stat-label">Active Lost Items</div>
        </div>
        <div class="stat-card" style="background-color: #ffffff; box-shadow: var(--shadow-lg);">
            <div class="stat-number"><?php echo (int)$total_found; ?></div>
            <div class="stat-label">Active Found Items</div>
        </div>
        <div class="stat-card" style="background-color: #ffffff; box-shadow: var(--shadow-lg);">
            <div class="stat-number" style="color: var(--success);"><?php echo (int)$total_returned; ?></div>
            <div class="stat-label">Items Returned</div>
        </div>
    </div>
</section>

<!-- Recent Items Section -->
<section class="recent-items-section">
    <div class="section-header">
        <h2 class="section-title">Recent Postings</h2>
        <a href="search.php" class="btn btn-secondary btn-sm">Browse All Items</a>
    </div>

    <?php if (empty($recent_items)): ?>
        <div style="text-align: center; padding: 4rem 2rem; border: 1px dashed var(--border); border-radius: var(--radius-md); background-color: var(--bg-sec);">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-muted); margin-bottom: 1rem;"><circle cx="12" cy="12" r="10"></circle><line x1="8" y1="12" x2="16" y2="12"></line></svg>
            <h3>No items listed yet</h3>
            <p style="color: var(--text-muted); margin-top: 0.5rem;">Be the first to create a report by clicking the buttons in the hero section!</p>
        </div>
    <?php else: ?>
        <div class="items-grid">
            <?php foreach ($recent_items as $item): ?>
                <div class="item-card">
                    <div class="item-card-image">
                        <!-- Type Badge -->
                        <?php if ($item['type'] == 'lost'): ?>
                            <span class="badge badge-lost">Lost</span>
                        <?php else: ?>
                            <span class="badge badge-found">Found</span>
                        <?php endif; ?>

                        <!-- Image Render -->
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

<?php
// Include footer
require_once 'includes/footer.php';
?>
