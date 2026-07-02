<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if a student user is logged in.
 * @return bool
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Require student user to be logged in, otherwise redirect.
 */
function require_login() {
    if (!is_logged_in()) {
        // Find relative path to root depending on current directory
        $path_prefix = file_exists('login.php') ? '' : '../';
        header("Location: " . $path_prefix . "login.php");
        exit;
    }
}

/**
 * Check if an admin is logged in.
 * @return bool
 */
function is_admin_logged_in() {
    return isset($_SESSION['admin_id']);
}

/**
 * Require admin to be logged in, otherwise redirect.
 */
function require_admin_login() {
    if (!is_admin_logged_in()) {
        // If we are already inside the admin directory, redirect to login.php
        // Otherwise redirect to admin/login.php
        $path = file_exists('admin/login.php') ? 'admin/login.php' : 'login.php';
        header("Location: " . $path);
        exit;
    }
}

/**
 * Get logged-in user details.
 * @return array|null
 */
function get_current_user_details() {
    if (is_logged_in()) {
        return [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'email' => $_SESSION['user_email']
        ];
    }
    return null;
}

/**
 * Flash messages helper.
 */
function set_flash_message($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

function get_flash_message($type) {
    if (isset($_SESSION['flash'][$type])) {
        $message = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $message;
    }
    return null;
}
/**
 * Get count of unread messages for a given user.
 * @param int $user_id
 * @return int
 */
function get_unread_messages_count($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}
?>
