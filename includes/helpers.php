<?php
// Common helper functions

function sanitize_string($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

function email_domain_valid_for_role($email, $role) {
    $email = strtolower($email);
    if ($role === 'student') {
        return str_ends_with($email, '@kongu.edu');
    }
    if ($role === 'teacher') {
        return str_ends_with($email, '@kongu.ac.in');
    }
    if ($role === 'principal') {
        // Principal domain can be teacher domain, adjust if needed
        return str_ends_with($email, '@kongu.ac.in');
    }
    return false;
}

function require_login($roles = []) {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (!isset($_SESSION['user'])) {
        header('Location: /SIH/index.php?error=login_required');
        exit;
    }
    if (!empty($roles) && !in_array($_SESSION['user']['role'], $roles, true)) {
        http_response_code(403);
        echo 'Access denied';
        exit;
    }
}

function current_user() {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    return $_SESSION['user'] ?? null;
}

function is_post() {
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle) {
        $len = strlen($needle);
        if ($len === 0) return true;
        return (substr($haystack, -$len) === $needle);
    }
}

function get_user_by_id($id) {
    global $mysqli;
    $stmt = $mysqli->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    return $user;
}

?>