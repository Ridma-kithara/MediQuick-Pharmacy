<?php

// SHOPPING CART


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

// Only customers can use the cart
if (!is_logged_in() || !has_role('customer')) {
    redirect("login.php");
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

//  Handle POST actions (update / remove)
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Update quantity
    if (isset($_POST['update_cart'])) {
        $product_id = (int)$_POST['product_id'];
        $quantity = (int)$_POST['quantity'];
        if ($quantity < 1) {
            $quantity = 1;
        }
        if ($product_id > 0) {
            $_SESSION['cart'][$product_id] = $quantity;
        }
    }

    // Remove item
    if (isset($_POST['remove_item'])) {
        $product_id = (int)$_POST['product_id'];
        if (isset($_SESSION['cart'][$product_id])) {
            unset($_SESSION['cart'][$product_id]);
        }
    }

    // Reload page so user sees updated cart
    redirect("cart.php");
}

// Load cart items from database
$items = array();
$grand_total = 0;

if (!empty($_SESSION['cart'])) {
    $ids = implode(",", array_map('intval', array_keys($_SESSION['cart'])));
    $res = mysqli_query($conn, "SELECT * FROM products WHERE product_id IN ($ids)");
    while ($row = mysqli_fetch_assoc($res)) {
        $qty = $_SESSION['cart'][$row['product_id']];
        $row['qty'] = $qty;
        $row['line_total'] = $row['price'] * $qty;
        $grand_total = $grand_total + $row['line_total'];
        $items[] = $row;
    }
}

$page_title = "Shopping Cart";
require_once "includes/header.php";
?>

<div class="container py-4">
    <h2 class="mb-4">Your Cart</h2>

    <?php if (empty($items)) { ?>
        <div class="alert alert-info">
            Your cart is empty. <a href="products.php">Browse products</a>
        </div>
    <?php } else { ?>

        <div class="table-responsive">
            <table class="table table-bordered align-middle bg-white">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th width="160">Quantity</th>
                        <th>Line Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item) { ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($item['name']); ?>
                            <?php if ($item['requires_prescription']) { ?>
                                <span class="badge bg-danger">Rx</span>
                            <?php } ?>
                        </td>
                        <td>Rs. <?php echo number_format($item['price'], 2); ?></td>
                        <td>
                            <!-- Update quantity form (POST) -->
                            <form method="POST" action="cart.php" class="d-flex gap-1">
                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                <input type="number" name="quantity" class="form-control form-control-sm"
                                       value="<?php echo $item['qty']; ?>" min="1"
                                       max="<?php echo (int)$item['stock']; ?>" style="width:70px;">
                                <button type="submit" name="update_cart" class="btn btn-sm btn-primary">Update</button>
                            </form>
                        </td>
                        <td>Rs. <?php echo number_format($item['line_total'], 2); ?></td>
                        <td>
                            <!-- Remove item form (POST) -->
                            <form method="POST" action="cart.php">
                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                <button type="submit" name="remove_item" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-end fw-bold">Grand Total</td>
                        <td colspan="2" class="fw-bold" style="color:#0c3b36;">
                            Rs. <?php echo number_format($grand_total, 2); ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="text-end">
            <a href="products.php" class="btn btn-outline-secondary">Continue Shopping</a>
            <a href="checkout.php" class="btn btn-primary">Proceed to Checkout</a>
        </div>
    <?php } ?>
</div>

<?php require_once "includes/footer.php"; ?>
