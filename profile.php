<?php
// 1. Connect to database, start session, and block guests who are not logged in
require_once 'includes/bootstrap.php';
require_once 'includes/auth.php';
must_login();

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// 2. Get all 16 Malaysian states for the dropdown list
$stmt = $pdo->query("SELECT state_id, state_name FROM states ORDER BY state_id ASC");
$states = $stmt->fetchAll();

// 3. Run this part when the user clicks "Save Changes"
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check secret security token
    if (!check_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "Security check failed. Please refresh the page and try again.";
    }

    // Grab what the user typed
    $full_name    = trim($_POST['full_name'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $address_line = trim($_POST['address_line'] ?? '');
    $postcode     = trim($_POST['postcode'] ?? '');
    $city         = trim($_POST['city'] ?? '');
    $state_id     = $_POST['state_id'] ?? '';

    // Optional password change fields
    $current_password = $_POST['current_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Check 1: Full name (3-100 chars, letters, spaces, and ' . @ / only)
    if (!preg_match("/^[a-zA-Z\s'.@\/]{3,100}$/", $full_name)) {
        $errors[] = "Full name must be 3-100 characters (letters, spaces, and ' . @ / only).";
    }

    // Check 2: Malaysian mobile number
    if (!preg_match('/^(\+60|0)1[0-9]{8,9}$/', $phone)) {
        $errors[] = "Phone must be a valid Malaysian mobile (e.g. 0128765432).";
    }

    // Check 3: Address, postcode, city, and state
    if (strlen($address_line) < 10 || strlen($address_line) > 200) {
        $errors[] = "Delivery address must be between 10 and 200 characters.";
    }
    if (!preg_match('/^[0-9]{5}$/', $postcode)) {
        $errors[] = "Postcode must be 5 digits.";
    }
    if (strlen($city) < 2 || strlen($city) > 80) {
        $errors[] = "Please enter a valid city.";
    }
    if (empty($state_id)) {
        $errors[] = "Please select your state.";
    }

    // Check 4: Only check password rules if the user typed a new password
    $change_password = false;
    if ($new_password !== '' || $confirm_password !== '' || $current_password !== '') {
        $change_password = true;

        // Fetch current password hash from database to verify old password
        $pw_stmt = $pdo->prepare("SELECT password_hash FROM users WHERE user_id = ?");
        $pw_stmt->execute([$user_id]);
        $db_user = $pw_stmt->fetch();

        if (!$db_user || !password_verify($current_password, $db_user['password_hash'])) {
            $errors[] = "Current password is incorrect.";
        }
        if (strlen($new_password) < 10 || strlen($new_password) > 64 ||
            !preg_match('/[A-Z]/', $new_password) ||
            !preg_match('/[a-z]/', $new_password) ||
            !preg_match('/[0-9]/', $new_password) ||
            !preg_match('/[^a-zA-Z0-9]/', $new_password)) {
            $errors[] = "New password must be 10-64 chars with uppercase, lowercase, number, and symbol.";
        }
        if ($new_password !== $confirm_password) {
            $errors[] = "New passwords do not match.";
        }
    }

    // 4. If NO errors, update the database
    if (empty($errors)) {
        $sql = "UPDATE users
                SET full_name = ?, phone = ?, address_line = ?, postcode = ?, city = ?, state_id = ?
                WHERE user_id = ?";
        $update = $pdo->prepare($sql);
        $update->execute([$full_name, $phone, $address_line, $postcode, $city, $state_id, $user_id]);

        // Update session name too
        $_SESSION['full_name'] = $full_name;

        // Also update password if user requested a password change
        if ($change_password) {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $pw_update = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
            $pw_update->execute([$new_hash, $user_id]);
        }

        $success = "Profile updated successfully!";
    }
}

// 5. Load the user's latest details from the database to display in the form
$user_stmt = $pdo->prepare("SELECT full_name, email, phone, address_line, postcode, city, state_id FROM users WHERE user_id = ?");
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile - MupokBeli Sarawak</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="assets/images/logo/favicon.png">
</head>
<body>
    <?php require __DIR__ . '/includes/nav.php'; ?>

    <h2>My Profile</h2>

    <?php if ($success !== ''): ?>
        <p style="color: green;"><?= e($success) ?></p>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <ul style="color: red;">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="POST" action="profile.php">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <label>Email (cannot be changed):</label><br>
        <input type="email" value="<?= e($user['email']) ?>" disabled><br><br>

        <label>Full Name:</label><br>
        <input type="text" name="full_name" required minlength="3" maxlength="100" value="<?= e($user['full_name']) ?>"><br><br>

        <label>Malaysian Mobile Number:</label><br>
        <input type="text" name="phone" required value="<?= e($user['phone']) ?>"><br><br>

        <label>Delivery Address:</label><br>
        <textarea name="address_line" required minlength="10" maxlength="200"><?= e($user['address_line']) ?></textarea><br><br>

        <label>Postcode (5 digits):</label><br>
        <input type="text" name="postcode" required maxlength="5" value="<?= e($user['postcode']) ?>"><br><br>

        <label>City:</label><br>
        <input type="text" name="city" required maxlength="80" value="<?= e($user['city']) ?>"><br><br>

        <label>State:</label><br>
        <select name="state_id" required>
            <option value="">-- Choose State --</option>
            <?php foreach ($states as $s): ?>
                <option value="<?= $s['state_id'] ?>" <?= ($user['state_id'] == $s['state_id']) ? 'selected' : '' ?>>
                    <?= e($s['state_name']) ?>
                </option>
            <?php endforeach; ?>
        </select><br><br>

        <hr>
        <h3>Change Password (Optional)</h3>
        <p>Leave these blank if you do not want to change your password.</p>

        <label>Current Password:</label><br>
        <input type="password" name="current_password"><br><br>

        <label>New Password (10+ chars, upper, lower, number, symbol):</label><br>
        <input type="password" name="new_password" minlength="10" maxlength="64"><br><br>

        <label>Confirm New Password:</label><br>
        <input type="password" name="confirm_password" minlength="10" maxlength="64"><br><br>

        <button type="submit">Save Changes</button>
    </form>
</body>
</html>