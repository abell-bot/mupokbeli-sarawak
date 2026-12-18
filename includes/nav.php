<?php
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>
<nav aria-label="Main navigation">
    <a href="index.php"<?= $currentPage === 'index.php' ? ' aria-current="page"' : '' ?>>Home</a> |
    <a href="productlist.php"<?= $currentPage === 'productlist.php' ? ' aria-current="page"' : '' ?>>All crafts</a> |
    <a href="cart.php"<?= $currentPage === 'cart.php' ? ' aria-current="page"' : '' ?>>Cart</a>
    <?php if (!empty($_SESSION['user_id'])): ?>
        | <a href="order_history.php"<?= $currentPage === 'order_history.php' ? ' aria-current="page"' : '' ?>>Order History</a>
        | <a href="profile.php"<?= $currentPage === 'profile.php' ? ' aria-current="page"' : '' ?>>My Profile</a>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            | <a href="admin/dashboard.php">Admin</a>
        <?php endif; ?>
        | <a href="logout.php">Logout</a>
    <?php else: ?>
        | <a href="login.php"<?= $currentPage === 'login.php' ? ' aria-current="page"' : '' ?>>Login</a>
        | <a href="register.php"<?= $currentPage === 'register.php' ? ' aria-current="page"' : '' ?>>Register</a>
    <?php endif; ?>
</nav>