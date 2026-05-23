<?php
require_once 'config.php';
require_once 'config/db.php';

$page_title = SITE_NAME . ' - Hot Deals';

$hide_banner = true;

$page       = max(1, (int)($_GET['page'] ?? 1));
$per_page   = 20;
$offset     = ($page - 1) * $per_page;

$count_stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE hot_deal = 1");
$total_products = $count_stmt->fetchColumn();
$total_pages    = max(1, ceil($total_products / $per_page));

$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.hot_deal = 1
    ORDER BY p.created_at DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

require_once 'partials/header.php';
?>

<section>
    <div class="main-products-section">
        <div class="container">
            <div class="row mb-4">
                <div class="col-12">
                    <h4 class="fw-bold mb-1">
                        <i class="fa-solid fa-fire text-danger"></i> হট ডিল
                    </h4>
                    <small class="text-muted"><?= $total_products ?> product(s) found</small>
                </div>
            </div>

            <?php if (count($products) > 0): ?>
                <div class="row g-3">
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
                </div>

                <?php if ($total_pages > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?page=<?= $page - 1 ?>"><i class="fa-solid fa-chevron-left"></i> Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?page=<?= $page + 1 ?>">Next <i class="fa-solid fa-chevron-right"></i></a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>

            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fa-solid fa-box-open fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">No hot deals available right now.</h5>
                    <a href="index.php" class="btn btn-outline-primary"><i class="fa-solid fa-arrow-left"></i> Back to Home</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once 'partials/footer.php'; ?>
