<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

if (!is_logged_in() || !has_role('customer')) {
    redirect("login.php");
}
if (empty($_SESSION['cart'])) {
    redirect("cart.php");
}

$user_id = (int)$_SESSION['user_id'];
$error = "";

$needs_rx = false;
$ids = implode(",", array_map('intval', array_keys($_SESSION['cart'])));
$res = mysqli_query($conn, "SELECT * FROM products WHERE product_id IN ($ids)");
$cart_products = [];
$grand = 0;

while ($row = mysqli_fetch_assoc($res)) {
    $qty = (int)$_SESSION['cart'][$row['product_id']];
    if ($qty > (int)$row['stock']) {
        $qty = max(0, (int)$row['stock']);
        $_SESSION['cart'][$row['product_id']] = $qty;
    }
    if ($qty <= 0) {
        unset($_SESSION['cart'][$row['product_id']]);
        continue;
    }
    $row['qty'] = $qty;
    $grand += $row['price'] * $qty;
    if ($row['requires_prescription']) $needs_rx = true;
    $cart_products[] = $row;
}

if (empty($cart_products)) {
    redirect("cart.php");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $address = clean_input($_POST['delivery_address'] ?? "");
    $payment = clean_input($_POST['payment_method'] ?? "card");
    $notes = clean_input($_POST['notes'] ?? "");

    // Card fields (mock - just validated, not charged)
    $card_number = preg_replace('/\s+/', '', $_POST['card_number'] ?? "");
    $card_name = clean_input($_POST['card_name'] ?? "");
    $card_expiry = clean_input($_POST['card_expiry'] ?? "");
    $card_cvv = clean_input($_POST['card_cvv'] ?? "");

    if ($address === "") {
        $error = "Delivery address is required.";
    } elseif ($payment === "card") {
        // Validate mock card details
        if (!preg_match('/^[0-9]{13,19}$/', $card_number)) {
            $error = "Enter a valid card number (13-19 digits).";
        } elseif ($card_name === "") {
            $error = "Card holder name is required.";
        } elseif (!preg_match('/^(0[1-9]|1[0-2])\/[0-9]{2}$/', $card_expiry)) {
            $error = "Expiry must be MM/YY format.";
        } elseif (!preg_match('/^[0-9]{3,4}$/', $card_cvv)) {
            $error = "CVV must be 3 or 4 digits.";
        }
    }

    if ($error === "") {
        $stock_ok = true;
        foreach ($cart_products as $p) {
            $check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT stock FROM products WHERE product_id = " . (int)$p['product_id']));
            if (!$check || (int)$check['stock'] < (int)$p['qty']) {
                $stock_ok = false;
                $error = "Sorry, \"" . $p['name'] . "\" does not have enough stock.";
                break;
            }
        }

        $prescription_id = null;

        if ($stock_ok && $needs_rx) {
            if (!isset($_FILES['prescription']) || $_FILES['prescription']['error'] != 0) {
                $error = "Prescription file is required.";
                $stock_ok = false;
            } else {
                $allowed = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'application/pdf' => 'pdf',
                ];
                $ext = strtolower(pathinfo($_FILES['prescription']['name'], PATHINFO_EXTENSION));
                $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
                $detected_mime = '';
                if (function_exists('finfo_open')) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    if ($finfo) {
                        $detected_mime = (string)finfo_file($finfo, $_FILES['prescription']['tmp_name']);
                        finfo_close($finfo);
                    }
                }
                if (!in_array($ext, $allowed_ext, true)
                    || ($detected_mime !== '' && !isset($allowed[$detected_mime]))
                    || !is_uploaded_file($_FILES['prescription']['tmp_name'])) {
                    $error = "Only JPG, PNG or PDF files are allowed.";
                    $stock_ok = false;
                } else {
                    $upload_dir = __DIR__ . "/assets/uploads/prescriptions";
                    if (!is_dir($upload_dir)) {
                        @mkdir($upload_dir, 0755, true);
                    }
                    $safe_ext = $ext === 'jpeg' ? 'jpg' : $ext;
                    $filename = "rx_" . $user_id . "_" . bin2hex(random_bytes(8)) . "." . $safe_ext;
                    $dest = "assets/uploads/prescriptions/" . $filename;
                    if (move_uploaded_file($_FILES['prescription']['tmp_name'], $upload_dir . "/" . $filename)) {
                        $safe_notes = mysqli_real_escape_string($conn, $notes);
                        mysqli_query($conn, "INSERT INTO prescriptions (user_id, file_path, notes) VALUES ($user_id, '$dest', '$safe_notes')");
                        $prescription_id = mysqli_insert_id($conn);
                    } else {
                        $error = "Failed to upload prescription.";
                        $stock_ok = false;
                    }
                }
            }
        }

        if ($stock_ok && $error === "") {
            $safe_addr = mysqli_real_escape_string($conn, $address);
            $safe_pay = mysqli_real_escape_string($conn, $payment);
            $rx_sql = $prescription_id ? $prescription_id : "NULL";

            $sql = "INSERT INTO orders (user_id, total_amount, payment_method, delivery_address, prescription_id, status)
                    VALUES ($user_id, $grand, '$safe_pay', '$safe_addr', $rx_sql, 'pending')";

            if (mysqli_query($conn, $sql)) {
                $order_id = mysqli_insert_id($conn);
                foreach ($cart_products as $p) {
                    $pid = (int)$p['product_id'];
                    $qty = (int)$p['qty'];
                    $price = $p['price'];
                    mysqli_query($conn, "INSERT INTO order_items (order_id, product_id, quantity, price)
                                         VALUES ($order_id, $pid, $qty, $price)");
                    // Auto reduce stock
                    mysqli_query($conn, "UPDATE products SET stock = GREATEST(0, stock - $qty) WHERE product_id = $pid");
                }
                $_SESSION['cart'] = [];
                redirect("receipt.php?id=" . $order_id);
            } else {
                $error = "Could not place order. Please try again.";
            }
        }
    }
}

$page_title = "Checkout";
require_once "includes/header.php";
?>

<div class="container">
    <h2 class="mb-4">Checkout</h2>

    <?php if ($error != "") { ?>
        <div class="alert alert-dark"><?php echo $error; ?></div>
    <?php } ?>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5>Order Summary</h5>
                    <ul class="list-group list-group-flush mb-3">
                        <?php foreach ($cart_products as $p) { ?>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span><?php echo htmlspecialchars($p['name']); ?> × <?php echo $p['qty']; ?></span>
                            <span>Rs. <?php echo number_format($p['price'] * $p['qty'], 2); ?></span>
                        </li>
                        <?php } ?>
                        <li class="list-group-item d-flex justify-content-between px-0 fw-bold">
                            <span>Total</span>
                            <span>Rs. <?php echo number_format($grand, 2); ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" id="checkoutForm" novalidate>
                        <div class="mb-3">
                            <label class="form-label">Customer Name</label>
                            <input type="text" class="form-control"
                                   value="<?php echo htmlspecialchars($_SESSION['full_name']); ?>"
                                   readonly disabled>
                            <div class="form-text">Name comes from your account and cannot be changed here.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Delivery Address</label>
                            <textarea name="delivery_address" id="delivery_address" class="form-control" rows="2" required></textarea>
                            <div class="invalid-feedback">Address is required.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Payment Method</label>
                            <select name="payment_method" id="payment_method" class="form-select">
                                <option value="card">Card</option>
                                <option value="cod">Cash on Delivery</option>
                            </select>
                        </div>

                        <!-- Card details (shown only when Card selected) -->
                        <div id="cardDetailsBox" class="mb-3 show">
                            <h6 class="mb-2">Card Details</h6>
                            <div class="mb-2">
                                <label class="form-label small">Card Number</label>
                                <input type="text" name="card_number" id="card_number" class="form-control"
                                       placeholder="1234 5678 9012 3456" maxlength="19">
                                <div class="invalid-feedback">Enter 13-19 digits.</div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small">Card Holder Name</label>
                                <input type="text" name="card_name" id="card_name" class="form-control"
                                       placeholder="Name on card">
                                <div class="invalid-feedback">Name is required.</div>
                            </div>
                            <div class="row">
                                <div class="col-6 mb-2">
                                    <label class="form-label small">Expiry (MM/YY)</label>
                                    <input type="text" name="card_expiry" id="card_expiry" class="form-control"
                                           placeholder="12/28" maxlength="5">
                                    <div class="invalid-feedback">Use MM/YY.</div>
                                </div>
                                <div class="col-6 mb-2">
                                    <label class="form-label small">CVV</label>
                                    <input type="text" name="card_cvv" id="card_cvv" class="form-control"
                                           placeholder="123" maxlength="4">
                                    <div class="invalid-feedback">3 or 4 digits.</div>
                                </div>
                            </div>
                            <p class="small text-muted mb-0">Mock payment – no real charge.</p>
                        </div>

                        <?php if ($needs_rx) { ?>
                        <div class="mb-3">
                            <label class="form-label">Upload Prescription <span class="text-dark">*</span></label>
                            <input type="file" name="prescription" id="prescription" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes for pharmacist</label>
                            <input type="text" name="notes" class="form-control">
                        </div>
                        <?php } ?>

                        <button type="submit" class="btn btn-primary w-100">Pay &amp; Place Order</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Show &  hide card details
var paySelect = document.getElementById("payment_method");
var cardBox = document.getElementById("cardDetailsBox");

function toggleCardBox() {
    if (paySelect.value === "card") {
        cardBox.classList.add("show");
    } else {
        cardBox.classList.remove("show");
    }
}
paySelect.addEventListener("change", toggleCardBox);
toggleCardBox();

// Format card number with spaces
document.getElementById("card_number").addEventListener("input", function () {
    var v = this.value.replace(/\D/g, "").slice(0, 19);
    this.value = v.replace(/(.{4})/g, "$1 ").trim();
});

// Format expiry MM/YY
document.getElementById("card_expiry").addEventListener("input", function () {
    var v = this.value.replace(/\D/g, "").slice(0, 4);
    if (v.length >= 3) {
        this.value = v.slice(0, 2) + "/" + v.slice(2);
    } else {
        this.value = v;
    }
});

// CVV digits only
document.getElementById("card_cvv").addEventListener("input", function () {
    this.value = this.value.replace(/\D/g, "").slice(0, 4);
});

// Form validation with regex
document.getElementById("checkoutForm").addEventListener("submit", function (e) {
    var ok = true;
    var addr = document.getElementById("delivery_address");
    addr.classList.remove("is-invalid");

    if (!addr.value.trim()) {
        addr.classList.add("is-invalid");
        ok = false;
    }

    if (paySelect.value === "card") {
        var num = document.getElementById("card_number");
        var name = document.getElementById("card_name");
        var exp = document.getElementById("card_expiry");
        var cvv = document.getElementById("card_cvv");
        [num, name, exp, cvv].forEach(function (el) { el.classList.remove("is-invalid"); });

        var digits = num.value.replace(/\s/g, "");
        if (!/^[0-9]{13,19}$/.test(digits)) {
            num.classList.add("is-invalid");
            ok = false;
        }
        if (!/^[A-Za-z\s]{2,}$/.test(name.value.trim())) {
            name.classList.add("is-invalid");
            ok = false;
        }
        if (!/^(0[1-9]|1[0-2])\/[0-9]{2}$/.test(exp.value)) {
            exp.classList.add("is-invalid");
            ok = false;
        }
        if (!/^[0-9]{3,4}$/.test(cvv.value)) {
            cvv.classList.add("is-invalid");
            ok = false;
        }
    }

    if (!ok) e.preventDefault();
});
</script>

<?php require_once "includes/footer.php"; ?>
