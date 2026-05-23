<?php
session_start();
require_once 'config.php';
require_once 'config/db.php';

$page_title = SITE_NAME . ' - Checkout';

$hide_banner = true;

$message = '';
$error   = $_SESSION['checkout_error'] ?? '';
unset($_SESSION['checkout_error']);

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $pid = (int)$_POST['add_to_cart'];
    if ($pid > 0) {
        $stmt = $pdo->prepare("SELECT id, title, price, image, quantity FROM products WHERE id = :id");
        $stmt->execute([':id' => $pid]);
        $product = $stmt->fetch();

        if ($product) {
            $available = (int)$product['quantity'];
            if ($available <= 0) {
                $error = 'Sorry, "' . htmlspecialchars($product['title']) . '" is out of stock.';
                $_SESSION['checkout_error'] = $error;
                header('Location: checkout.php');
                exit;
            }

            $current_qty = isset($_SESSION['cart'][$pid]) ? $_SESSION['cart'][$pid]['quantity'] : 0;
            $desired_qty = $current_qty + 1;

            if ($desired_qty > $available) {
                $error = 'Sorry, only ' . $available . ' unit(s) of "' . htmlspecialchars($product['title']) . '" are available.';
                $_SESSION['checkout_error'] = $error;
                header('Location: checkout.php');
                exit;
            }

            if (isset($_SESSION['cart'][$pid])) {
                $_SESSION['cart'][$pid]['quantity'] = $desired_qty;
            } else {
                $_SESSION['cart'][$pid] = [
                    'product_id'   => $product['id'],
                    'size'         => '',
                    'title'        => $product['title'],
                    'price'        => $product['price'],
                    'image'        => $product['image'],
                    'quantity'     => 1
                ];
            }
        }
    }
    header('Location: checkout.php');
    exit;
}

// Update cart quantities
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['qty'] as $pid => $qty) {
        $pid = (int)$pid;
        $qty = max(1, (int)$qty);
        if (isset($_SESSION['cart'][$pid])) {
            $item = $_SESSION['cart'][$pid];
            $available = getSizeStock($pdo, $pid, $item['size']);
            if ($qty > $available) {
                $qty = $available;
            }
            $_SESSION['cart'][$pid]['quantity'] = $qty;
        }
    }
    // Remove items where quantity became 0 due to stock shortage
    $_SESSION['cart'] = array_filter($_SESSION['cart'], function($item) {
        return $item['quantity'] > 0;
    });
    header('Location: checkout.php');
    exit;
}

// Remove from cart
if (isset($_GET['remove'])) {
    $pid = (int)$_GET['remove'];
    unset($_SESSION['cart'][$pid]);
    header('Location: checkout.php');
    exit;
}

// Fetch product sizes for all cart items (used in both info form and order summary)
$cart_pids = array_keys($_SESSION['cart']);
$all_sizes = [];
if (!empty($cart_pids)) {
    $ph = implode(',', array_fill(0, count($cart_pids), '?'));
    $sz = $pdo->prepare("SELECT product_id, size, quantity FROM product_sizes WHERE product_id IN ($ph) ORDER BY id ASC");
    $sz->execute($cart_pids);
    foreach ($sz->fetchAll() as $s) {
        $all_sizes[$s['product_id']][] = $s;
    }
}

// Helper: get available stock for a product+size
function getSizeStock($pdo, $product_id, $size) {
    if ($size !== '') {
        $stmt = $pdo->prepare("SELECT quantity FROM product_sizes WHERE product_id = :pid AND size = :size");
        $stmt->execute([':pid' => $product_id, ':size' => $size]);
        $qty = $stmt->fetchColumn();
        if ($qty !== false) return (int)$qty;
    }
    $stmt = $pdo->prepare("SELECT quantity FROM products WHERE id = :id");
    $stmt->execute([':id' => $product_id]);
    return (int)$stmt->fetchColumn();
}

// Place order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $customer_name    = trim($_POST['customer_name'] ?? '');
    $customer_email   = trim($_POST['customer_email'] ?? '');
    $customer_phone   = trim($_POST['customer_phone'] ?? '');
    $customer_address = trim($_POST['customer_address'] ?? '');
    $customer_city    = trim($_POST['customer_city'] ?? '');
    $shipping_method  = $_POST['shipping_method'] ?? 'standard';

    $errors = [];
    if ($customer_name === '')  $errors[] = 'Name is required.';
    if ($customer_phone === '') $errors[] = 'Phone is required.';
    if (count($_SESSION['cart']) === 0) $errors[] = 'Cart is empty.';

    // Apply size selections from the order form (totally optional)
    $item_sizes = $_POST['item_size'] ?? [];
    foreach ($item_sizes as $pid => $size) {
        $pid = (int)$pid;
        $size = trim($size);
        if (isset($_SESSION['cart'][$pid])) {
            $_SESSION['cart'][$pid]['size'] = $size;
        }
    }

    if (count($errors) === 0) {
        try {
            $pdo->beginTransaction();

            $update_product = $pdo->prepare("UPDATE products SET quantity = quantity - :qty WHERE id = :id AND quantity >= :qty2");
            $update_size    = $pdo->prepare("UPDATE product_sizes SET quantity = quantity - :qty WHERE product_id = :pid AND size = :size AND quantity >= :qty2");
            $update_product_after_size = $pdo->prepare("UPDATE products SET quantity = GREATEST(0, quantity - :qty) WHERE id = :id");
            $check_size     = $pdo->prepare("SELECT quantity FROM product_sizes WHERE product_id = :pid AND size = :size FOR UPDATE");
            $check_product  = $pdo->prepare("SELECT quantity FROM products WHERE id = :id FOR UPDATE");

            foreach ($_SESSION['cart'] as $pid => $item) {
                $size = $item['size'];
                $qty  = $item['quantity'];

                if ($size !== '') {
                    $check_size->execute([':pid' => $pid, ':size' => $size]);
                    $available = (int)$check_size->fetchColumn();
                    if ($qty > $available) {
                        throw new Exception('Insufficient stock for "' . htmlspecialchars($item['title']) . ' (Size: ' . htmlspecialchars($size) . ')". Only ' . $available . ' unit(s) available.');
                    }
                    $update_size->execute([':qty' => $qty, ':pid' => $pid, ':size' => $size, ':qty2' => $qty]);
                    if ($update_size->rowCount() === 0) {
                        throw new Exception('Failed to deduct stock for "' . htmlspecialchars($item['title']) . ' (Size: ' . htmlspecialchars($size) . ')".');
                    }
                    // Also sync the total product quantity
                    $update_product_after_size->execute([':qty' => $qty, ':id' => $pid]);
                } else {
                    $check_product->execute([':id' => $pid]);
                    $available = (int)$check_product->fetchColumn();
                    if ($qty > $available) {
                        throw new Exception('Insufficient stock for "' . htmlspecialchars($item['title']) . '". Only ' . $available . ' unit(s) available.');
                    }
                    $update_product->execute([':qty' => $qty, ':id' => $pid, ':qty2' => $qty]);
                    if ($update_product->rowCount() === 0) {
                        throw new Exception('Failed to deduct stock for "' . htmlspecialchars($item['title']) . '".');
                    }
                }
            }

            $total = 0;
            foreach ($_SESSION['cart'] as $item) {
                $total += $item['price'] * $item['quantity'];
            }

            $stmt = $pdo->prepare("
                INSERT INTO orders (customer_name, customer_email, customer_phone, customer_address, customer_city, shipping_method, total_amount)
                VALUES (:name, :email, :phone, :address, :city, :shipping, :total)
            ");
            $stmt->execute([
                ':name'     => $customer_name,
                ':email'    => $customer_email,
                ':phone'    => $customer_phone,
                ':address'  => $customer_address,
                ':city'     => $customer_city,
                ':shipping' => $shipping_method,
                ':total'    => $total
            ]);
            $order_id = $pdo->lastInsertId();

            $item_stmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, size, product_title, product_price, quantity, subtotal)
                VALUES (:order_id, :product_id, :size, :title, :price, :qty, :subtotal)
            ");
            foreach ($_SESSION['cart'] as $item) {
                $subtotal = $item['price'] * $item['quantity'];
                $item_stmt->execute([
                    ':order_id'   => $order_id,
                    ':product_id' => $item['product_id'],
                    ':size'       => $item['size'] ?: null,
                    ':title'      => $item['title'],
                    ':price'      => $item['price'],
                    ':qty'        => $item['quantity'],
                    ':subtotal'   => $subtotal
                ]);
            }

            $pdo->commit();

            // Clear cart
            $_SESSION['cart'] = [];

            header('Location: checkout.php?success=' . $order_id);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Order failed: ' . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

require_once 'partials/header.php';
?>

<?php
if (isset($_GET['success'])) {
    $oid = (int)$_GET['success'];
    ?>
    <section>
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-6 text-center">
                    <i class="fa-solid fa-circle-check fa-5x text-success mb-3"></i>
                    <h3 class="fw-bold">Order Placed Successfully!</h3>
                    <p class="text-muted">Your order #<?= $oid ?> has been placed. We will contact you soon.</p>
                    <a href="index.php" class="btn btn-admin px-4"><i class="fa-solid fa-house me-1"></i> Back to Home</a>
                </div>
            </div>
        </div>
    </section>
    <?php
    require_once 'partials/footer.php';
    exit;
}
?>

<section>
    <div class="cart-section">
        <div class="container">
            <div class="row mb-4">
                <div class="col-12">
                    <h4 class="fw-bold"><i class="fa-solid fa-cart-shopping"></i> Checkout</h4>
                </div>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($message !== ''): ?>
                <div class="alert alert-success"><?= $message ?></div>
            <?php endif; ?>

            <?php if (count($_SESSION['cart']) > 0): ?>
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header text-white" style="background:#131522;">
                                <h5 class="mb-0"><i class="fa-solid fa-user me-1"></i> Customer Information</h5>
                            </div>
                            <div class="card-body checkout_form">
                                <form method="post" action="checkout.php">
                                    <div class="mb-3">
                                        <label>Full Name <span class="text-danger">*</span></label>
                                        <input type="text" name="customer_name" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label>Phone Number <span class="text-danger">*</span></label>
                                        <input type="text" name="customer_phone" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label>Address</label>
                                        <textarea name="customer_address" class="form-control" rows="3"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label>City/District</label>
                                        <select name="customer_city" class="form-control">
                                            <option value="">Select City</option>
                                            <option>Dhaka</option><option>Chittagong</option><option>Khulna</option>
                                            <option>Rajshahi</option><option>Barisal</option><option>Sylhet</option>
                                            <option>Rangpur</option><option>Mymensingh</option><option>Comilla</option>
                                            <option>Narayanganj</option><option>Gazipur</option><option>Other</option>
                                        </select>
                                    </div>

                                    <?php
                                    // Show size selector for items that have size variants
                                    $has_any_sizes = false;
                                    foreach ($_SESSION['cart'] as $pid => $item):
                                        $prod_sizes = $all_sizes[$pid] ?? [];
                                        if (!empty($prod_sizes)):
                                            $has_any_sizes = true;
                                    ?>
                                        <div class="mb-3">
                                            <label class="text-muted small">
                                                <i class="fa-solid fa-ruler"></i>
                                                Size for <strong><?= htmlspecialchars($item['title']) ?></strong>
                                                <span class="text-muted">(optional)</span>
                                            </label>
                                            <select name="item_size[<?= $pid ?>]" class="form-control">
                                                <option value="">Select Size</option>
                                                <?php foreach ($prod_sizes as $ps): ?>
                                                    <option value="<?= htmlspecialchars($ps['size']) ?>"
                                                        <?= $ps['quantity'] <= 0 ? 'disabled' : '' ?>
                                                        <?= $item['size'] === $ps['size'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($ps['size']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    <?php
                                        endif;
                                    endforeach;
                                    if ($has_any_sizes):
                                    ?>
                                        <div class="alert alert-info py-2 small">
                                            <i class="fa-solid fa-info-circle"></i> Size selection is optional. Admin can assign size after ordering.
                                        </div>
                                    <?php endif; ?>

                                    <button type="submit" name="place_order" class="btn w-100 order_now_btn py-2">
                                        <i class="fa-solid fa-check-circle me-1"></i> Place Order
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header text-white" style="background:#c9151b;">
                                <h5 class="mb-0"><i class="fa-solid fa-receipt me-1"></i> Order Summary</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-bordered mb-0 cart_table">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width:50px;">Image</th>
                                                <th>Product</th>
                                                <th style="width:80px;">Qty</th>
                                                <th style="width:80px;">Price</th>
                                                <th style="width:80px;">Total</th>
                                                <th style="width:40px;"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $grand_total = 0; ?>
                                            <?php foreach ($_SESSION['cart'] as $pid => $item): ?>
                                                <?php
                                                $subtotal = $item['price'] * $item['quantity'];
                                                $grand_total += $subtotal;
                                                ?>
                                                <tr>
                                                    <td>
                                                        <img src="uploads/<?= htmlspecialchars($item['image']) ?>"
                                                             alt="<?= htmlspecialchars($item['title']) ?>"
                                                             style="width:50px;height:50px;object-fit:cover;"
                                                             onerror="this.src='https://placehold.co/50x50/e2e8f0/64748b?text=N/A'">
                                                    </td>
                                                    <td class="align-middle">
                                                        <small class="fw-bold"><?= htmlspecialchars($item['title']) ?></small>
                                                    </td>
                                                    <td class="align-middle">
                                                        <form method="post" action="checkout.php" class="d-flex align-items-center cart_qty">
                                                            <input type="hidden" name="qty[<?= $pid ?>]" value="<?= $item['quantity'] ?>">
                                                            <button type="button" class="btn btn-sm btn-outline-secondary qty-minus" data-pid="<?= $pid ?>"><i class="fa-solid fa-minus"></i></button>
                                                            <span class="mx-2 fw-bold" id="qty_display_<?= $pid ?>"><?= $item['quantity'] ?></span>
                                                            <button type="button" class="btn btn-sm btn-outline-secondary qty-plus" data-pid="<?= $pid ?>"><i class="fa-solid fa-plus"></i></button>
                                                        </form>
                                                    </td>
                                                    <td class="align-middle">$<?= number_format($item['price'], 2) ?></td>
                                                    <td class="align-middle fw-bold">$<?= number_format($subtotal, 2) ?></td>
                                                    <td class="align-middle">
                                                        <a href="checkout.php?remove=<?= $pid ?>" class="text-danger" onclick="return confirm('Remove this item?')"><i class="fa-solid fa-trash"></i></a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="table-active">
                                                <td colspan="4" class="text-end fw-bold">Grand Total:</td>
                                                <td class="fw-bold" style="color:#c9151b;font-size:1.2rem;">$<?= number_format($grand_total, 2) ?></td>
                                                <td></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fa-solid fa-cart-empty fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Your cart is empty</h5>
                    <p class="text-muted mb-3">Add some products to your cart and come back here to checkout.</p>
                    <a href="index.php" class="btn order_now_btn px-4"><i class="fa-solid fa-arrow-left me-1"></i> Continue Shopping</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
$(document).ready(function() {
    $('.qty-plus').on('click', function() {
        var pid = $(this).data('pid');
        var span = $('#qty_display_' + pid);
        var current = parseInt(span.text());
        span.text(current + 1);
        updateCart(pid, current + 1);
    });
    $('.qty-minus').on('click', function() {
        var pid = $(this).data('pid');
        var span = $('#qty_display_' + pid);
        var current = parseInt(span.text());
        if (current > 1) {
            span.text(current - 1);
            updateCart(pid, current - 1);
        }
    });
    function updateCart(pid, qty) {
        var form = $('<form method="post" action="checkout.php"><input type="hidden" name="update_cart" value="1"><input type="hidden" name="qty[' + pid + ']" value="' + qty + '"></form>');
        $('body').append(form);
        form.submit();
    }
});
</script>

<?php require_once 'partials/footer.php'; ?>
