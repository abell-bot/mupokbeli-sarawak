<?php
// 1. Connect to the database and start session
require_once 'includes/bootstrap.php';
require_once 'includes/auth.php';

// 2. Get all 16 Malaysian states from the database for the dropdown list
$stmt = $pdo->query("SELECT state_id, state_name FROM states ORDER BY state_id ASC");
$states = $stmt->fetchAll();

// Variables to hold error messages and keep user's typed text if there is a mistake
$errors = [];
$full_name = '';
$email = '';
$phone = '';
$address_line = '';
$postcode = '';
$city = '';
$state_id = '';

// 3. For Run this part when the user clicks the "Register" button
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check secret form token
    if (!check_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "Security check failed. Please refresh the page and try again.";
    }

    // Get what the user typed in the form
    $full_name    = trim($_POST['full_name'] ?? '');
    $email        = strtolower(trim($_POST['email'] ?? ''));
    $phone        = trim($_POST['phone'] ?? '');
    $address_line = trim($_POST['address_line'] ?? '');
    $postcode     = trim($_POST['postcode'] ?? '');
    $city         = trim($_POST['city'] ?? '');
    $state_id     = $_POST['state_id'] ?? '';
    $password     = $_POST['password'] ?? '';
    $confirm      = $_POST['confirm_password'] ?? '';

    // Check 1: Full name (3-100 characters, letters, spaces, and ' . @ / only)
    if (!preg_match("/^[a-zA-Z\s'.@\/]{3,100}$/", $full_name)) {
        $errors[] = "Full name must be 3-100 characters (letters, spaces, and ' . @ / only).";
    }

    // Check 2: Valid email address
    if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    // Check 3: Malaysian mobile number (starts with 01 or +601, followed by 8-9 digits)
    if (!preg_match('/^(\+60|0)1[0-9]{8,9}$/', $phone)) {
        $errors[] = "Phone must be a valid Malaysian mobile (e.g. 0128765432).";
    }

    // Check 4: Address, postcode (5 digits), city, and state
    if (strlen($address_line) < 10 || strlen($address_line) > 200) {
        $errors[] = "Delivery address must be between 10 and 200 characters.";
    }
    if (!preg_match('/^[0-9]{5}$/', $postcode)) {
        $errors[] = "Postcode must be 5 digits (e.g. 94300).";
    }
    if (strlen($city) < 2 || strlen($city) > 80) {
        $errors[] = "Please enter a valid city.";
    }
    if (empty($state_id)) {
        $errors[] = "Please select your state.";
    }

    // Check 5: Strong password (10-64 chars, uppercase, lowercase, number, symbol)
    if (strlen($password) < 10 || strlen($password) > 64 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors[] = "Password must be 10-64 chars with uppercase, lowercase, number, and symbol.";
    }

    // Check 6: Confirm password matches
    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    // 4. If there are NO errors, save the new user into the database
    if (empty($errors)) {
        // Check if email already exists
        $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetch()) {
            $errors[] = "This email is already registered.";
        } else {
            // Hash (scramble) the password so nobody can read it
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert user into users table
            $sql = "INSERT INTO users (full_name, email, phone, address_line, postcode, city, state_id, password_hash)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $save = $pdo->prepare($sql);
            $save->execute([$full_name, $email, $phone, $address_line, $postcode, $city, $state_id, $hashed_password]);

            // Go to login page after success
            header("Location: login.php?registered=1");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register - MupokBeli Sarawak</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="assets/images/logo/favicon.png">
</head>
<body>
    <p><a href="index.php">Home</a> | <a href="productlist.php">All crafts</a> | <a href="login.php">Login</a></p>

    <h2>Create an Account</h2>

    <!-- Show red error messages if anything is wrong -->
    <?php if (!empty($errors)): ?>
        <ul style="color: red;">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="POST" action="register.php">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <label>Full Name:</label><br>
        <input type="text" name="full_name" required minlength="3" maxlength="100" value="<?= e($full_name) ?>"><br><br>

        <label>Email:</label><br>
        <input type="email" name="email" required maxlength="100" value="<?= e($email) ?>"><br><br>

        <label>Malaysian Mobile Number:</label><br>
        <input type="text" name="phone" required placeholder="0128765432" value="<?= e($phone) ?>"><br><br>

        <label>Delivery Address:</label><br>
        <textarea name="address_line" required minlength="10" maxlength="200"><?= e($address_line) ?></textarea><br><br>

        <label>Postcode (5 digits):</label><br>
        <input type="text" name="postcode" required maxlength="5" value="<?= e($postcode) ?>"><br><br>

        <label>City:</label><br>
        <input type="text" name="city" required maxlength="80" value="<?= e($city) ?>"><br><br>

        <label>State:</label><br>
        <select name="state_id" required>
            <option value="">-- Choose State --</option>
            <?php foreach ($states as $s): ?>
                <option value="<?= $s['state_id'] ?>" <?= ($state_id == $s['state_id']) ? 'selected' : '' ?>>
                    <?= e($s['state_name']) ?>
                </option>
            <?php endforeach; ?>
        </select><br><br>

        <label>Password (10+ chars, upper, lower, number, symbol):</label><br>
        <input type="password" name="password" required minlength="10" maxlength="64"><br><br>

        <label>Confirm Password:</label><br>
        <input type="password" name="confirm_password" required minlength="10" maxlength="64"><br><br>

        <button type="submit">Register</button>
    </form>

    <p>Already have an account? <a href="login.php">Login here</a></p>
</body>
</html>