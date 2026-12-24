<?php

// RESET PASSWORD
// Enter OTP + new password (after forgot_password.php)


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

if (is_logged_in()) {
    redirect("index.php");
}

// Must come from forgot password flow
if (!isset($_SESSION['reset_user_id'])) {
    redirect("forgot_password.php");
}

$error = "";
$success = "";
$user_id = (int)$_SESSION['reset_user_id'];
$masked_email = "";

if (!empty($_SESSION['reset_email'])) {
    $em = $_SESSION['reset_email'];
    $parts = explode("@", $em);
    if (count($parts) == 2) {
        $n = $parts[0];
        $masked = substr($n, 0, 2) . str_repeat("*", max(1, strlen($n) - 2));
        $masked_email = $masked . "@" . $parts[1];
    } else {
        $masked_email = $em;
    }
}

// Resend OTP
if (isset($_GET['resend']) && $_GET['resend'] == "1") {
    $otp_code = generate_otp();
    $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));
    mysqli_query($conn, "UPDATE users SET verification_code = '$otp_code', code_expiry = '$expiry' WHERE user_id = $user_id");
    send_otp_email($_SESSION['reset_email'], $_SESSION['reset_name'], $otp_code);
    $success = "A new OTP has been sent.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $otp = preg_replace('/\D/', '', $_POST['otp_code'] ?? "");
    $password = $_POST['password'] ?? "";
    $confirm = $_POST['confirm_password'] ?? "";

    if (strlen($otp) != 6) {
        $error = "Enter the 6-digit OTP from your email.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password != $confirm) {
        $error = "Passwords do not match.";
    } else {
        $sql = "SELECT verification_code, code_expiry FROM users WHERE user_id = $user_id";
        $row = mysqli_fetch_assoc(mysqli_query($conn, $sql));

        if (!$row || empty($row['verification_code'])) {
            $error = "No OTP found. Please request again.";
        } elseif (strtotime($row['code_expiry']) < time()) {
            $error = "OTP has expired. Please request a new one.";
        } elseif ($otp != $row['verification_code']) {
            $error = "Incorrect OTP. Please try again.";
        } else {
            // Update password and clear OTP
            $hash = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE users SET password = '$hash', verification_code = NULL, code_expiry = NULL WHERE user_id = $user_id");

            unset($_SESSION['reset_user_id']);
            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_name']);

            $success = "Password updated successfully. You can now login.";
            // Small delay message then link
        }
    }
}

$page_title = "Reset Password";
require_once "includes/header.php";
?>

<div class="container page-section">
    <div class="auth-card card p-4 shadow-sm">
        <h2 class="text-center mb-1">Reset Password</h2>
        <p class="text-center text-muted small mb-4">
            OTP sent to <strong><?php echo htmlspecialchars($masked_email); ?></strong>
        </p>

        <?php if ($error != "") { ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php } ?>
        <?php if ($success != "") { ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
                <?php if (strpos($success, "successfully") !== false) { ?>
                    <br><a href="login.php">Go to Login</a>
                <?php } ?>
            </div>
        <?php } ?>

        <?php if (strpos($success, "successfully") === false) { ?>
        <form method="POST" action="reset_password.php" id="resetForm">
            <div class="mb-3">
                <label class="form-label">OTP Code</label>
                <input type="text" class="form-control otp-input" name="otp_code" id="otp_code"
                       maxlength="6" placeholder="000000" required>
            </div>
            <div class="mb-3">
                <label class="form-label">New Password</label>
                <div class="password-wrap">
                    <input type="password" class="form-control" name="password" id="password" required minlength="6">
                    <button type="button" class="password-toggle" title="Show password"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm New Password</label>
                <div class="password-wrap">
                    <input type="password" class="form-control" name="confirm_password" id="confirm_password" required>
                    <button type="button" class="password-toggle" title="Show password"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100">Reset Password</button>
        </form>

        <p class="text-center mt-3 mb-0 small">
            <a href="reset_password.php?resend=1">Resend OTP</a> |
            <a href="login.php">Back to Login</a>
        </p>

        <?php if (DEV_MODE) { ?>
        <div class="alert alert-secondary mt-3 small mb-0">
            Local testing: with <code>MEDIQUICK_DEV_MODE=1</code> set, open the git-ignored,
            web-denied <code>storage/otp_log.txt</code> to see the OTP.
        </div>
        <?php } ?>
        <?php } ?>
    </div>
</div>

<script>
document.getElementById("resetForm") && document.getElementById("resetForm").addEventListener("submit", function (e) {
    var otp = document.getElementById("otp_code");
    var pass = document.getElementById("password");
    var conf = document.getElementById("confirm_password");
    var ok = true;
    otp.value = otp.value.replace(/\D/g, "");
    if (otp.value.length != 6) { otp.classList.add("is-invalid"); ok = false; }
    if (pass.value.length < 6) { pass.classList.add("is-invalid"); ok = false; }
    if (pass.value != conf.value) { conf.classList.add("is-invalid"); ok = false; }
    if (!ok) e.preventDefault();
});
</script>

<?php require_once "includes/footer.php"; ?>
