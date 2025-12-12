<?php
/**
 * Role-Based Access Control Helper
 * Checks if user has permission to access certain pages
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user has required role
 * @param string|array $allowedRoles - Single role or array of roles
 * @param bool $redirect - Whether to redirect or just return false
 * @return bool
 */
function requireRole($allowedRoles, $redirect = true) {
    // Make sure user is logged in
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        if ($redirect) {
            header('Location: ../403.php?url=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }
        return false;
    }
    
    // Convert single role to array
    if (!is_array($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    
    // Check if user's role is in allowed roles
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        if ($redirect) {
            header('Location: ../403.php?url=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }
        return false;
    }
    
    return true;
}

/**
 * Check if user is admin
 */
function requireAdmin() {
    return requireRole('admin');
}

/**
 * Check if user is teacher
 */
function requireTeacher() {
    return requireRole('teacher');
}

/**
 * Check if user is student
 */
function requireStudent() {
    return requireRole('student');
}

/**
 * Check if user is admin or teacher
 */
function requireAdminOrTeacher() {
    return requireRole(['admin', 'teacher']);
}

/**
 * Check if current user has permission (non-redirecting)
 * @param string|array $allowedRoles
 * @return bool
 */
function hasRole($allowedRoles) {
    return requireRole($allowedRoles, false);
}

/**
 * Get current user role
 * @return string|null
 */
function getCurrentRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}