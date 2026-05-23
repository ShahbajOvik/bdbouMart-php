<?php
require_once 'config.php';
require_once 'config/db.php';

$page_title = SITE_NAME . ' - Search';

// Always hide home page banner on search page
$hide_banner = true;

// Get parameters
$query      = trim($_GET['query'] ?? '');
$category   = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$sort       = $_GET['sort'] ?? 'latest';
$page       = max(1, (int)($_GET['page'] ?? 1));
$per_page   = 12;
$offset     = ($page - 1) * $per_page;

// Build WHERE conditions using prepared statements
$conditions = [];
$params     = [];

if ($query !== '') {
    $conditions[] = "(p.title LIKE :q OR p.description LIKE :q2 OR c.name LIKE :q3)";
    $like_q = '%' . $query . '%';
    $params[':q']  = $like_q;
    $params[':q2'] = $like_q;
    $params[':q3'] = $like_q;
}

if ($category > 0) {
    $conditions[] = "p.category_id = :cat";
    $params[':cat'] = $category;
}

$where = '';
if (count($conditions) > 0) {
    $where = 'WHERE ' . implode(' AND ', $conditions);
}

// Sorting
$order_by = 'p.created_at DESC';
switch ($sort) {
    case 'price_asc':
        $order_by = 'p.price ASC';
        break;
    case 'price_desc':
        $order_by = 'p.price DESC';
        break;
    case 'latest':
    default:
        $order_by = 'p.created_at DESC';
        break;
}

// Count total matching products
$count_sql = "SELECT COUNT(*) FROM products p JOIN categories c ON p.category_id = c.id $where";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_products = $count_stmt->fetchColumn();
$total_pages    = max(1, ceil($total_products / $per_page));

// Fetch products for current page
$data_sql = "
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    $where
    ORDER BY $order_by
    LIMIT $per_page OFFSET $offset
";
$data_stmt = $pdo->prepare($data_sql);
$data_stmt->execute($params);
$products = $data_stmt->fetchAll();

// Load categories for nav
$cat_stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
$db_categories = $cat_stmt->fetchAll();
$categories = [];
foreach ($db_categories as $cat) {
    $categories[$cat['id']] = $cat['name'];
}

$current_cat_name = 'All';
if ($category > 0 && isset($categories[$category])) {
    $current_cat_name = $categories[$category];
}

require_once 'partials/header.php';
?>

<section>
    <div class="main-products-section">
        <div class="container">
            <!-- Search Header -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h4 class="fw-bold mb-1">
                                <i class="fa-solid fa-search"></i>
                                <?php if ($query !== ''): ?>
                                    Results for: "<?= htmlspecialchars($query) ?>"
                                <?php elseif ($category > 0): ?>
                                    Category: <?= htmlspecialchars($current_cat_name) ?>
                                <?php else: ?>
                                    All Products
                                <?php endif; ?>
                            </h4>
                            <small class="text-muted"><?= $total_products ?> product(s) found</small>
                        </div>

                        <!-- Sorting Dropdown -->
                        <div class="d-flex align-items-center gap-2">
                            <label class="small text-muted mb-0 d-none d-md-inline">Sort by:</label>
                            <select class="form-select form-select-sm" style="width:auto;" onchange="window.location='search.php?<?= http_build_query(array_merge($_GET, ['sort' => '', 'page' => 1])) ?>&sort='+this.value">
                                <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Latest</option>
                                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                            </select>
                        </div>
                    </div>

                    <!-- Active Filters -->
                    <div class="mt-2">
                        <?php if ($category > 0): ?>
                            <span class="badge bg-primary me-1">
                                <i class="fa-solid fa-tag"></i> <?= htmlspecialchars($current_cat_name) ?>
                                <a href="search.php?<?= http_build_query(array_merge($_GET, ['category' => '', 'page' => 1])) ?>" class="text-white ms-1 text-decoration-none">&times;</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($query !== ''): ?>
                            <span class="badge bg-secondary me-1">
                                <i class="fa-solid fa-search"></i> "<?= htmlspecialchars($query) ?>"
                                <a href="search.php?<?= http_build_query(array_merge($_GET, ['query' => '', 'page' => 1])) ?>" class="text-white ms-1 text-decoration-none">&times;</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($total_products > 0): ?>
                            <span class="badge bg-info">Page <?= $page ?> of <?= $total_pages ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Products Grid -->
            <?php if (count($products) > 0): ?>
                <div class="row g-3">
                    <?php foreach ($products as $product): ?>
                        <div class="col-6 col-md-4 col-lg-3">
                            <div class="card product-card h-100 border-0 shadow-sm">
                                <div class="product-img-wrapper" style="height:200px;overflow:hidden;">
                                    <img src="uploads/<?= htmlspecialchars($product['image']) ?>"
                                         class="card-img-top h-100 w-100"
                                         style="object-fit:cover;"
                                         alt="<?= htmlspecialchars($product['title']) ?>"
                                         onerror="this.src='https://placehold.co/400x300/e2e8f0/64748b?text=No+Image'">
                                </div>
                                <div class="card-body d-flex flex-column p-3">
                                    <span class="badge bg-secondary mb-2 align-self-start"><?= htmlspecialchars($product['category_name']) ?></span>
                                    <h6 class="card-title fw-bold mb-1"><?= htmlspecialchars($product['title']) ?></h6>
                                    <p class="card-text small text-muted flex-grow-1"><?= htmlspecialchars(substr($product['description'], 0, 80)) ?>...</p>
                                    <div class="d-flex justify-content-between align-items-center mt-auto">
                                        <span class="fs-5 fw-bold" style="color:#fca204;">$<?= number_format($product['price'], 2) ?></span>
                                        <?php if ((int)$product['quantity'] > 0): ?>
                                            <form action="checkout.php" method="post" class="mb-0">
                                                <input type="hidden" name="add_to_cart" value="<?= $product['id'] ?>">
                                                <button class="btn btn-sm order_now_btn"><i class="fa-solid fa-cart-plus"></i></button>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Out of Stock</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>"><i class="fa-solid fa-chevron-left"></i> Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Next <i class="fa-solid fa-chevron-right"></i></a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>

            <?php else: ?>
                <!-- No Results -->
                <div class="text-center py-5">
                    <i class="fa-solid fa-box-open fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">No products found</h5>
                    <p class="text-muted mb-3">
                        <?php if ($query !== ''): ?>
                            No results for "<?= htmlspecialchars($query) ?>". Try different keywords.
                        <?php elseif ($category > 0): ?>
                            No products in this category yet.
                        <?php else: ?>
                            No products available.
                        <?php endif; ?>
                    </p>
                    <a href="index.php" class="btn btn-outline-primary"><i class="fa-solid fa-arrow-left"></i> Back to Home</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once 'partials/footer.php'; ?>
