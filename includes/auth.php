<?php
// =====================================================
// MUET HIRE - Authentication & Security Helpers
// =====================================================

require_once __DIR__ . '/config.php';

// =====================================================
// Session & Redirect Helpers
// =====================================================

function redirect($url) {
    header("Location: " . SITE_URL . $url);
    exit();
}

function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// =====================================================
// Authentication Guards
// =====================================================

function requireLogin() {
    if (empty($_SESSION['user_id'])) {
        setFlash('warning', 'Please login to continue.');
        redirect('/login.php');
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['user_role'] !== $role) {
        setFlash('danger', 'Access denied. Unauthorized area.');
        redirect('/index.php');
    }
}

function requireAnyRole($roles = []) {
    requireLogin();
    if (!in_array($_SESSION['user_role'], $roles)) {
        setFlash('danger', 'Access denied.');
        redirect('/index.php');
    }
}

function isLoggedIn() {
    return !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function isEmployer() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'employer';
}

function isStudent() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'student';
}

function currentUserId() {
    return $_SESSION['user_id'] ?? 0;
}

function currentUserRole() {
    return $_SESSION['user_role'] ?? '';
}

function currentUserName() {
    return $_SESSION['user_name'] ?? '';
}

// =====================================================
// Security Helpers
// =====================================================

function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        setFlash('danger', 'Invalid security token. Please try again.');
        redirect('/index.php');
    }
}

// =====================================================
// Notification Helpers
// =====================================================

function addNotification($userId, $title, $message) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $title, $message]);
}

function getUnreadCount($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

function markNotificationRead($notificationId, $userId) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$notificationId, $userId]);
}

// =====================================================
// Admin Log Helper
// =====================================================

function adminLog($action, $targetType = '', $targetId = null, $details = '') {
    if (isAdmin()) {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO admin_logs (admin_id, action, target_type, target_id, details) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([currentUserId(), $action, $targetType, $targetId, $details]);
    }
}
?>