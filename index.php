<?php
// ============================================================
// HOME PAGE
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

$page_title = "Home";
require_once "includes/header.php";

// Get a few products to show as "Popular"
$featured = mysqli_query($conn, "SELECT * FROM products ORDER BY product_id ASC LIMIT 6");
?>

<!-- Hero Section -->
<section class="hero-mq">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="hero-badge">Kurunegala's trusted online pharmacy</span>
                <h1>Your medicines,<br>delivered safely to<br>your door.</h1>
                <p class="lead">
                    Browse prescription and over-the-counter medicines, upload
                    your prescription, and get fast, secure delivery from
                    MediQuick Pharmacy.
                </p>
                <a href="products.php" class="btn btn-gold">Browse Products</a>
            </div>
            <div class="col-lg-5">
                <ul class="hero-features mb-0">
                    <li>Genuine, pharmacist-verified medicines</li>
                    <li>Upload prescriptions for restricted drugs</li>
                    <li>Secure account login with email verification</li>
                    <li>Same-day delivery across Kurunegala</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- Popular Products -->
<section class="py-5">
    <div class="container">
        <h2 class="section-title">Popular Products</h2>
        <p class="section-sub">A sample of the medicines and wellness products available on MediQuick.</p>

        <div class="row g-4">
            <?php
            while ($p = mysqli_fetch_assoc($featured)) {
                $img = product_image($p['image'] ?? '');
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
            <div class="col-md-4">
                <div class="product-card p-3 h-100 d-flex flex-column">
                    <?php if ($img) { ?>
                        <img src="<?php echo htmlspecialchars($img); ?>" class="product-img w-100 rounded mb-2" alt="">
                    <?php } else { ?>
                        <div class="product-img-placeholder d-flex align-items-center justify-content-center rounded mb-2">
                            <i class="bi bi-capsule"></i>
                        </div>
                    <?php } ?>
                    <span class="cat-badge <?php echo $cat_class; ?>"><?php echo htmlspecialchars($cat_label); ?></span>
                    <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($p['name']); ?></h6>
                    <p class="small text-muted mb-2 flex-grow-1">
                        <?php echo htmlspecialchars(substr($p['description'] ?? '', 0, 80)); ?>
                    </p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold" style="color:#2563a8;">
                            Rs. <?php echo number_format($p['price'], 2); ?>
                        </span>
                        <?php echo stock_badge($p['stock']); ?>
                    </div>
                    <a href="product.php?id=<?php echo $p['product_id']; ?>"
                       class="btn btn-outline-primary btn-sm mt-2">View Details</a>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
</section>

<!-- Health Tips -->
<section class="health-tips" id="health-tips">
    <div class="container">
        <h2 class="section-title">Health Tips</h2>
        <p class="section-sub">Simple advice from our pharmacists to help you stay well.</p>
        <div class="row g-4">
            <div class="col-md-6">
                <div class="tip-card">
                    <h5>Take antibiotics exactly as prescribed</h5>
                    <p>Finish the full course even if you feel better, to prevent antibiotic resistance.</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="tip-card">
                    <h5>Store medicines correctly</h5>
                    <p>Keep tablets in a cool, dry place away from direct sunlight and out of reach of children.</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="tip-card">
                    <h5>Check for drug interactions</h5>
                    <p>Tell your pharmacist about every medicine you take, including supplements, before starting a new one.</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="tip-card">
                    <h5>Never share prescription medicine</h5>
                    <p>A medicine prescribed for one person can be unsafe for another, even with similar symptoms.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once "includes/footer.php"; ?>
