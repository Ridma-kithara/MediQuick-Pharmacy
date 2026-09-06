<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . "/functions.php";

// Base path for links (works from admin/ and staff/ folders too)
if (!isset($base)) {
    $script = $_SERVER['SCRIPT_NAME'];
    if (strpos($script, '/admin/') !== false || strpos($script, '/staff/') !== false) {
        $base = "../";
    } else {
        $base = "";
    }
}

$cart_count = get_cart_count();
if (!isset($page_title)) {
    $page_title = "MediQuick Pharmacy";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> | MediQuick</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?php echo $base; ?>assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-mq sticky-top">
    <div class="container">
        <a class="navbar-brand" href="<?php echo $base; ?>index.php">
            <span style="color:#0ea5e9;">+</span> MediQuick <span class="brand-sub">Pharmacy</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base; ?>index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base; ?>products.php">Products</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base; ?>health-tips.php">Health Tips</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base; ?>about.php">About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base; ?>contact.php">Contact</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base; ?>faq.php">FAQs</a>
                </li>

                <?php if (is_logged_in() && has_role('customer')) { ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base; ?>orders.php">My Orders</a>
                </li>
                <?php } ?>

                <?php if (is_logged_in() && has_role('staff')) { ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base; ?>staff/dashboard.php">Staff Panel</a>
                </li>
                <?php } ?>

                <?php if (is_logged_in() && has_role('admin')) { ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base; ?>admin/dashboard.php">Admin Panel</a>
                </li>
                <?php } ?>
            </ul>

            <ul class="navbar-nav align-items-lg-center">
                <?php if (is_logged_in()) { ?>

                    <?php if (has_role('customer')) { ?>
                    <li class="nav-item me-2">
                        <a class="nav-link" href="<?php echo $base; ?>cart.php">
                            <i class="bi bi-cart3"></i> Cart
                            <?php if ($cart_count > 0) { ?>
                                (<?php echo $cart_count; ?>)
                            <?php } ?>
                        </a>
                    </li>
                    <?php } ?>

                    <li class="nav-item d-flex align-items-center">
                        <span class="welcome-text d-none d-lg-inline">
                            Hi, <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                        </span>
                        <a href="<?php echo $base; ?>profile.php" class="nav-link">Profile</a>
                        <a href="<?php echo $base; ?>logout.php" class="btn btn-logout">Logout</a>
                    </li>

                <?php } else { ?>
                    <li class="nav-item me-2">
                        <a class="nav-link" href="<?php echo $base; ?>login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-gold btn-sm" href="<?php echo $base; ?>signup.php">Sign Up</a>
                    </li>
                <?php } ?>
            </ul>
        </div>
    </div>
</nav>

<main>
