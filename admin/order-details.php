<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($order_id <= 0) {
    header('Location: orders.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = :id");
$stmt->execute([':id' => $order_id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Handle size update
$flash_message = $_SESSION['flash_message'] ?? '';
$flash_error   = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_message'], $_SESSION['flash_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_item_size'])) {
    $item_id   = (int)$_POST['item_id'];
    $new_size  = trim($_POST['size'] ?? '');

    // Get current item info
    $i_stmt = $pdo->prepare("SELECT * FROM order_items WHERE id = :id AND order_id = :oid");
    $i_stmt->execute([':id' => $item_id, ':oid' => $order_id]);
    $item_row = $i_stmt->fetch();

    if ($item_row) {
        $pid      = $item_row['product_id'];
        $old_size = $item_row['size'] ?? '';
        $qty      = $item_row['quantity'];

        try {
            $pdo->beginTransaction();

            // Restore stock to old size
            if ($old_size !== '') {
                $restore = $pdo->prepare("UPDATE product_sizes SET quantity = quantity + :qty WHERE product_id = :pid AND size = :size");
                $restore->execute([':qty' => $qty, ':pid' => $pid, ':size' => $old_size]);
            } else {
                $restore = $pdo->prepare("UPDATE products SET quantity = quantity + :qty WHERE id = :id");
                $restore->execute([':qty' => $qty, ':id' => $pid]);
            }

            // Deduct from new size
            if ($new_size !== '') {
                $deduct = $pdo->prepare("UPDATE product_sizes SET quantity = quantity - :qty WHERE product_id = :pid AND size = :size AND quantity >= :qty2");
                $deduct->execute([':qty' => $qty, ':pid' => $pid, ':size' => $new_size, ':qty2' => $qty]);
                if ($deduct->rowCount() === 0) {
                    throw new Exception('Insufficient stock for size "' . htmlspecialchars($new_size) . '".');
                }
            }

            // Sync total product quantity (recalculate from product_sizes)
            $sync = $pdo->prepare("UPDATE products p SET p.quantity = (SELECT COALESCE(SUM(ps.quantity), 0) FROM product_sizes ps WHERE ps.product_id = p.id) WHERE p.id = :id");
            $sync->execute([':id' => $pid]);

            // Update order item size
            $upd = $pdo->prepare("UPDATE order_items SET size = :size WHERE id = :id");
            $upd->execute([':size' => $new_size ?: null, ':id' => $item_id]);

            $pdo->commit();
            $_SESSION['flash_message'] = 'Item size updated from "' . htmlspecialchars($old_size ?: 'none') . '" to "' . htmlspecialchars($new_size ?: 'none') . '".';
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Failed to update size: ' . $e->getMessage();
        }
    } else {
        $_SESSION['flash_error'] = 'Item not found.';
    }
    header('Location: order-details.php?id=' . $order_id);
    exit;
}

$items = $pdo->prepare("SELECT * FROM order_items WHERE order_id = :id");
$items->execute([':id' => $order_id]);
$items = $items->fetchAll();

// Fetch available sizes for all products in this order
$product_ids = array_unique(array_column($items, 'product_id'));
$all_sizes = [];
if (!empty($product_ids)) {
    $ph = implode(',', array_fill(0, count($product_ids), '?'));
    $sz = $pdo->prepare("SELECT product_id, size, quantity FROM product_sizes WHERE product_id IN ($ph) ORDER BY id ASC");
    $sz->execute(array_values($product_ids));
    foreach ($sz->fetchAll() as $s) {
        $all_sizes[$s['product_id']][] = $s;
    }
}

$page_title = 'Order #' . $order_id;

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold"><i class="fa-solid fa-receipt"></i> Order #<?= $order_id ?></h3>
    <div>
        <a href="orders.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> Back to Orders</a>
        <a href="orders.php?delete=<?= $order_id ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this order?')"><i class="fa-solid fa-trash"></i> Delete</a>
    </div>
</div>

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

<div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card h-100">
            <div class="card-header text-white" style="background:#131522;">
                <h5 class="mb-0"><i class="fa-solid fa-user me-1"></i> Customer Information</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="fw-bold" style="width:120px;">Name:</td>
                        <td><?= htmlspecialchars($order['customer_name']) ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Email:</td>
                        <td><?= htmlspecialchars($order['customer_email'] ?: 'N/A') ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Phone:</td>
                        <td><?= htmlspecialchars($order['customer_phone']) ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Address:</td>
                        <td><?= nl2br(htmlspecialchars($order['customer_address'])) ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold">City:</td>
                        <td><?= htmlspecialchars($order['customer_city']) ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="card h-100">
            <div class="card-header text-white" style="background:#c9151b;">
                <h5 class="mb-0"><i class="fa-solid fa-info-circle me-1"></i> Order Information</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="fw-bold" style="width:120px;">Order ID:</td>
                        <td>#<?= $order['id'] ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Status:</td>
                        <td>
                            <?php
                            $badge_class = 'bg-secondary';
                            switch ($order['order_status']) {
                                case 'pending':    $badge_class = 'bg-warning text-dark'; break;
                                case 'confirmed':  $badge_class = 'bg-info text-dark'; break;
                                case 'shipped':    $badge_class = 'bg-primary'; break;
                                case 'delivered':  $badge_class = 'bg-success'; break;
                                case 'cancelled':  $badge_class = 'bg-danger'; break;
                            }
                            ?>
                            <span class="badge <?= $badge_class ?>"><?= ucfirst($order['order_status']) ?></span>
                        </td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Shipping:</td>
                        <td><?= ucfirst($order['shipping_method']) ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Total:</td>
                        <td class="fw-bold" style="color:#c9151b;font-size:1.2rem;">$<?= number_format($order['total_amount'], 2) ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Date:</td>
                        <td><?= date('F j, Y h:i A', strtotime($order['created_at'])) ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Order Items -->
<div class="card">
    <div class="card-header text-white" style="background:#131522;">
        <h5 class="mb-0"><i class="fa-solid fa-box me-1"></i> Order Items (<?= count($items) ?>)</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th style="width:60px;">Image</th>
                        <th>Product</th>
                        <th style="width:60px;">Size</th>
                        <th style="width:100px;">Price</th>
                        <th style="width:80px;">Qty</th>
                        <th style="width:100px;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $prod_sizes = $all_sizes[$item['product_id']] ?? [];
                        ?>
                        <tr>
                            <td>
                                <?php
                                $prod_stmt = $pdo->prepare("SELECT image FROM products WHERE id = :id");
                                $prod_stmt->execute([':id' => $item['product_id']]);
                                $prod_img = $prod_stmt->fetchColumn();
                                ?>
                                <img src="../uploads/<?= htmlspecialchars($prod_img ?: 'placeholder.jpg') ?>"
                                     alt="<?= htmlspecialchars($item['product_title']) ?>"
                                     style="width:50px;height:50px;object-fit:cover;"
                                     onerror="this.src='https://placehold.co/50x50/e2e8f0/64748b?text=N/A'">
                            </td>
                            <td><strong><?= htmlspecialchars($item['product_title']) ?></strong></td>
                            <td>
                                <?php if (!empty($prod_sizes)): ?>
                                    <form method="post" action="order-details.php?id=<?= $order_id ?>" class="d-flex align-items-center gap-1">
                                        <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                        <select name="size" class="form-select form-select-sm" style="width:auto;">
                                            <option value="">-- Select --</option>
                                            <?php foreach ($prod_sizes as $ps): ?>
                                                <option value="<?= htmlspecialchars($ps['size']) ?>"
                                                    <?= $ps['quantity'] <= 0 ? 'disabled' : '' ?>
                                                    <?= $item['size'] === $ps['size'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($ps['size']) ?> (<?= (int)$ps['quantity'] ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" name="update_item_size" class="btn btn-sm btn-outline-primary" title="Update Size"><i class="fa-solid fa-check"></i></button>
                                    </form>
                                <?php else: ?>
                                    <?= $item['size'] ? '<span class="badge bg-secondary">' . htmlspecialchars($item['size']) . '</span>' : '<span class="text-muted">-</span>' ?>
                                <?php endif; ?>
                            </td>
                            <td>$<?= number_format($item['product_price'], 2) ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td class="fw-bold">$<?= number_format($item['subtotal'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-active">
                        <td colspan="5" class="text-end fw-bold">Total:</td>
                        <td class="fw-bold" style="color:#c9151b;font-size:1.1rem;">$<?= number_format($order['total_amount'], 2) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
