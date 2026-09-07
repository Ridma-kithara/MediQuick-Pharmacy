<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

if (!is_logged_in()) {
    redirect("login.php");
}

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = (int)$_SESSION['user_id'];

// Admin/staff can view any customer only own
if (has_role('customer')) {
    $sql = "SELECT o.*, u.full_name, u.email FROM orders o JOIN users u ON o.user_id = u.user_id
            WHERE o.order_id = $order_id AND o.user_id = $user_id";
} else {
    $sql = "SELECT o.*, u.full_name, u.email FROM orders o JOIN users u ON o.user_id = u.user_id
            WHERE o.order_id = $order_id";
}

$order = mysqli_fetch_assoc(mysqli_query($conn, $sql));
if (!$order) {
    redirect("orders.php");
}

$items = mysqli_query($conn, "SELECT oi.*, p.name FROM order_items oi
                              JOIN products p ON oi.product_id = p.product_id
                              WHERE oi.order_id = $order_id");

$page_title = "Receipt #" . $order_id;
require_once "includes/header.php";
?>

<div class="container">
    <div class="d-print-none mb-3">
        <a href="orders.php" class="btn btn-outline-secondary btn-sm">&larr; My Orders</a>
        <button onclick="window.print()" class="btn btn-primary btn-sm">
            <i class="bi bi-printer"></i> Print Receipt
        </button>
    </div>

    <div class="card shadow border-0 mx-auto" style="max-width:700px;" id="receiptCard">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h3 class="text-primary mb-0"><i class="bi bi-heart-pulse-fill"></i> MediQuick Pharmacy</h3>
                    <p class="small text-muted mb-0">No. 24, Main Street, Kurunegala<br>Phone: 037 222 1234</p>
                </div>
                <div class="text-end">
                    <h5 class="mb-0">RECEIPT</h5>
                    <p class="mb-0">Order #<?php echo $order['order_id']; ?></p>
                    <p class="small text-muted"><?php echo date("Y-m-d H:i", strtotime($order['created_at'])); ?></p>
                </div>
            </div>

            <hr>

            <div class="row mb-3">
                <div class="col-6">
                    <strong>Customer</strong><br>
                    <?php echo htmlspecialchars($order['full_name']); ?><br>
                    <span class="small text-muted"><?php echo htmlspecialchars($order['email']); ?></span>
                </div>
                <div class="col-6 text-end">
                    <strong>Delivery Address</strong><br>
                    <?php echo nl2br(htmlspecialchars($order['delivery_address'] ?? '-')); ?>
                </div>
            </div>

            <table class="table table-sm">
                <thead class="table-light">
                    <tr>
                        <th>Item</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Price</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($it = mysqli_fetch_assoc($items)) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($it['name']); ?></td>
                        <td class="text-center"><?php echo (int)$it['quantity']; ?></td>
                        <td class="text-end">Rs. <?php echo number_format($it['price'], 2); ?></td>
                        <td class="text-end">Rs. <?php echo number_format($it['price'] * $it['quantity'], 2); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">Grand Total</th>
                        <th class="text-end text-primary">Rs. <?php echo number_format($order['total_amount'], 2); ?></th>
                    </tr>
                </tfoot>
            </table>

            <div class="row small">
                <div class="col-6">
                    <strong>Payment:</strong> <?php echo htmlspecialchars(ucfirst($order['payment_method'])); ?>
                </div>
                <div class="col-6 text-end">
                    <strong>Status:</strong>
                    <span class="badge bg-<?php echo $order['status']=='completed'?'success':($order['status']=='cancelled'?'danger':'warning'); ?>">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                </div>
            </div>

            <hr>
            <p class="text-center small text-muted mb-0">
                Thank you for ordering with MediQuick Pharmacy!<br>
                This is a computer-generated receipt.
            </p>
        </div>
    </div>
</div>

<style>
@media print {
    nav, footer, .d-print-none { display: none !important; }
    body { background: #fff; }
    #receiptCard { box-shadow: none !important; border: 1px solid #ddd; }
}
</style>

<?php require_once "includes/footer.php"; ?>
