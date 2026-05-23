<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$message = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '') {
        $error = 'Category name is required.';
    } else {
        $check = $pdo->prepare("SELECT id FROM categories WHERE name = :name LIMIT 1");
        $check->execute([':name' => $name]);

        if ($check->fetch()) {
            $error = 'Category "' . htmlspecialchars($name) . '" already exists.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (:name, :description)");
            $stmt->execute([
                ':name'        => $name,
                ':description' => $description,
            ]);
            $message = 'Category "' . htmlspecialchars($name) . '" created successfully!';
        }
    }
}

$page_title = 'Add Category';
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold"><i class="fa-solid fa-folder-plus"></i> Add Category</h4>
    <a href="dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
</div>

<div class="card">
    <div class="card-body">
        <?php if ($message !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Category Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="name" placeholder="e.g. Electronics" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3" placeholder="Brief description"></textarea>
            </div>
            <button type="submit" class="btn btn-admin"><i class="fa-solid fa-check"></i> Create Category</button>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
