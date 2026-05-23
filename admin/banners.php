<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$page_title = 'Manage Banners';

$banners = $pdo->query("SELECT * FROM banners ORDER BY created_at DESC")->fetchAll();

$flash_message = $_SESSION['flash_message'] ?? '';
$flash_error   = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_message'], $_SESSION['flash_error']);

require_once '../includes/header.php';
?>

<?php if ($flash_message !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($flash_message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($flash_error !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($flash_error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold"><i class="fa-solid fa-images"></i> Manage Banners</h3>
    <a href="upload-banner.php" class="btn btn-admin"><i class="fa-solid fa-plus-circle"></i> Add New Banner</a>
</div>

<div class="card">
    <div class="card-body">
        <?php if (count($banners) > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Image</th>
                            <th>Title</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($banners as $b): ?>
                            <tr>
                                <td><?= $b['id'] ?></td>
                                <td>
                                    <img src="../uploads/banners/<?= htmlspecialchars($b['image']) ?>"
                                         alt="<?= htmlspecialchars($b['title'] ?? 'Banner') ?>"
                                         style="width:120px;height:60px;object-fit:cover;border-radius:4px;"
                                         onerror="this.src='https://placehold.co/120x60/e2e8f0/64748b?text=No+Image'">
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($b['title'] ?? 'Untitled') ?></strong>
                                    <?php if (!empty($b['subtitle'])): ?>
                                        <br><small class="text-muted"><?= htmlspecialchars($b['subtitle']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($b['status'] === 'active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('M j, Y', strtotime($b['created_at'])) ?></td>
                                <td>
                                    <a href="upload-banner.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-warning"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                                    <a href="delete-banner.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this banner?')"><i class="fa-solid fa-trash"></i> Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-secondary mb-0">No banners found. <a href="upload-banner.php">Upload one</a>.</div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
