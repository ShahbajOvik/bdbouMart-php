<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$message = '';
$error   = '';
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price       = trim($_POST['price'] ?? '');
    $category_id = $_POST['category_id'] ?? 0;
    $hot_deal    = isset($_POST['hot_deal']) ? 1 : 0;
    $discount    = $_POST['discount_percent'] !== '' ? (int)$_POST['discount_percent'] : null;

    $sizes   = $_POST['size_name'] ?? [];
    $size_qty = $_POST['size_quantity'] ?? [];

    $errors = [];
    if ($title === '') {
        $errors[] = 'Product title is required.';
    }
    if ($price === '' || !is_numeric($price) || $price <= 0) {
        $errors[] = 'Please enter a valid price (greater than 0).';
    }
    if ($category_id <= 0) {
        $errors[] = 'Please select a category.';
    }

    // Validate sizes
    $valid_sizes = [];
    $total_qty = 0;
    foreach ($sizes as $i => $size) {
        $size = trim($size);
        $qty  = isset($size_qty[$i]) ? max(0, (int)$size_qty[$i]) : 0;
        if ($size === '' && $qty === 0) continue;
        if ($size === '') {
            $errors[] = 'Size name cannot be empty.';
            continue;
        }
        if (isset($valid_sizes[$size])) {
            $errors[] = 'Duplicate size "' . htmlspecialchars($size) . '" found.';
            continue;
        }
        $valid_sizes[$size] = $qty;
        $total_qty += $qty;
    }

    $image_name = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_info     = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type     = finfo_file($file_info, $_FILES['image']['tmp_name']);
        finfo_close($file_info);

        if (!in_array($mime_type, $allowed_types)) {
            $errors[] = 'Only JPG, PNG, GIF, and WebP images are allowed.';
        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Image must be less than 5MB.';
        } else {
            $ext        = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image_name = uniqid('prod_', true) . '.' . $ext;
            $upload_dir = '../uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name)) {
                $errors[] = 'Failed to upload image. Check folder permissions.';
            }
        }
    } else {
        $errors[] = 'Please select a product image.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO products (title, description, price, image, category_id, hot_deal, discount_percent, quantity) VALUES (:title, :description, :price, :image, :category_id, :hot_deal, :discount_percent, :quantity)");
            $stmt->execute([
                ':title'           => $title,
                ':description'     => $description,
                ':price'           => $price,
                ':image'           => $image_name,
                ':category_id'     => $category_id,
                ':hot_deal'        => $hot_deal,
                ':discount_percent'=> $discount,
                ':quantity'        => $total_qty,
            ]);
            $product_id = $pdo->lastInsertId();

            if (!empty($valid_sizes)) {
                $size_stmt = $pdo->prepare("INSERT INTO product_sizes (product_id, size, quantity) VALUES (:product_id, :size, :quantity)");
                foreach ($valid_sizes as $size => $qty) {
                    $size_stmt->execute([
                        ':product_id' => $product_id,
                        ':size'       => $size,
                        ':quantity'   => $qty,
                    ]);
                }
            }

            $pdo->commit();
            $message = 'Product "' . htmlspecialchars($title) . '" uploaded successfully!';
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to save product: ' . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$page_title = 'Add Product';
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold"><i class="fa-solid fa-plus-square"></i> Add Product</h4>
    <a href="dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
</div>

<div class="card">
    <div class="card-body">
        <?php if ($message !== ''): ?>
            <div class="alert alert-success"><?= $message ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">Product Image <span class="text-danger">*</span></label>
                <input type="file" class="form-control" name="image" accept="image/*" required>
                <div class="form-text">Accepted: JPG, PNG, GIF, WebP (max 5MB)</div>
            </div>

            <div class="mb-3">
                <label class="form-label">Product Title <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="title" placeholder="e.g. Wireless Bluetooth Headphones" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="4" placeholder="Describe the product..."></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Price ($) <span class="text-danger">*</span></label>
                <input type="number" class="form-control" name="price" step="0.01" min="0.01" placeholder="e.g. 49.99" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Category <span class="text-danger">*</span></label>
                <select class="form-select" name="category_id" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Size Variants -->
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="fa-solid fa-ruler"></i> Size Variants & Stock</span>
                    <button type="button" class="btn btn-sm btn-primary" id="addSizeRow"><i class="fa-solid fa-plus"></i> Add Size</button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0" id="sizeTable">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:40%;">Size</th>
                                    <th style="width:40%;">Quantity</th>
                                    <th style="width:20%;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        <input type="text" class="form-control form-control-sm" name="size_name[]" placeholder="e.g. S, M, L, XL">
                                    </td>
                                    <td>
                                        <input type="number" class="form-control form-control-sm size-qty" name="size_quantity[]" min="0" value="0">
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-danger remove-size-row"><i class="fa-solid fa-trash"></i></button>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="table-active">
                                    <td class="text-end fw-bold">Total Stock:</td>
                                    <td colspan="2"><span id="totalStockDisplay">0</span></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="form-text mt-2">Add at least one size variant. Products without sizes will show as out of stock.</div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="hot_deal" id="hot_deal" value="1">
                        <label class="form-check-label fw-bold" for="hot_deal">
                            <i class="fa-solid fa-fire text-danger"></i> Mark as Hot Deal
                        </label>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Discount Percentage (optional)</label>
                        <input type="number" class="form-control" name="discount_percent" min="0" max="100" placeholder="e.g. 25">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-success"><i class="fa-solid fa-cloud-upload-alt"></i> Upload Product</button>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    function updateTotal() {
        var total = 0;
        $('.size-qty').each(function() {
            total += parseInt($(this).val()) || 0;
        });
        $('#totalStockDisplay').text(total);
    }

    $('#addSizeRow').on('click', function() {
        var row = `<tr>
            <td><input type="text" class="form-control form-control-sm" name="size_name[]" placeholder="e.g. S, M, L, XL"></td>
            <td><input type="number" class="form-control form-control-sm size-qty" name="size_quantity[]" min="0" value="0"></td>
            <td><button type="button" class="btn btn-sm btn-danger remove-size-row"><i class="fa-solid fa-trash"></i></button></td>
        </tr>`;
        $('#sizeTable tbody').append(row);
    });

    $(document).on('click', '.remove-size-row', function() {
        if ($('#sizeTable tbody tr').length > 1) {
            $(this).closest('tr').remove();
            updateTotal();
        } else {
            alert('At least one size row is required.');
        }
    });

    $(document).on('input', '.size-qty', updateTotal);
});
</script>

<?php require_once '../includes/footer.php'; ?>
