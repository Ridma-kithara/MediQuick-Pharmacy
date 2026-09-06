<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../includes/db.php";
require_once "../includes/functions.php";

if (!is_logged_in() || (!has_role('staff') && !has_role('admin'))) {
    redirect("../login.php");
}

$section = "products";
if (isset($_GET['section'])) {
    $section = clean_input($_GET['section']);
}

$notice = "";
$error = "";

// ---------- ADD PRODUCT (POST) ----------
if (isset($_POST['add_product'])) {
    $name = clean_input($_POST['name'] ?? "");
    $category = clean_input($_POST['category'] ?? "");
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $description = clean_input($_POST['description'] ?? "");
    $rx = isset($_POST['requires_prescription']) ? 1 : 0;

    if ($name == "" || $price <= 0) {
        $error = "Name and valid price are required.";
    } else {
        // Default image if staff does not upload one
        $image_path = "assets/uploads/products/default.svg";

        // If staff selected an image file, upload it instead
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed = array('image/jpeg', 'image/png', 'image/jpg', 'image/webp', 'image/svg+xml');
            if (in_array($_FILES['image']['type'], $allowed)) {
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename = "prod_" . time() . "." . $ext;
                $dest = "assets/uploads/products/" . $filename;
                if (move_uploaded_file($_FILES['image']['tmp_name'], "../" . $dest)) {
                    $image_path = $dest;
                }
            }
        }

        $safe_name = mysqli_real_escape_string($conn, $name);
        $safe_cat = mysqli_real_escape_string($conn, $category);
        $safe_desc = mysqli_real_escape_string($conn, $description);
        $img_sql = "'" . mysqli_real_escape_string($conn, $image_path) . "'";

        $sql = "INSERT INTO products (name, category, price, stock, description, image, requires_prescription)
                VALUES ('$safe_name', '$safe_cat', $price, $stock, '$safe_desc', $img_sql, $rx)";
        if (mysqli_query($conn, $sql)) {
            $notice = "Product added successfully.";
        } else {
            $error = "Could not add product.";
        }
    }
    $section = "products";
}

// ---------- UPDATE PRODUCT (POST) ----------
if (isset($_POST['update_product'])) {
    $id = (int)$_POST['product_id'];
    $name = clean_input($_POST['name'] ?? "");
    $category = clean_input($_POST['category'] ?? "");
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $rx = isset($_POST['requires_prescription']) ? 1 : 0;

    if ($id > 0 && $name != "") {
        $safe_name = mysqli_real_escape_string($conn, $name);
        $safe_cat = mysqli_real_escape_string($conn, $category);

        // Basic fields update
        $sql = "UPDATE products SET
                    name = '$safe_name',
                    category = '$safe_cat',
                    price = $price,
                    stock = $stock,
                    requires_prescription = $rx
                WHERE product_id = $id";
        mysqli_query($conn, $sql);

        // If a new image was uploaded, save it and update DB
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed = array('image/jpeg', 'image/png', 'image/jpg', 'image/webp', 'image/svg+xml');
            if (in_array($_FILES['image']['type'], $allowed)) {
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename = "prod_" . time() . "_" . $id . "." . $ext;
                $dest = "assets/uploads/products/" . $filename;

                if (move_uploaded_file($_FILES['image']['tmp_name'], "../" . $dest)) {
                    // Delete old image file (but keep default.svg)
                    $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT image FROM products WHERE product_id = $id"));
                    if ($old && !empty($old['image'])) {
                        $old_path = "../" . $old['image'];
                        if (strpos($old['image'], 'default.svg') === false && file_exists($old_path)) {
                            @unlink($old_path);
                        }
                    }
                    $safe_img = mysqli_real_escape_string($conn, $dest);
                    mysqli_query($conn, "UPDATE products SET image = '$safe_img' WHERE product_id = $id");
                }
            }
        }

        $notice = "Product updated.";
    }
    $section = "products";
}

// ---------- DELETE PRODUCT (POST) ----------
if (isset($_POST['delete_product'])) {
    $id = (int)$_POST['product_id'];
    if ($id > 0) {
        // Remove image file from server (except default)
        $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT image FROM products WHERE product_id = $id"));
        if ($old && !empty($old['image'])) {
            $old_path = "../" . $old['image'];
            if (strpos($old['image'], 'default.svg') === false && file_exists($old_path)) {
                @unlink($old_path);
            }
        }
        mysqli_query($conn, "DELETE FROM products WHERE product_id = $id");
        $notice = "Product deleted.";
    }
    $section = "products";
}

// ---------- UPDATE PRESCRIPTION STATUS (POST) ----------
if (isset($_POST['update_rx'])) {
    $rx_id = (int)$_POST['prescription_id'];
    $status = clean_input($_POST['status']);
    if (in_array($status, array('pending', 'approved', 'rejected'))) {
        $uid = (int)$_SESSION['user_id'];
        mysqli_query($conn, "UPDATE prescriptions SET status = '$status', reviewed_by = $uid WHERE prescription_id = $rx_id");
        $notice = "Prescription status updated.";
    }
    $section = "prescriptions";
}

// ---------- UPDATE ORDER STATUS (POST) ----------
if (isset($_POST['update_order'])) {
    $oid = (int)$_POST['order_id'];
    $status = clean_input($_POST['status']);
    $allowed = array('pending', 'approved', 'processing', 'completed', 'cancelled');
    if (in_array($status, $allowed) && $oid > 0) {
        mysqli_query($conn, "UPDATE orders SET status = '$status' WHERE order_id = $oid");
        $notice = "Order #$oid status changed to: $status";
    }
    $section = "orders";
}

// ---------- REPLY TO INQUIRY (POST) ----------
if (isset($_POST['reply_inquiry'])) {
    $iid = (int)$_POST['inquiry_id'];
    $reply = clean_input($_POST['reply']);
    $safe = mysqli_real_escape_string($conn, $reply);
    mysqli_query($conn, "UPDATE inquiries SET reply = '$safe', status = 'responded' WHERE inquiry_id = $iid");
    $notice = "Reply saved.";
    $section = "inquiries";
}

$page_title = "Staff Panel";
$base = "../";
require_once "../includes/header.php";
?>

<div class="container-fluid px-4 py-3">
    <h2 class="mb-3">Staff Dashboard</h2>

    <?php if ($notice != "") { ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($notice); ?></div>
    <?php } ?>
    <?php if ($error != "") { ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php } ?>

    <!-- Section tabs (GET links) -->
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link <?php if ($section == 'products') echo 'active'; ?>"
               href="dashboard.php?section=products">Inventory</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php if ($section == 'prescriptions') echo 'active'; ?>"
               href="dashboard.php?section=prescriptions">Prescriptions</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php if ($section == 'orders') echo 'active'; ?>"
               href="dashboard.php?section=orders">Orders</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php if ($section == 'inquiries') echo 'active'; ?>"
               href="dashboard.php?section=inquiries">Inquiries</a>
        </li>
    </ul>

    <?php if ($section == 'products') { ?>
        <h4>Manage Inventory</h4>

        <!-- Add product form (POST) -->
        <div class="card mb-4">
            <div class="card-body">
                <h6>Add New Product</h6>
                <form method="POST" action="dashboard.php?section=products" enctype="multipart/form-data" class="row g-2">
                    <div class="col-md-3">
                        <input type="text" name="name" class="form-control" placeholder="Name" required>
                    </div>
                    <div class="col-md-2">
                        <select name="category" class="form-select">
                            <option>Over-the-counter</option>
                            <option>Prescription</option>
                            <option>Wellness</option>
                            <option>Personal Care</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <input type="number" name="price" step="0.01" class="form-control" placeholder="Price" required>
                    </div>
                    <div class="col-md-1">
                        <input type="number" name="stock" class="form-control" value="50" placeholder="Stock">
                    </div>
                    <div class="col-md-2">
                        <input type="text" name="description" class="form-control" placeholder="Description">
                    </div>
                    <div class="col-md-2">
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>
                    <div class="col-md-1 d-flex align-items-center">
                        <label class="form-check-label">
                            <input type="checkbox" name="requires_prescription" class="form-check-input"> Rx
                        </label>
                    </div>
                    <div class="col-md-12">
                        <button type="submit" name="add_product" class="btn btn-primary">Add Product</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Product list with update / delete forms (POST) -->
        <div class="table-responsive">
            <table class="table table-bordered bg-white">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Rx?</th>
                        <th>Change Image</th>
                        <th width="160">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $products = mysqli_query($conn, "SELECT * FROM products ORDER BY name");
                while ($p = mysqli_fetch_assoc($products)) {
                    // Show current product image (uploaded by staff/admin)
                    $img_src = "../assets/uploads/products/default.svg";
                    if (!empty($p['image']) && file_exists("../" . $p['image'])) {
                        $img_src = "../" . $p['image'];
                    }
                ?>
                    <tr>
                        <form method="POST" action="dashboard.php?section=products" enctype="multipart/form-data">
                            <input type="hidden" name="product_id" value="<?php echo $p['product_id']; ?>">
                            <td>
                                <img src="<?php echo htmlspecialchars($img_src); ?>"
                                     alt="" style="width:50px;height:50px;object-fit:contain;background:#f7f4ee;border-radius:6px;">
                            </td>
                            <td>
                                <input type="text" name="name" class="form-control form-control-sm"
                                       value="<?php echo htmlspecialchars($p['name']); ?>">
                            </td>
                            <td>
                                <select name="category" class="form-select form-select-sm">
                                    <?php
                                    $cats = array('Over-the-counter', 'Prescription', 'Wellness', 'Personal Care');
                                    foreach ($cats as $c) {
                                        $sel = ($c == $p['category']) ? 'selected' : '';
                                        echo "<option $sel>$c</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                            <td>
                                <input type="number" step="0.01" name="price" class="form-control form-control-sm"
                                       value="<?php echo $p['price']; ?>">
                            </td>
                            <td>
                                <input type="number" name="stock" class="form-control form-control-sm"
                                       value="<?php echo $p['stock']; ?>">
                            </td>
                            <td class="text-center">
                                <input type="checkbox" name="requires_prescription" class="form-check-input"
                                    <?php if ($p['requires_prescription']) echo 'checked'; ?>>
                            </td>
                            <td>
                                <input type="file" name="image" class="form-control form-control-sm" accept="image/*">
                            </td>
                            <td>
                                <button type="submit" name="update_product" class="btn btn-sm btn-success">Save</button>
                                <button type="submit" name="delete_product" class="btn btn-sm btn-danger"
                                        onclick="return confirm('Delete this product?');">Delete</button>
                            </td>
                        </form>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>

    <?php } elseif ($section == 'prescriptions') { ?>
        <h4>Prescription Verification</h4>
        <div class="table-responsive">
            <table class="table table-bordered bg-white">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>File</th>
                        <th>Notes</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $rxs = mysqli_query($conn, "SELECT p.*, u.full_name FROM prescriptions p
                                            JOIN users u ON p.user_id = u.user_id
                                            ORDER BY p.uploaded_at DESC");
                while ($r = mysqli_fetch_assoc($rxs)) {
                ?>
                    <tr>
                        <td>#<?php echo $r['prescription_id']; ?></td>
                        <td><?php echo htmlspecialchars($r['full_name']); ?></td>
                        <td><a href="../<?php echo htmlspecialchars($r['file_path']); ?>" target="_blank">View</a></td>
                        <td><?php echo htmlspecialchars($r['notes'] ?? '-'); ?></td>
                        <td><?php echo ucfirst($r['status']); ?></td>
                        <td>
                            <form method="POST" action="dashboard.php?section=prescriptions" class="d-flex gap-1">
                                <input type="hidden" name="prescription_id" value="<?php echo $r['prescription_id']; ?>">
                                <select name="status" class="form-select form-select-sm">
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approve</option>
                                    <option value="rejected">Reject</option>
                                </select>
                                <button type="submit" name="update_rx" class="btn btn-sm btn-primary">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>

    <?php } elseif ($section == 'orders') { ?>
        <h4>Manage Orders</h4>
        <div class="table-responsive">
            <table class="table table-bordered bg-white">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Update</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $orders = mysqli_query($conn, "SELECT o.*, u.full_name FROM orders o
                                               JOIN users u ON o.user_id = u.user_id
                                               ORDER BY o.created_at DESC");
                while ($o = mysqli_fetch_assoc($orders)) {
                    $sc = 'secondary';
                    if ($o['status'] == 'pending') $sc = 'warning';
                    elseif ($o['status'] == 'approved') $sc = 'info';
                    elseif ($o['status'] == 'processing') $sc = 'primary';
                    elseif ($o['status'] == 'completed') $sc = 'success';
                    elseif ($o['status'] == 'cancelled') $sc = 'danger';
                ?>
                    <tr>
                        <td>#<?php echo $o['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($o['full_name']); ?></td>
                        <td>Rs. <?php echo number_format($o['total_amount'], 2); ?></td>
                        <td><span class="badge bg-<?php echo $sc; ?>"><?php echo ucfirst($o['status']); ?></span></td>
                        <td><?php echo date("Y-m-d H:i", strtotime($o['created_at'])); ?></td>
                        <td>
                            <form method="POST" action="dashboard.php?section=orders" class="d-flex gap-1">
                                <input type="hidden" name="order_id" value="<?php echo $o['order_id']; ?>">
                                <select name="status" class="form-select form-select-sm">
                                    <option value="pending" <?php if ($o['status']=='pending') echo 'selected'; ?>>Pending</option>
                                    <option value="approved" <?php if ($o['status']=='approved') echo 'selected'; ?>>Approved</option>
                                    <option value="processing" <?php if ($o['status']=='processing') echo 'selected'; ?>>Processing</option>
                                    <option value="completed" <?php if ($o['status']=='completed') echo 'selected'; ?>>Completed</option>
                                    <option value="cancelled" <?php if ($o['status']=='cancelled') echo 'selected'; ?>>Cancelled</option>
                                </select>
                                <button type="submit" name="update_order" class="btn btn-sm btn-primary">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>

    <?php } elseif ($section == 'inquiries') { ?>
        <h4>Customer Inquiries</h4>
        <?php
        $inqs = mysqli_query($conn, "SELECT * FROM inquiries ORDER BY created_at DESC");
        while ($i = mysqli_fetch_assoc($inqs)) {
        ?>
            <div class="card mb-3">
                <div class="card-body">
                    <h6><?php echo htmlspecialchars($i['name']); ?>
                        &lt;<?php echo htmlspecialchars($i['email']); ?>&gt;
                        <span class="badge bg-<?php echo $i['status']=='open'?'warning':'success'; ?>">
                            <?php echo $i['status']; ?>
                        </span>
                    </h6>
                    <p><?php echo nl2br(htmlspecialchars($i['message'])); ?></p>
                    <?php if ($i['reply']) { ?>
                        <div class="alert alert-light border">
                            <strong>Reply:</strong> <?php echo nl2br(htmlspecialchars($i['reply'])); ?>
                        </div>
                    <?php } else { ?>
                        <form method="POST" action="dashboard.php?section=inquiries">
                            <input type="hidden" name="inquiry_id" value="<?php echo $i['inquiry_id']; ?>">
                            <div class="input-group">
                                <input type="text" name="reply" class="form-control" placeholder="Type reply..." required>
                                <button type="submit" name="reply_inquiry" class="btn btn-primary">Send Reply</button>
                            </div>
                        </form>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>
    <?php } ?>
</div>

<?php require_once "../includes/footer.php"; ?>
