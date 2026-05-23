<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$cat_count   = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$prod_count  = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$order_count = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pending_count = $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'pending'")->fetchColumn();

$page_title = 'Admin Dashboard';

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
    <h3 class="fw-bold"><i class="fa-solid fa-gauge"></i> Dashboard</h3>
    <a href="logout.php" class="btn btn-outline-danger btn-sm" onclick="return confirm('Logout?')"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
</div>

<div class="alert alert-info d-flex align-items-center">
    <i class="fa-solid fa-user-circle me-2"></i> Welcome back, <strong class="ms-1"><?= htmlspecialchars($_SESSION['admin_username']) ?></strong>!
</div>

<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card text-white bg-primary">
            <div class="card-body d-flex align-items-center">
                <i class="fa-solid fa-tags fa-2x me-3"></i>
                <div>
                    <h5 class="card-title mb-0"><?= $cat_count ?></h5>
                    <small>Categories</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card text-white bg-success">
            <div class="card-body d-flex align-items-center">
                <i class="fa-solid fa-cubes fa-2x me-3"></i>
                <div>
                    <h5 class="card-title mb-0"><?= $prod_count ?></h5>
                    <small>Products</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card text-white bg-warning">
            <div class="card-body d-flex align-items-center">
                <i class="fa-solid fa-truck fa-2x me-3"></i>
                <div>
                    <h5 class="card-title mb-0"><?= $order_count ?> <small style="font-size:14px;">(<?= $pending_count ?> pending)</small></h5>
                    <small>Orders</small>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-body text-center py-4">
                <i class="fa-solid fa-folder-plus fa-3x text-primary"></i>
                <h5 class="mt-3">Manage Categories</h5>
                <p class="text-muted small">Add, edit, or remove product categories.</p>
                <a href="add-category.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus-circle"></i> Add New</a>
                <a href="dashboard.php#categories-table" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-eye"></i> View All</a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card">
            <div class="card-body text-center py-4">
                <i class="fa-solid fa-plus-square fa-3x text-success"></i>
                <h5 class="mt-3">Manage Products</h5>
                <p class="text-muted small">Upload, edit, or remove products.</p>
                <a href="add-product.php" class="btn btn-success btn-sm"><i class="fa-solid fa-plus-circle"></i> Add New</a>
                <a href="dashboard.php#products-table" class="btn btn-outline-success btn-sm"><i class="fa-solid fa-eye"></i> View All</a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card">
            <div class="card-body text-center py-4">
                <i class="fa-solid fa-truck fa-3x" style="color:#c9151b;"></i>
                <h5 class="mt-3">Manage Orders</h5>
                <p class="text-muted small">View, update status, and manage orders.</p>
                <a href="orders.php" class="btn btn-sm" style="background:#c9151b;color:#fff;"><i class="fa-solid fa-eye me-1"></i> View Orders</a>
            </div>
        </div>
    </div>
</div>

<hr>

<h4 class="fw-bold mb-3" id="categories-table"><i class="fa-solid fa-tags"></i> All Categories</h4>
<?php
$categories = $pdo->query("SELECT * FROM categories ORDER BY created_at DESC")->fetchAll();
?>
<?php if (count($categories) > 0): ?>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><?= $cat['id'] ?></td>
                        <td><strong><?= htmlspecialchars($cat['name']) ?></strong></td>
                        <td><?= htmlspecialchars($cat['description']) ?></td>
                        <td><?= date('M j, Y', strtotime($cat['created_at'])) ?></td>
                        <td>
                            <a href="edit-category.php?id=<?= $cat['id'] ?>" class="btn btn-sm btn-warning"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                            <a href="delete-category.php?id=<?= $cat['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this category? Products in it will also be deleted.')"><i class="fa-solid fa-trash"></i> Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="alert alert-secondary">No categories found. <a href="add-category.php">Create one</a>.</div>
<?php endif; ?>

<hr>

<h4 class="fw-bold mb-3" id="products-table"><i class="fa-solid fa-cubes"></i> All Products</h4>
<?php
$products = $pdo->query("
    SELECT p.*, c.name AS category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    ORDER BY p.created_at DESC
")->fetchAll();

// Fetch all product sizes in one query
$all_sizes = $pdo->query("SELECT product_id, size, quantity FROM product_sizes ORDER BY id ASC")->fetchAll();
$sizes_by_product = [];
foreach ($all_sizes as $s) {
    $sizes_by_product[$s['product_id']][] = $s;
}
?>
<?php if (count($products) > 0): ?>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Image</th>
                    <th>Title</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Category</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $prod): ?>
                    <?php
                    $p_sizes = $sizes_by_product[$prod['id']] ?? [];
                    ?>
                    <tr>
                        <td><?= $prod['id'] ?></td>
                        <td><img src="../uploads/<?= htmlspecialchars($prod['image']) ?>" alt="<?= htmlspecialchars($prod['title']) ?>" style="width:60px;height:60px;object-fit:cover;" class="rounded" onerror="this.src='https://placehold.co/60x60/e2e8f0/64748b?text=N/A'"></td>
                        <td>
                            <?= htmlspecialchars($prod['title']) ?>
                            <?php if ($prod['hot_deal']): ?>
                                <span class="badge bg-danger ms-1"><i class="fa-solid fa-fire"></i> Hot</span>
                            <?php endif; ?>
                        </td>
                        <td>$<?= number_format($prod['price'], 2) ?></td>
                        <td>
                            <?php if (!empty($p_sizes)): ?>
                                <?php foreach ($p_sizes as $ps): ?>
                                    <span class="badge bg-<?= $ps['quantity'] > 0 ? 'success' : 'danger' ?> me-1">
                                        <?= htmlspecialchars($ps['size']) ?>: <?= (int)$ps['quantity'] ?>
                                    </span>
                                <?php endforeach; ?>
                            <?php elseif ($prod['quantity'] > 0): ?>
                                <span class="badge bg-success"><?= (int)$prod['quantity'] ?> in stock</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Out of stock</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($prod['category_name']) ?></span></td>
                        <td><?= date('M j, Y', strtotime($prod['created_at'])) ?></td>
                        <td>
                            <a href="edit-product.php?id=<?= $prod['id'] ?>" class="btn btn-sm btn-warning"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                            <a href="delete-product.php?id=<?= $prod['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?')"><i class="fa-solid fa-trash"></i> Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="alert alert-secondary">No products found. <a href="add-product.php">Upload one</a>.</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
