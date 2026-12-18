<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// TMN3223 Web Application Development - Final Assessment
// Module Owner: Member 7 (Mohamad Haziq Iman Bin Rosli - 105015) - Admin Panel
// Purpose: Create, edit, toggle status, and delete product categories
// ============================================================================

require_once __DIR__ . '/../includes/auth.php';

// Block non-admins.
require_admin();

$message = '';
$error = '';

// Makes a URL-friendly slug: 'Rattan Basketry' becomes 'rattan-basketry'.
function build_category_slug(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return substr($slug, 0, 90);
}

// One form handles 3 actions: create, update and delete.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verify_csrf();

    $action = (string) $_POST['action'];

    if (!isset($pdo)) {
        $error = 'Database connection is unavailable.';
    } elseif ($action === 'create' || $action === 'update') {
        $category_id = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
        $category_name = trim((string) ($_POST['category_name'] ?? ''));
        $raw_slug = trim((string) ($_POST['category_slug'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        // Use the typed slug, or build one from the name if the box is empty.
        $category_slug = $raw_slug !== ''
            ? build_category_slug($raw_slug)
            : build_category_slug($category_name);

        $name_len = mb_strlen($category_name, 'UTF-8');
        $slug_len = strlen($category_slug);
        $desc_len = mb_strlen($description, 'UTF-8');

        // Checks run in order. The first failed check sets $error and the rest are skipped.
        if ($action === 'update' && $category_id <= 0) {
            $error = 'Invalid category ID for update.';
        } elseif ($name_len < 2 || $name_len > 80) {
            $error = 'Category name must be between 2 and 80 characters.';
        } elseif ($slug_len < 2 || $slug_len > 90) {
            $error = 'Category slug must be between 2 and 90 characters.';
        } elseif ($desc_len < 5 || $desc_len > 300) {
            $error = 'Description must be between 5 and 300 characters.';
        } else {
            try {
                // UPDATE an existing category.
                if ($action === 'update') {
                    $stmt = $pdo->prepare('
                        UPDATE categories
                        SET category_name = :category_name,
                            category_slug = :category_slug,
                            description = :description,
                            is_active = :is_active
                        WHERE category_id = :id
                    ');
                    $stmt->execute([
                        ':category_name' => $category_name,
                        ':category_slug' => $category_slug,
                        ':description'   => $description,
                        ':is_active'     => $is_active,
                        ':id'            => $category_id,
                    ]);
                    $message = "Category '{$category_name}' updated.";
                } else {
                    $stmt = $pdo->prepare('
                        INSERT INTO categories (category_name, category_slug, description, is_active)
                        VALUES (:category_name, :category_slug, :description, :is_active)
                    ');
                    $stmt->execute([
                        ':category_name' => $category_name,
                        ':category_slug' => $category_slug,
                        ':description'   => $description,
                        ':is_active'     => $is_active,
                    ]);
                    $message = "Category '{$category_name}' added.";
                }
            } catch (PDOException $e) {
                error_log('Categories save error: ' . $e->getMessage());
                $err_text = $e->getMessage();
                if (str_contains($err_text, '1062') || str_contains($err_text, 'Duplicate')) {
                    $error = 'That category name or slug already exists.';
                } else {
                    $error = 'Unable to save category. Please check your input and try again.';
                }
            }
        }
    // DELETE. Fails if products still use this category (foreign key).
    } elseif ($action === 'delete') {
        $category_id = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;

        if ($category_id <= 0) {
            $error = 'Invalid category ID.';
        } else {
            try {
                $stmt = $pdo->prepare('DELETE FROM categories WHERE category_id = :id');
                $stmt->execute([':id' => $category_id]);

                if ($stmt->rowCount() > 0) {
                    $message = 'Category deleted.';
                } else {
                    $error = 'Category not found.';
                }
            } catch (PDOException $e) {
                error_log('Categories delete error: ' . $e->getMessage());
                $err_text = $e->getMessage();
                if (str_contains($err_text, '1451') || str_contains($err_text, 'foreign key constraint')) {
                    $error = 'Cannot delete category while products are linked to it. Mark it Inactive instead.';
                } else {
                    $error = 'Unable to delete category.';
                }
            }
        }
    }
}

// If ?edit=ID is in the URL, load that category into the form.
$editing = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit']) && (int) $_GET['edit'] > 0 && isset($pdo)) {
    try {
        $stmt = $pdo->prepare('
            SELECT category_id, category_name, category_slug, description, is_active
            FROM categories
            WHERE category_id = :id
        ');
        $stmt->execute([':id' => (int) $_GET['edit']]);
        $row = $stmt->fetch();
        if ($row) {
            $editing = $row;
        }
    } catch (PDOException $e) {
        error_log('Categories edit fetch error: ' . $e->getMessage());
    }
}

// List all categories for the table.
$categories = [];
if (isset($pdo)) {
    try {
        $stmt = $pdo->query('
            SELECT category_id, category_name, category_slug, description, is_active, created_at
            FROM categories
            ORDER BY category_id ASC
        ');
        $categories = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Categories list error: ' . $e->getMessage());
        $error = 'Unable to load categories.';
    }
}

// Form token, sent in every form on this page.
$token = csrf_token();
// ADD or UPDATE mode for the form.
$form_action = $editing ? 'update' : 'create';
$form_id = $editing ? (int) $editing['category_id'] : 0;
$form_name = $editing ? (string) $editing['category_name'] : '';
$form_slug = $editing ? (string) $editing['category_slug'] : '';
$form_desc = $editing ? (string) $editing['description'] : '';
$form_active = $editing ? ((int) $editing['is_active'] === 1) : true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Categories | Mupok Beli</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
    .category-status {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .category-status input {
        width: 18px !important;
        margin: 0;
    }
    </style>
    <link rel="icon" type="image/png" href="../assets/images/logo/favicon.png">
</head>
<body>
    <h1>Categories</h1>

    <?php include __DIR__ . '/../includes/admin_nav.php'; ?>

    <?php if ($message !== ''): ?>
        <p class="alert-success"><strong><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></strong></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="alert-error"><strong><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></strong></p>
    <?php endif; ?>

    <!-- Heading changes when editing -->
    <h2><?php echo $editing ? 'Edit Category #' . $form_id : 'Add Category'; ?></h2>
    <!-- Form sends data back to categories.php. ?edit=ID keeps edit mode. -->
    <form method="POST" action="categories.php<?php echo $editing ? '?edit=' . $form_id : ''; ?>">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="action" value="<?php echo htmlspecialchars($form_action, ENT_QUOTES, 'UTF-8'); ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="category_id" value="<?php echo $form_id; ?>">
        <?php endif; ?>

        <div>
            <label for="category_name">Category Name (2–80 chars):</label><br>
            <input type="text" id="category_name" name="category_name" maxlength="80" required
                   value="<?php echo htmlspecialchars($form_name, ENT_QUOTES, 'UTF-8'); ?>">
        </div><br>

        <div>
            <label for="category_slug">Slug (optional, auto-generated if left blank):</label><br>
            <input type="text" id="category_slug" name="category_slug" maxlength="90"
                   value="<?php echo htmlspecialchars($form_slug, ENT_QUOTES, 'UTF-8'); ?>">
        </div><br>

        <div>
            <label for="description">Description (5–300 chars):</label><br>
            <textarea id="description" name="description" rows="3" cols="50" maxlength="300" required><?php echo htmlspecialchars($form_desc, ENT_QUOTES, 'UTF-8'); ?></textarea>
        </div><br>

        <div class="category-status">
            <input
                type="checkbox"
                id="is_active"
                name="is_active"
                value="1"
                <?php echo $form_active ? 'checked' : ''; ?>
            >
            <label for="is_active">Active</label>
        </div>

        <button type="submit"><?php echo $editing ? 'Update Category' : 'Add Category'; ?></button>
        <?php if ($editing): ?>
            <a href="categories.php">Cancel</a>
        <?php endif; ?>
    </form>

    <hr>

    <!-- Category list: one row per category -->
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Slug</th>
                <th>Description</th>
                <th>Status</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $cat): ?>
                <?php $cid = (int) $cat['category_id']; ?>
                <tr>
                    <td><?php echo $cid; ?></td>
                    <td><?php echo htmlspecialchars((string) $cat['category_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $cat['category_slug'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $cat['description'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo ((int) $cat['is_active'] === 1) ? 'Active' : 'Inactive'; ?></td>
                    <td><?php echo htmlspecialchars((string) $cat['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <a href="categories.php?edit=<?php echo $cid; ?>">Edit</a>
                        <!-- Delete form. data-confirm asks 'Are you sure?' first. -->
                        <form method="POST" action="categories.php" style="display:inline;" data-confirm="Delete this category?">
                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="category_id" value="<?php echo $cid; ?>">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- admin.js: confirmations, slug helper and character counters -->
    <script src="../assets/js/admin.js"></script>
</body>
</html>