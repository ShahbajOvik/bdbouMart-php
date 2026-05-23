<?php
require_once 'config.php';
require_once 'config/db.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id = :id");
$stmt->execute([':id' => $product_id]);
$product = $stmt->fetch();

if (!$product) { header('Location: index.php'); exit; }

$old_price = $product['discount_percent']
    ? round($product['price'] / (1 - $product['discount_percent'] / 100))
    : 0;

require 'partials/header.php';
?>

<section>
    <div class="category_breadcrumb">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <p><a href="<?= SITE_URL ?>">Home</a> / <a href="index.php">Products</a> / <?= htmlspecialchars($product['title']) ?></p>
                </div>
            </div>
        </div>
    </div>
    <div class="products-details-section">
        <div class="container">
            <div class="row">
                <div class="col-md-5 mb-3">
                    <img src="uploads/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['title']) ?>" class="img-fluid" style="border:1px solid #ddd">
                </div>
                <div class="col-md-7">
                    <h3 class="single_prod_title"><?= htmlspecialchars($product['title']) ?></h3>
                    <?php if ($old_price > 0): ?>
                        <p class="mb-0" style="text-decoration: line-through;color: #b8b8b8;font-size:20px">৳ <?= number_format($old_price) ?></p>
                    <?php endif; ?>
                    <p class="single_prod_prices font-weight-bold" style="color: #fca204;font-size:24px">৳ <?= number_format($product['price']) ?></p>
                    <form action="<?= SITE_URL ?>/add-cart/<?= $product['id'] ?>" method="post">
                        <input type="hidden" name="_token" value="<?= CSRF_TOKEN ?>">
                        <input type="hidden" name="qty" value="1">
                        <button type="submit" name="order_now" class="btn btn-lg order_now_btn px-5">অর্ডার করুন</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require 'partials/footer.php'; ?>
