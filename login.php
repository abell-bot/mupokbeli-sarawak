<?php
// 1. Connect to the database and start session
require_once 'includes/bootstrap.php';
require_once 'includes/auth.php';

$errors = [];
$email = '';

// 2. Run this part when the user clicks the "Login" button
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check secret form token
    if (!check_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "Security check failed. Please refresh the page and try again.";
    }

    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $errors[] = "Please enter both your email and password.";
    }

    // 3. Check email and password against the database
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT user_id, full_name, password_hash, role, is_active FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Check if user exists, account is active, and password matches the scrambled hash
        if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {

            // Refresh session ID for security
            session_regenerate_id(true);

            // Save user info in session so other pages know who is logged in
            $_SESSION['user_id']   = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];

            // Send admin to admin dashboard, or normal member to home page
            if ($user['role'] === 'admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: index.php");
            }
            exit;

        } else {
            // Generic error message so hackers cannot guess which emails exist
            $errors[] = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - MupokBeli Sarawak</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="assets/images/logo/favicon.png">
</head>
<body>
    <p><a href="index.php">Home</a> | <a href="productlist.php">All crafts</a> | <a href="register.php">Register</a></p>

    <h2>Login to MupokBeli</h2>

    <!-- Show green message if user just finished registering -->
    <?php if (isset($_GET['registered'])): ?>
        <p style="color: green;">Account created successfully! Please log in below.</p>
    <?php endif; ?>

    <!-- Show red error message if login failed -->
    <?php if (!empty($errors)): ?>
        <ul style="color: red;">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <label>Email:</label><br>
        <input type="email" name="email" required value="<?= e($email) ?>"><br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>

        <button type="submit">Login</button>
    </form>

    <p>Don't have an account? <a href="register.php">Register here</a></p>
</body>
</html>