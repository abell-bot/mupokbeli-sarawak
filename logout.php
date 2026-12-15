<?php
// Load session settings
require_once 'includes/bootstrap.php';

// Clear all login data from the session
$_SESSION = [];
session_destroy();

// Send user back to the login page
header("Location: login.php");
exit;
?>