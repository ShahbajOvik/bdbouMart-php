<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$page_title = 'Manage Orders';

$flash_message = $_SESSION['flash_message'] ?? '';
$flash_error   = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_message'], $_SESSION['flash_error']);

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['order_status'] ?? '';
    $allowed = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];
    if ($order_id > 0 && in_array($new_status, $allowed)) {
        // Get current status
        $stmt = $pdo->prepare("SELECT order_status FROM orders WHERE id = :id");
        $stmt->execute([':id' => $order_id]);
        $old_status = $stmt->fetchColumn();

        $stmt = $pdo->prepare("UPDATE orders SET order_status = :status WHERE id = :id");
        $stmt->execute([':status' => $new_status, ':id' => $order_id]);
        $_SESSION['flash_message'] = 'Order #' . $order_id . ' status updated to ' . ucfirst($new_status) . '.';

        // Restore stock if order is cancelled
        if ($new_status === 'cancelled' && $old_status !== 'cancelled') {
            $items = $pdo->prepare("SELECT product_id, size, quantity FROM order_items WHERE order_id = :id");
            $items->execute([':id' => $order_id]);
            $restore_prod = $pdo->prepare("UPDATE products SET quantity = quantity + :qty WHERE id = :id");
            $restore_size = $pdo->prepare("UPDATE product_sizes SET quantity = quantity + :qty WHERE product_id = :pid AND size = :size");
            foreach ($items as $item) {
                $restore_prod->execute([':qty' => $item['quantity'], ':id' => $item['product_id']]);
                if ($item['size']) {
                    $restore_size->execute([':qty' => $item['quantity'], ':pid' => $item['product_id'], ':size' => $item['size']]);
                }
            }
        }
    } else {
        $_SESSION['flash_error'] = 'Invalid status update.';
    }
    header('Location: orders.php');
    exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $order_id = (int)$_GET['delete'];
    // Restore stock before deleting
    $items = $pdo->prepare("SELECT product_id, size, quantity FROM order_items WHERE order_id = :id");
    $items->execute([':id' => $order_id]);
    $restore_prod = $pdo->prepare("UPDATE products SET quantity = quantity + :qty WHERE id = :id");
    $restore_size = $pdo->prepare("UPDATE product_sizes SET quantity = quantity + :qty WHERE product_id = :pid AND size = :size");
    foreach ($items as $item) {
        $restore_prod->execute([':qty' => $item['quantity'], ':id' => $item['product_id']]);
        if ($item['size']) {
            $restore_size->execute([':qty' => $item['quantity'], ':pid' => $item['product_id'], ':size' => $item['size']]);
        }
    }

    $stmt = $pdo->prepare("DELETE FROM orders WHERE id = :id");
    $stmt->execute([':id' => $order_id]);
    $_SESSION['flash_message'] = 'Order #' . $order_id . ' deleted and stock restored.';
    header('Location: orders.php');
    exit;
}

// Filter by status
$status_filter = $_GET['status'] ?? '';
$where = '';
$params = [];
if ($status_filter !== '' && in_array($status_filter, ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'])) {
    $where = 'WHERE order_status = :status';
    $params[':status'] = $status_filter;
}

$orders = $pdo->prepare("SELECT * FROM orders $where ORDER BY created_at DESC");
$orders->execute($params);
$orders = $orders->fetchAll();

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold"><i class="fa-solid fa-truck"></i> Manage Orders</h3>
    <a href="dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> Dashboard</a>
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

<!-- Status Filter -->
<div class="mb-3">
    <div class="btn-group btn-group-sm">
        <a href="orders.php" class="btn btn-outline-secondary <?= $status_filter === '' ? 'active' : '' ?>">All</a>
        <?php foreach (['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'] as $st): ?>
            <a href="orders.php?status=<?= $st ?>" class="btn btn-outline-secondary <?= $status_filter === $st ? 'active' : '' ?>"><?= ucfirst($st) ?></a>
        <?php endforeach; ?>
    </div>
    <span class="ms-2 text-muted small"><?= count($orders) ?> order(s)</span>
</div>

<?php if (count($orders) > 0): ?>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th>City</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <?php
                    $item_count = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE order_id = :id");
                    $item_count->execute([':id' => $order['id']]);
                    $item_count = $item_count->fetchColumn();
                    ?>
                    <tr>
                        <td><?= $order['id'] ?></td>
                        <td><strong><?= htmlspecialchars($order['customer_name']) ?></strong></td>
                        <td><?= htmlspecialchars($order['customer_phone']) ?></td>
                        <td><?= htmlspecialchars($order['customer_city']) ?></td>
                        <td><?= $item_count ?></td>
                        <td><strong>$<?= number_format($order['total_amount'], 2) ?></strong></td>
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
                        <td><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
                        <td>
                            <a href="order-details.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-info"><i class="fa-solid fa-eye"></i> View</a>
                            <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#statusModal<?= $order['id'] ?>"><i class="fa-solid fa-pen"></i> Status</button>
                            <a href="orders.php?delete=<?= $order['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete order #<?= $order['id'] ?>?')"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>

                    <!-- Status Update Modal -->
                    <div class="modal fade" id="statusModal<?= $order['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="post" action="orders.php">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Update Order #<?= $order['id'] ?> Status</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                        <div class="mb-3">
                                            <label class="form-label">Current Status: <strong><?= ucfirst($order['order_status']) ?></strong></label>
                                            <select name="order_status" class="form-select">
                                                <option value="pending" <?= $order['order_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="confirmed" <?= $order['order_status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                                <option value="shipped" <?= $order['order_status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                                <option value="delivered" <?= $order['order_status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                                <option value="cancelled" <?= $order['order_status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        <button type="submit" name="update_status" class="btn btn-primary"><i class="fa-solid fa-check me-1"></i> Update</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="alert alert-secondary text-center py-4">
        <i class="fa-solid fa-truck fa-3x text-muted mb-3"></i>
        <p class="mb-0">No orders found.</p>
        <?php if ($status_filter !== ''): ?>
            <a href="orders.php" class="btn btn-outline-primary btn-sm mt-2">View All Orders</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
