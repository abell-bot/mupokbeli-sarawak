<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// TMN3223 Web Application Development - Final Assessment
// Purpose: Authentication, session protection, and CSRF security helpers
// Module Owner: Member 7 (Mohamad Haziq Iman Bin Rosli - 105015) - Admin Panel
// Integrated By: Member 3 (Hafiq Rashdan Bin Rashidi - 104284) - User Auth & Profile Helpers
// ============================================================================

// Start session and load database connection
require_once __DIR__ . '/bootstrap.php';

// --- Member 3 (User Auth & Profile Helpers) ---

// Make a secret token so nobody can submit fake forms
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check if the form's secret token is valid
function check_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

// Send guests to login.php if they try to open protected pages
function must_login() {
    if (empty($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}


// Block users who are not logged in as admin
function require_admin(): void
{
    $is_logged_in = isset($_SESSION['user_id']) && isset($_SESSION['role']);
    if (!$is_logged_in || $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        exit('Access denied.');        
    }
}

// Create a form token and save it in the session
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

// Check that the submitted form token matches the session token
function verify_csrf(): void
{
    $session_token = $_SESSION['csrf'] ?? '';
    $form_token = $_POST['csrf'] ?? '';

    if (
        !is_string($session_token) || $session_token === '' ||
        !is_string($form_token) || $form_token === '' ||
        !hash_equals($session_token, $form_token)
    ) {
        http_response_code(403);
        exit('Invalid form token.');
    }
}