<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// TMN3223 Web Application Development - Final Assessment
// Module Owner: Member 7 (Mohamad Haziq Iman Bin Rosli - 105015) - Admin Panel
// Purpose: View members/users, filter by role, and safely manage account status and role
// ============================================================================

require_once __DIR__ . '/../includes/auth.php';

// Only allow logged-in admins
require_admin();

$message = '';
$error = '';

// Who is logged in, so an admin cannot lock themselves out
$current_admin_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;

// ---- SAVE A ROLE / STATUS CHANGE (POST) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'], $_POST['role'], $_POST['is_active'])) {
    // Check the form token
    verify_csrf();

    $target_id = (int) $_POST['user_id'];
    $new_role = trim((string) $_POST['role']);
    // Active must be 0 or 1
    $new_active = filter_var($_POST['is_active'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0, 'max_range' => 1],
    ]);

    if ($target_id <= 0 || !in_array($new_role, ['member', 'admin'], true) || $new_active === false || !isset($pdo)) {
        $error = 'Invalid member update request.';
    } elseif ($target_id === $current_admin_id && ($new_role !== 'admin' || (int) $new_active !== 1)) {
        // Stop an admin from removing their own admin access
        $error = 'You cannot deactivate or change your own admin role while logged in.';
    } else {
        try {
            // TRANSACTION + FOR UPDATE: read and change this user safely
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT user_id, full_name, role, is_active FROM users WHERE user_id = :id FOR UPDATE');
            $stmt->execute([':id' => $target_id]);
            $target_user = $stmt->fetch();

            if (!$target_user) {
                $pdo->rollBack();
                $error = 'User account not found.';
            } else {
                // Was this user an active admin before, and will they be after?
                $was_active_admin = ($target_user['role'] === 'admin' && (int) $target_user['is_active'] === 1);
                $will_be_active_admin = ($new_role === 'admin' && (int) $new_active === 1);

                if ($was_active_admin && !$will_be_active_admin) {
                    // Never allow the LAST active admin to be removed
                    $count_stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1");
                    $active_admins = (int) $count_stmt->fetchColumn();
                    if ($active_admins <= 1) {
                        $pdo->rollBack();
                        $error = 'At least one active admin account must remain in the system.';
                    }
                }

                if ($error === '') {
                    // Save the new role and active status
                    $upd = $pdo->prepare('
                        UPDATE users
                        SET role = :role,
                            is_active = :is_active
                        WHERE user_id = :id
                    ');
                    $upd->execute([
                        ':role'      => $new_role,
                        ':is_active' => (int) $new_active,
                        ':id'        => $target_id,
                    ]);
                    $pdo->commit();
                    $message = 'Updated account settings for ' . (string) $target_user['full_name'] . '.';
                }
            }
        } catch (PDOException $e) {
            // Undo the change if anything failed
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Member update failed: ' . $e->getMessage());
            $error = 'Could not update member account. Please try again.';
        }
    }
}

// ---- READ THE ROLE FILTER FROM THE URL ----
// members.php?role=member  or  members.php?role=admin  (anything else = all)
$role_filter = $_GET['role'] ?? 'all';
if (!in_array($role_filter, ['member', 'admin'], true)) {
    $role_filter = 'all';
}

// ---- LOAD THE MEMBER LIST ----
// password_hash is NOT selected, so it is never shown
$users = [];
if (isset($pdo)) {
    try {
        if ($role_filter === 'all') {
            // Show everyone
            $stmt = $pdo->query('
                SELECT user_id, full_name, email, phone, city, role, is_active, created_at
                FROM users
                ORDER BY user_id ASC
            ');
        } else {
            // Show only this role (value goes through a prepared statement)
            $stmt = $pdo->prepare('
                SELECT user_id, full_name, email, phone, city, role, is_active, created_at
                FROM users
                WHERE role = :role
                ORDER BY user_id ASC
            ');
            $stmt->execute([':role' => $role_filter]);
        }
        $users = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Users load failed: ' . $e->getMessage());
        $error = 'Could not load users.';
    }
}

// Form token, sent with every Save form
$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Members | Mupok Beli</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <h1>Members &amp; Accounts</h1>

    <p>
        <a href="products.php">Products</a> |
        <a href="orders.php">Orders</a> |
        <a href="categories.php">Categories</a> |
        <a href="members.php">Members</a> |
        <a href="transactions.php">Transactions</a>
    </p>

    <!-- Role filter links -->
    <p>
        Show:
        <a href="members.php?role=all">All</a> |
        <a href="members.php?role=member">Members</a> |
        <a href="members.php?role=admin">Admins</a>
    </p>

    <?php if ($message !== ''): ?>
        <p class="alert-success"><strong><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></strong></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="alert-error"><strong><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></strong></p>
    <?php endif; ?>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>City</th>
                <th>Role</th>
                <th>Status</th>
                <th>Update</th>
                <th>Joined</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($users)): ?>
                <tr>
                    <td colspan="9">No users found for this filter.</td>
                </tr>
            <?php endif; ?>

            <?php foreach ($users as $u): ?>
                <?php $uid = (int) $u['user_id']; ?>
                <tr>
                    <td><?php echo $uid; ?></td>
                    <td><?php echo htmlspecialchars((string) $u['full_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $u['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $u['phone'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $u['city'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $u['role'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo ((int) $u['is_active'] === 1) ? 'Active' : 'Inactive'; ?></td>
                    <td>
                        <!-- Keeps the current filter after saving -->
                        <form method="POST" action="members.php?role=<?php echo htmlspecialchars($role_filter, ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;">
                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="user_id" value="<?php echo $uid; ?>">

                            <!-- Role dropdown: member or admin -->
                            <select name="role">
                                <option value="member" <?php echo ($u['role'] === 'member') ? 'selected' : ''; ?>>member</option>
                                <option value="admin" <?php echo ($u['role'] === 'admin') ? 'selected' : ''; ?>>admin</option>
                            </select>

                            <!-- Status dropdown: Active or Inactive -->
                            <select name="is_active">
                                <option value="1" <?php echo ((int) $u['is_active'] === 1) ? 'selected' : ''; ?>>Active</option>
                                <option value="0" <?php echo ((int) $u['is_active'] === 0) ? 'selected' : ''; ?>>Inactive</option>
                            </select>

                            <button type="submit">Save</button>
                        </form>
                    </td>
                    <td><?php echo htmlspecialchars((string) $u['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>