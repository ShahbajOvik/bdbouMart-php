<?php
require_once 'config.php';
require_once 'config/db.php';

$page_title = SITE_NAME . ' - Home';

// Hide banner and category pills when filtering by category
$hide_banner = isset($_GET['category']) && $_GET['category'] > 0;

// Load categories
$cat_stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
$db_categories = $cat_stmt->fetchAll();
$categories = [];
foreach ($db_categories as $cat) {
    $categories[$cat['id']] = $cat['name'];
}

// Handle category filter
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;

if ($category_id > 0) {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.category_id = :cat_id
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([':cat_id' => $category_id]);
} else {
    $stmt = $pdo->query("
        SELECT p.*, c.name AS category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        ORDER BY p.created_at DESC
    ");
}
$products = $stmt->fetchAll();

// Get category name for heading
$current_cat_name = 'All Products';
if ($category_id > 0 && isset($categories[$category_id])) {
    $current_cat_name = $categories[$category_id];
}

require_once 'partials/header.php';
?>

<?php
$hot_deal_stmt = $pdo->query("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.hot_deal = 1 ORDER BY p.created_at DESC LIMIT 12");
$hot_deals = $hot_deal_stmt->fetchAll();
?>

<?php if (count($hot_deals) > 0): ?>
<section>
    <div class="hot-deals">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="hot-deals-inner-wrapper">
                        <div class="row mb-3">
                            <div class="col-md-6 col-6">
                                <div class="hot-deals-gif">
                                    <img src="https://chinafashionbd.com/frontEnd/images/hot-deal-logo.gif" alt="Hot Deals">
                                </div>
                            </div>
                            <div class="col-md-6 col-6">
                                <div class="all-hot-deals-btn text-end mt-2">
                                    <a href="hot-deals.php">সকল হট ডিল <i class="fa fa-angle-right"></i></a>
                                </div>
                            </div>
                        </div>
                        <div class="row g-3">
                            <?php foreach ($hot_deals as $deal): ?>
                                <div class="col-6 col-md-3 col-lg-2">
                                    <div class="main-product-inner-wrapper text-center h-100">
                                        <a href="product.php?id=<?= $deal['id'] ?>">
                                            <img src="uploads/<?= htmlspecialchars($deal['image']) ?>"
                                                 alt="<?= htmlspecialchars($deal['title']) ?>"
                                                 class="img-fluid"
                                                 style="height:146px;width:100%;object-fit:cover;"
                                                 onerror="this.src='https://placehold.co/146x146/e2e8f0/64748b?text=No+Image'">
                                        </a>
                                        <div class="p-2">
                                            <small class="text-muted"><?= htmlspecialchars($deal['category_name']) ?></small>
                                            <p class="fw-bold mb-0" style="color:#fca204;font-size:1.1rem;">$<?= number_format($deal['price'], 2) ?></p>
                                            <p class="mb-0 prod_name">
                                                <a href="product.php?id=<?= $deal['id'] ?>" class="text-decoration-none text-dark"><?= htmlspecialchars($deal['title']) ?></a>
                                            </p>
                                            <?php if ((int)$deal['quantity'] > 0): ?>
                                                <form action="checkout.php" method="post">
                                                    <input type="hidden" name="add_to_cart" value="<?= $deal['id'] ?>">
                                                    <button type="submit" class="btn btn-sm w-100 mt-2 order_now_btn"><i class="fa-solid fa-cart-plus"></i> Order Now</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="badge bg-danger w-100 mt-2 p-2">Out of Stock</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<section>
    <div class="main-products-section">
        <div class="container">
            <div class="row mb-3">
                <div class="col-12 d-flex justify-content-between align-items-center">
                    <h4 class="fw-bold mb-0"><i class="fa-solid fa-box"></i> <?= htmlspecialchars($current_cat_name) ?></h4>
                    <span class="text-muted small"><?= count($products) ?> product(s)</span>
                </div>
            </div>
            <div class="row g-3">
                <?php if (count($products) > 0): ?>
                    <?php foreach ($products as $product): ?>
                        <div class="col-6 col-md-3 col-lg-2">
                            <div class="main-product-inner-wrapper text-center h-100">
                                <a href="#">
                                    <img src="uploads/<?= htmlspecialchars($product['image']) ?>"
                                         alt="<?= htmlspecialchars($product['title']) ?>"
                                         class="img-fluid"
                                         style="height:146px;width:100%;object-fit:cover;"
                                         onerror="this.src='https://placehold.co/146x146/e2e8f0/64748b?text=No+Image'">
                                </a>
                                <div class="p-2">
                                    <small class="text-muted"><?= htmlspecialchars($product['category_name']) ?></small>
                                    <p class="fw-bold mb-0" style="color:#fca204;font-size:1.1rem;">$<?= number_format($product['price'], 2) ?></p>
                                    <p class="mb-0 prod_name">
                                        <a href="#" class="text-decoration-none text-dark"><?= htmlspecialchars($product['title']) ?></a>
                                    </p>
                                    <?php if ((int)$product['quantity'] > 0): ?>
                                        <form action="checkout.php" method="post">
                                            <input type="hidden" name="add_to_cart" value="<?= $product['id'] ?>">
                                            <button type="submit" class="btn btn-sm w-100 mt-2 order_now_btn"><i class="fa-solid fa-cart-plus"></i> Order Now</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="badge bg-danger w-100 mt-2 p-2">Out of Stock</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="fa-solid fa-box-open fa-3x text-muted mb-3"></i>
                        <p class="text-muted fs-5">No products found in this category.</p>
                        <a href="index.php" class="btn btn-outline-primary">View All Products</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once 'partials/footer.php'; ?>
