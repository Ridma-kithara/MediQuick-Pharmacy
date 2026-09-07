<?php

// SINGLE PRODUCT PAGE
// Add to cart uses POST method


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

// Get product id from URL (GET)
$id = 0;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
}

$result = mysqli_query($conn, "SELECT * FROM products WHERE product_id = $id");
$product = mysqli_fetch_assoc($result);

if (!$product) {
    redirect("products.php");
}

$msg = "";
$msg_type = "success";

// Add to cart (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_to_cart'])) {

    if (!is_logged_in() || !has_role('customer')) {
        $msg = "Please login as a customer to add items to cart.";
        $msg_type = "warning";
    } elseif ((int)$product['stock'] <= 0) {
        $msg = "This product is out of stock.";
        $msg_type = "danger";
    } else {
        $qty = (int)$_POST['quantity'];
        if ($qty < 1) {
            $qty = 1;
        }
        if ($qty > (int)$product['stock']) {
            $qty = (int)$product['stock'];
        }

        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = array();
        }

        // If already in cart add to existing quantity
        if (isset($_SESSION['cart'][$id])) {
            $new_qty = $_SESSION['cart'][$id] + $qty;
            if ($new_qty > (int)$product['stock']) {
                $new_qty = (int)$product['stock'];
            }
            $_SESSION['cart'][$id] = $new_qty;
        } else {
            $_SESSION['cart'][$id] = $qty;
        }
        $msg = "Added to cart!";
    }
}

$page_title = $product['name'];
require_once "includes/header.php";
$img = product_image($product['image'] ?? '');
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="products.php">Products</a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($product['name']); ?></li>
        </ol>
    </nav>

    <?php if ($msg != "") { ?>
        <div class="alert alert-<?php echo $msg_type; ?>"><?php echo $msg; ?></div>
    <?php } ?>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card">
                <?php if ($img) { ?>
                    <img src="<?php echo htmlspecialchars($img); ?>" class="card-img-top p-3"
                         style="object-fit:contain;max-height:280px;background:#f7f4ee;" alt="">
                <?php } else { ?>
                    <div class="text-center py-5" style="background:#f7f4ee;">
                        <i class="bi bi-capsule" style="font-size:5rem;color:#2563a8;"></i>
                    </div>
                <?php } ?>
            </div>
        </div>
        <div class="col-md-8">
            <h2>
                <?php echo htmlspecialchars($product['name']); ?>
                <?php if ($product['requires_prescription']) { ?>
                    <span class="badge bg-danger">Requires Prescription</span>
                <?php } ?>
            </h2>
            <p class="text-muted"><?php echo htmlspecialchars($product['category']); ?></p>
            <h3 style="color:#2563a8;">Rs. <?php echo number_format($product['price'], 2); ?></h3>
            <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            <div class="mb-3"><?php echo stock_badge($product['stock']); ?></div>

            <?php if (is_logged_in() && has_role('customer') && (int)$product['stock'] > 0) { ?>
            <!-- Add to cart form uses POST -->
            <form method="POST" action="product.php?id=<?php echo $id; ?>" class="d-flex gap-2 align-items-center">
                <label class="form-label mb-0">Qty:</label>
                <input type="number" name="quantity" value="1" min="1"
                       max="<?php echo (int)$product['stock']; ?>"
                       class="form-control" style="width:90px;" required>
                <button type="submit" name="add_to_cart" class="btn btn-primary">
                    <i class="bi bi-cart-plus"></i> Add to Cart
                </button>
            </form>
            <?php } elseif ((int)$product['stock'] <= 0) { ?>
                <button class="btn btn-secondary" disabled>Out of Stock</button>
            <?php } elseif (!is_logged_in()) { ?>
                <a href="login.php" class="btn btn-outline-primary">Login to order</a>
            <?php } ?>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
