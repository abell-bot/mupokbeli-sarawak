<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// TMN3223 Web Application Development - Final Assessment
// Module Owner: Member 7 (Mohamad Haziq Iman Bin Rosli - 105015) - Admin Panel
// Purpose: Admin login check and form security tokens
// ============================================================================


// Start session and load database connection
require_once __DIR__ . '/bootstrap.php';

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