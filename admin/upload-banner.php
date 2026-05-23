<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$page_title = 'Upload / Edit Banner';
$edit_id    = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$banner     = null;

if ($edit_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM banners WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $edit_id]);
    $banner = $stmt->fetch();
    if (!$banner) {
        $_SESSION['flash_error'] = 'Banner not found.';
        header('Location: banners.php');
        exit;
    }
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title      = trim($_POST['title'] ?? '');
    $subtitle   = trim($_POST['subtitle'] ?? '');
    $btn_text   = trim($_POST['button_text'] ?? '');
    $btn_link   = trim($_POST['button_link'] ?? '');
    $status     = $_POST['status'] ?? 'active';

    if ($edit_id === 0) {
        $count = $pdo->query("SELECT COUNT(*) FROM banners")->fetchColumn();
        if ($count >= 3) {
            $error = 'Maximum 3 banners allowed. Delete an existing banner first.';
        }
    }

    $image_name = $banner['image'] ?? '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file_error = $_FILES['image']['error'];
        if ($file_error !== UPLOAD_ERR_OK) {
            $php_errors = [
                UPLOAD_ERR_INI_SIZE   => 'File exceeds server limit (' . ini_get('upload_max_filesize') . ').',
                UPLOAD_ERR_FORM_SIZE  => 'File exceeds form size limit.',
                UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
                UPLOAD_ERR_NO_TMP_DIR => 'Server missing temp folder.',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
                UPLOAD_ERR_EXTENSION  => 'Upload blocked by extension.',
            ];
            $error = $php_errors[$file_error] ?? 'Unknown upload error (' . $file_error . ').';
        } else {
            $allowed  = ['jpg', 'jpeg', 'png', 'webp'];
            $tmp_name = $_FILES['image']['tmp_name'];
            $original = $_FILES['image']['name'];
            $ext      = strtolower(pathinfo($original, PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) {
                $error = 'Invalid file type. Only JPG, JPEG, PNG, WEBP allowed.';
            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                $error = 'Image size must be under 5MB.';
            } else {
                $image_name = uniqid('banner_', true) . '.' . $ext;
                $upload_dir = __DIR__ . '/../uploads/banners/';
                $moved = move_uploaded_file($tmp_name, $upload_dir . $image_name);
                if (!$moved) {
                    $error = 'Failed to save file. Check folder permissions.';
                } else {
                    if ($banner && $banner['image'] !== '' && $banner['image'] !== $image_name) {
                        $old_file = $upload_dir . $banner['image'];
                        if (file_exists($old_file)) {
                            unlink($old_file);
                        }
                    }
                }
            }
        }
    } elseif ($edit_id === 0 && $image_name === '') {
        $error = 'Please select an image.';
    }

    if ($error === '') {
        if ($edit_id > 0) {
            $stmt = $pdo->prepare("UPDATE banners SET title = :title, subtitle = :subtitle, button_text = :button_text, button_link = :button_link, image = :image, status = :status WHERE id = :id");
            $stmt->execute([
                ':title'       => $title,
                ':subtitle'    => $subtitle,
                ':button_text' => $btn_text,
                ':button_link' => $btn_link,
                ':image'       => $image_name,
                ':status'      => $status,
                ':id'          => $edit_id,
            ]);
            $_SESSION['flash_message'] = 'Banner updated successfully.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO banners (title, subtitle, button_text, button_link, image, status) VALUES (:title, :subtitle, :button_text, :button_link, :image, :status)");
            $stmt->execute([
                ':title'       => $title,
                ':subtitle'    => $subtitle,
                ':button_text' => $btn_text,
                ':button_link' => $btn_link,
                ':image'       => $image_name,
                ':status'      => $status,
            ]);
            $_SESSION['flash_message'] = 'Banner uploaded successfully.';
        }
        header('Location: banners.php');
        exit;
    }
}

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold"><i class="fa-solid fa-<?= $edit_id > 0 ? 'pen-to-square' : 'cloud-arrow-up' ?>"></i> <?= $edit_id > 0 ? 'Edit Banner' : 'Upload New Banner' ?></h3>
    <a href="banners.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to Banners</a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label class="form-label">Banner Title</label>
                        <input type="text" class="form-control" name="title" maxlength="255" value="<?= htmlspecialchars($banner['title'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subtitle</label>
                        <textarea class="form-control" name="subtitle" rows="2"><?= htmlspecialchars($banner['subtitle'] ?? '') ?></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Button Text</label>
                            <input type="text" class="form-control" name="button_text" maxlength="100" value="<?= htmlspecialchars($banner['button_text'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Button Link</label>
                            <input type="text" class="form-control" name="button_link" maxlength="255" value="<?= htmlspecialchars($banner['button_link'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="active" <?= ($banner['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($banner['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Banner Image</label>
                        <?php if ($edit_id > 0 && !empty($banner['image'])): ?>
                            <div class="mb-2">
                                <img src="../uploads/banners/<?= htmlspecialchars($banner['image']) ?>"
                                     alt="Current banner"
                                     class="img-fluid rounded"
                                     style="max-height:150px;width:100%;object-fit:cover;"
                                     onerror="this.src='https://placehold.co/400x150/e2e8f0/64748b?text=No+Image'">
                                <small class="text-muted d-block mt-1">Current image</small>
                            </div>
                        <?php endif; ?>
                        <div class="upload-zone border rounded p-4 text-center" style="cursor:pointer;background:#f8f9fa;">
                            <i class="fa-solid fa-cloud-arrow-up fa-2x text-muted mb-2"></i>
                            <p class="mb-1 small">Click to upload or drag & drop</p>
                            <p class="text-muted small mb-2">JPG, JPEG, PNG, WEBP (max 5MB)</p>
                            <input type="file" class="form-control" name="image" accept=".jpg,.jpeg,.png,.webp" <?= $edit_id === 0 ? 'required' : '' ?>>
                        </div>
                    </div>
                </div>
            </div>
            <hr>
            <button type="submit" class="btn btn-admin"><i class="fa-solid fa-floppy-disk"></i> <?= $edit_id > 0 ? 'Update Banner' : 'Upload Banner' ?></button>
            <a href="banners.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
