<?php

// MY ORDERS PAGE



if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

if (!is_logged_in() || !has_role('customer')) {
    redirect("login.php");
}

$user_id = (int)$_SESSION['user_id'];
$notice = "";

// Cancel order (POST) - only if status is still pending
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['cancel_order'])) {
    $order_id = (int)$_POST['order_id'];

    // Make sure this order belongs to the logged-in customer and is pending
    $check = mysqli_query($conn, "SELECT order_id, status FROM orders
                                  WHERE order_id = $order_id AND user_id = $user_id");
    $row = mysqli_fetch_assoc($check);

    if ($row && $row['status'] == 'pending') {
        // Set status to cancelled
        mysqli_query($conn, "UPDATE orders SET status = 'cancelled' WHERE order_id = $order_id");

        // Optional return stock to products
        $items = mysqli_query($conn, "SELECT product_id, quantity FROM order_items WHERE order_id = $order_id");
        while ($it = mysqli_fetch_assoc($items)) {
            $pid = (int)$it['product_id'];
            $qty = (int)$it['quantity'];
            mysqli_query($conn, "UPDATE products SET stock = stock + $qty WHERE product_id = $pid");
        }

        $notice = "Order #$order_id has been cancelled.";
    } else {
        $notice = "This order cannot be cancelled.";
    }
}

$orders = mysqli_query($conn, "SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC");

$page_title = "My Orders";
require_once "includes/header.php";
?>

<div class="container py-4">
    <h2 class="mb-4">My Orders</h2>

    <?php if ($notice != "") { ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($notice); ?></div>
    <?php } ?>

    <?php if (mysqli_num_rows($orders) == 0) { ?>
        <div class="alert alert-info">
            You have no orders yet. <a href="products.php">Start shopping</a>
        </div>
    <?php } else { ?>
        <div class="table-responsive">
            <table class="table table-hover bg-white">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($o = mysqli_fetch_assoc($orders)) {
                    $badge = 'secondary';
                    if ($o['status'] == 'pending') $badge = 'warning';
                    elseif ($o['status'] == 'approved') $badge = 'info';
                    elseif ($o['status'] == 'processing') $badge = 'primary';
                    elseif ($o['status'] == 'completed') $badge = 'success';
                    elseif ($o['status'] == 'cancelled') $badge = 'danger';
                ?>
                    <tr>
                        <td>#<?php echo $o['order_id']; ?></td>
                        <td><?php echo date("Y-m-d H:i", strtotime($o['created_at'])); ?></td>
                        <td>Rs. <?php echo number_format($o['total_amount'], 2); ?></td>
                        <td><?php echo htmlspecialchars($o['payment_method']); ?></td>
                        <td>
                            <span class="badge bg-<?php echo $badge; ?>">
                                <?php echo ucfirst($o['status']); ?>
                            </span>
                        </td>
                        <td class="d-flex gap-1">
                            <a href="receipt.php?id=<?php echo $o['order_id']; ?>"
                               class="btn btn-sm btn-outline-primary">Receipt</a>

                            <?php if ($o['status'] == 'pending') { ?>
                            <!-- Cancel form uses POST -->
                            <form method="POST" action="orders.php"
                                  onsubmit="return confirm('Cancel this order?');">
                                <input type="hidden" name="order_id" value="<?php echo $o['order_id']; ?>">
                                <button type="submit" name="cancel_order" class="btn btn-sm btn-outline-danger">
                                    Cancel
                                </button>
                            </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>

<?php require_once "includes/footer.php"; ?>
