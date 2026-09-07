<?php

// PRODUCTS PAGE


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

// Read search values from URL (GET method)
$search = "";
$category = "all";

if (isset($_GET['q'])) {
    $search = clean_input($_GET['q']);
}
if (isset($_GET['category'])) {
    $category = clean_input($_GET['category']);
}

// Build SQL query based on search and category
$sql = "SELECT * FROM products WHERE 1=1";

if ($search != "") {
    $safe = mysqli_real_escape_string($conn, $search);
    $sql .= " AND (name LIKE '%$safe%' OR description LIKE '%$safe%')";
}

if ($category != "" && $category != "all") {
    $safe_cat = mysqli_real_escape_string($conn, $category);
    $sql .= " AND category = '$safe_cat'";
}

$sql .= " ORDER BY name ASC";
$result = mysqli_query($conn, $sql);

// Get category list for the dropdown
$cat_result = mysqli_query($conn, "SELECT DISTINCT category FROM products ORDER BY category");

$page_title = "Products";
require_once "includes/header.php";
?>

<div class="container py-4">
    <h2 class="section-title text-start">All Medicines</h2>
    <p class="text-muted">Browse and search our catalog</p>

    <!-- Search form uses GET method -->
    <form method="GET" action="products.php" class="row g-2 mb-4">
        <div class="col-md-6">
            <input type="text" name="q" class="form-control"
                   placeholder="Search by name..."
                   value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <div class="col-md-3">
            <select name="category" class="form-select">
                <option value="all">All Categories</option>
                <?php while ($c = mysqli_fetch_assoc($cat_result)) { ?>
                    <option value="<?php echo htmlspecialchars($c['category']); ?>"
                        <?php if ($category == $c['category']) echo "selected"; ?>>
                        <?php echo htmlspecialchars($c['category']); ?>
                    </option>
                <?php } ?>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary w-100">Search</button>
        </div>
    </form>

    <div class="row g-4">
        <?php
        if ($result && mysqli_num_rows($result) > 0) {
            while ($p = mysqli_fetch_assoc($result)) {
                $img = product_image($p['image'] ?? '');

                // Category badge class
                $cat_lower = strtolower($p['category']);
                $cat_class = "cat-otc";
                $cat_label = $p['category'];
                if (strpos($cat_lower, "prescription") !== false) {
                    $cat_class = "cat-rx";
                    $cat_label = "Prescription Needed";
                } elseif (strpos($cat_lower, "wellness") !== false) {
                    $cat_class = "cat-wellness";
                } elseif (strpos($cat_lower, "personal") !== false) {
                    $cat_class = "cat-care";
                }
        ?>
            <div class="col-md-4 col-lg-3">
                <div class="product-card p-3 h-100 d-flex flex-column">
                    <?php if ($img) { ?>
                        <img src="<?php echo htmlspecialchars($img); ?>" class="product-img w-100 rounded mb-2" alt="">
                    <?php } else { ?>
                        <div class="product-img-placeholder d-flex align-items-center justify-content-center rounded mb-2">
                            <i class="bi bi-capsule"></i>
                        </div>
                    <?php } ?>

                    <span class="cat-badge <?php echo $cat_class; ?>">
                        <?php echo htmlspecialchars($cat_label); ?>
                    </span>
                    <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($p['name']); ?></h6>
                    <p class="fw-bold mb-1" style="color:#2563a8;">
                        Rs. <?php echo number_format($p['price'], 2); ?>
                    </p>
                    <div class="mb-2"><?php echo stock_badge($p['stock']); ?></div>
                    <a href="product.php?id=<?php echo (int)$p['product_id']; ?>"
                       class="btn btn-outline-primary btn-sm mt-auto">View Details</a>
                </div>
            </div>
        <?php
            }
        } else {
        ?>
            <div class="col-12">
                <div class="alert alert-warning">No products found.</div>
            </div>
        <?php } ?>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
