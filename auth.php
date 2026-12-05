<?php
/**
 * Authentication and Session Helper Functions
 * Role-based access control, CSRF tokens, and flash notifications
 */

require_once __DIR__ . '/config.php';

/**
 * Escape HTML output to prevent Cross-Site Scripting (XSS)
 */
function e($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

/**
 * Generate or retrieve CSRF token
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output hidden CSRF input field for forms
 */
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify CSRF token from POST request
 */
function verify_csrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            die('CSRF token validation failed. Please refresh the page and try again.');
        }
    }
}

/**
 * Check if any user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Check if the currently logged-in user is a student
 */
function is_student() {
    return is_logged_in() && $_SESSION['role'] === 'student';
}

/**
 * Check if the currently logged-in user is an admin
 */
function is_admin() {
    return is_logged_in() && $_SESSION['role'] === 'admin';
}

/**
 * Get current session user data
 */
function get_logged_user() {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'         => $_SESSION['user_id'],
        'username'   => $_SESSION['username'] ?? '',
        'full_name'  => $_SESSION['full_name'] ?? '',
        'role'       => $_SESSION['role'],
        'student_id' => $_SESSION['student_id'] ?? null,
        'class_name' => $_SESSION['class_name'] ?? null,
    ];
}

/**
 * Require student access; redirect to student login if not authenticated
 */
function require_student() {
    if (!is_student()) {
        set_flash('error', 'Please log in with your Student account to access this page.');
        header('Location: student_login.php');
        exit;
    }
}

/**
 * Require admin access; redirect to admin login if not authenticated
 */
function require_admin() {
    if (!is_admin()) {
        set_flash('error', 'Administrator privileges required. Please log in as an administrator.');
        header('Location: admin_login.php');
        exit;
    }
}

/**
 * Set flash alert message (type: success, error, warning, info)
 */
function set_flash($type, $message) {
    $_SESSION['flash_message'] = [
        'type'    => $type,
        'message' => $message
    ];
}

/**
 * Retrieve and clear flash alert message
 */
function get_flash() {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

/**
 * Display flash message if set
 */
function display_flash() {
    $flash = get_flash();
    if ($flash) {
        $type = $flash['type'];
        $alert_class = 'alert-info';
        if ($type === 'success') $alert_class = 'alert-success';
        if ($type === 'error')   $alert_class = 'alert-danger';
        if ($type === 'warning') $alert_class = 'alert-warning';
        
        echo '<div class="alert ' . e($alert_class) . '">';
        echo '<span>' . e($flash['message']) . '</span>';
        echo '<button type="button" class="alert-close" onclick="this.parentElement.remove();">&times;</button>';
        echo '</div>';
    }
}

/**
 * Calculate overdue days and fine for a loan
 * Returns array: ['is_overdue' => bool, 'days_overdue' => int, 'fine' => float]
 */
function calculate_overdue($due_date_str, $return_date_str = null) {
    $due_time = strtotime($due_date_str);
    
    // If returned, compare return date with due date.
    // If not returned, compare current date with due date.
    if (!empty($return_date_str)) {
        $compare_time = strtotime($return_date_str);
    } else {
        $compare_time = strtotime(date('Y-m-d'));
    }

    $diff_seconds = $compare_time - $due_time;
    $diff_days = (int) floor($diff_seconds / (60 * 60 * 24));

    if ($diff_days > 0) {
        $fine = $diff_days * FINE_PER_DAY;
        return [
            'is_overdue'   => true,
            'days_overdue' => $diff_days,
            'fine'         => $fine
        ];
    }

    return [
        'is_overdue'   => false,
        'days_overdue' => 0,
        'fine'         => 0.00
    ];
}
