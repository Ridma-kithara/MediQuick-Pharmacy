<?php
// ============================================================
// HELPER FUNCTIONS
// Small reusable functions used on many pages.
// ============================================================

// Clean user input (remove spaces, prevent XSS)
function clean_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Create a random 6-digit OTP code (e.g. 042917)
function generate_otp()
{
    $number = random_int(0, 999999);
    $code = str_pad($number, 6, "0", STR_PAD_LEFT);
    return $code;
}

// DEV_MODE is opt-in for local testing only: set MEDIQUICK_DEV_MODE=1 in the
// web server environment to write OTP codes to storage/otp_log.txt (git-ignored
// and denied by storage/.htaccess). Never enable this in production.
define("DEV_MODE", getenv("MEDIQUICK_DEV_MODE") === "1");

// Send OTP email (and log to file in DEV_MODE)
function send_otp_email($to_email, $to_name, $otp_code)
{
    $subject = "Your MediQuick Pharmacy Login Code";
    $message  = "Hi " . $to_name . ",\n\n";
    $message .= "Your verification code is: " . $otp_code . "\n";
    $message .= "This code will expire in 10 minutes.\n\n";
    $message .= "- MediQuick Pharmacy Team";
    $headers  = "From: no-reply@mediquick.local\r\n";

    // Try to send real email (may fail on local XAMPP)
    @mail($to_email, $subject, $message, $headers);

    // For local testing only (never enabled in production by default)
    if (DEV_MODE) {
        $log_dir = __DIR__ . "/../storage";
        if (!is_dir($log_dir)) {
            @mkdir($log_dir, 0755, true);
        }
        // Do not store the recipient address in the log file.
        $line = date("Y-m-d H:i:s") . " | OTP: " . $otp_code . "\n";
        @file_put_contents($log_dir . "/otp_log.txt", $line, FILE_APPEND);
    }
}

// Check if user is logged in
function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

// Check user role (customer / staff / admin)
function has_role($role)
{
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Redirect to another page
function redirect($url)
{
    header("Location: " . $url);
    exit;
}

// Count items in the shopping cart session
function get_cart_count()
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    $count = 0;
    foreach ($_SESSION['cart'] as $qty) {
        $count = $count + (int)$qty;
    }
    return $count;
}

// Return HTML badge for stock level
function stock_badge($stock)
{
    $stock = (int)$stock;
    if ($stock <= 0) {
        return '<span class="badge bg-danger">Out of Stock</span>';
    }
    if ($stock <= 10) {
        return '<span class="badge bg-warning text-dark">Only ' . $stock . ' left</span>';
    }
    return '<span class="badge bg-success">In Stock (' . $stock . ')</span>';
}

// Return product image path if file exists, otherwise null
function product_image($path)
{
    if (!empty($path) && file_exists(__DIR__ . "/../" . $path)) {
        return $path;
    }
    return null;
}
?>
