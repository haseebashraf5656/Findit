        </main> <!-- End of main-content -->

        <!-- Footer -->
        <footer class="footer-container">
            <div class="footer">
                <div>
                    <div class="footer-logo">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="feather feather-search" style="color: var(--primary); vertical-align: middle; margin-right: 4px;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        FIND<span>IT</span>
                    </div>
                    <p class="footer-desc">
                        The official University Lost & Found platform. Reconnecting students with their misplaced belongings quickly, securely, and easily.
                    </p>
                </div>
                <div>
                    <h4 class="footer-title">Quick Links</h4>
                    <div class="footer-links">
                        <?php
                        $footer_prefix = (basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin') ? '../' : '';
                        ?>
                        <a href="<?php echo $footer_prefix; ?>index.php">Home</a>
                        <a href="<?php echo $footer_prefix; ?>search.php">Browse Lost & Found</a>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="<?php echo $footer_prefix; ?>dashboard.php">My Dashboard</a>
                            <a href="<?php echo $footer_prefix; ?>profile.php">Profile Settings</a>
                        <?php else: ?>
                            <a href="<?php echo $footer_prefix; ?>login.php">Login</a>
                            <a href="<?php echo $footer_prefix; ?>register.php">Register</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div>
                    <h4 class="footer-title">Admin Controls</h4>
                    <div class="footer-links">
                        <a href="<?php echo $footer_prefix; ?>admin/login.php">Admin Login</a>
                        <?php if (isset($_SESSION['admin_id'])): ?>
                            <a href="<?php echo $footer_prefix; ?>admin/dashboard.php">Admin Panel</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> FINDIT – University Lost & Found. All rights reserved.</p>
                <p>Designed for academic excellence & student community support.</p>
            </div>
        </footer>
    </div> <!-- End of page-container -->

    <!-- Script -->
    <script src="<?php echo $footer_prefix; ?>js/app.js"></script>
</body>
</html>
