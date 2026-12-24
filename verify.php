<?php
// ============================================================
// OTP VERIFICATION PAGE
// User enters the 6-digit code sent to their email.
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

// Must have a pending login/signup
if (!isset($_SESSION['pending_user_id'])) {
    redirect("login.php");
}

$error = "";
$success = "";
$user_id = (int)$_SESSION['pending_user_id'];

// Mask email for display (e.g. ri***@gmail.com)
$masked_email = "";
if (!empty($_SESSION['pending_email'])) {
    $em = $_SESSION['pending_email'];
    $parts = explode("@", $em);
    if (count($parts) == 2) {
        $n = $parts[0];
        $masked = substr($n, 0, 2) . str_repeat("*", max(1, strlen($n) - 2));
        $masked_email = $masked . "@" . $parts[1];
    } else {
        $masked_email = $em;
    }
}

// Resend OTP (GET link)
if (isset($_GET['resend']) && $_GET['resend'] == "1") {
    $last = isset($_SESSION['last_otp_resend']) ? $_SESSION['last_otp_resend'] : 0;
    if (time() - $last < 30) {
        $error = "Please wait 30 seconds before requesting a new code.";
    } else {
        $otp_code = generate_otp();
        $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));
        mysqli_query($conn, "UPDATE users SET verification_code = '$otp_code', code_expiry = '$expiry' WHERE user_id = $user_id");
        send_otp_email($_SESSION['pending_email'], $_SESSION['pending_name'], $otp_code);
        $_SESSION['last_otp_resend'] = time();
        $success = "A new code has been sent to your email.";
    }
}

// Form submitted with POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $entered_code = preg_replace('/\D/', '', $_POST['otp_code'] ?? "");

    if (strlen($entered_code) != 6) {
        $error = "Please enter the 6-digit code sent to your email.";
    } else {
        $sql = "SELECT user_id, full_name, role, verification_code, code_expiry
                FROM users WHERE user_id = $user_id";
        $result = mysqli_query($conn, $sql);
        $row = mysqli_fetch_assoc($result);

        if (!$row || empty($row['verification_code'])) {
            $error = "No code found. Please login again.";
        } elseif (strtotime($row['code_expiry']) < time()) {
            $error = "This code has expired. Please request a new one.";
        } elseif ($entered_code != $row['verification_code']) {
            $error = "Incorrect code. Please check your email and try again.";
        } else {
            // Success - clear OTP and log user in
            mysqli_query($conn, "UPDATE users SET verification_code = NULL, code_expiry = NULL, is_verified = 1 WHERE user_id = $user_id");

            $_SESSION['user_id'] = $user_id;
            $_SESSION['full_name'] = $row['full_name'];
            $_SESSION['role'] = $row['role'];

            unset($_SESSION['pending_user_id']);
            unset($_SESSION['pending_name']);
            unset($_SESSION['pending_role']);
            unset($_SESSION['pending_email']);

            if ($row['role'] == 'staff') {
                redirect("staff/dashboard.php");
            } elseif ($row['role'] == 'admin') {
                redirect("admin/dashboard.php");
            } else {
                redirect("index.php");
            }
        }
    }
}

$page_title = "Verify Email";
require_once "includes/header.php";
?>

<div class="container page-section">
    <div class="auth-card card p-4 shadow-sm">
        <div class="text-center mb-3">
            <i class="bi bi-envelope-check" style="font-size:3rem;color:#0c3b36;"></i>
        </div>
        <h2 class="text-center mb-1">Email Verification</h2>
        <p class="text-center text-muted small mb-4">
            We sent a 6-digit code to<br>
            <strong><?php echo htmlspecialchars($masked_email); ?></strong>
        </p>

        <?php if ($success != "") { ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php } ?>
        <?php if ($error != "") { ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php } ?>

        <!-- OTP form uses POST method -->
        <form method="POST" action="verify.php" id="otpForm">
            <div class="mb-3">
                <label class="form-label">Verification Code</label>
                <input type="text" class="form-control otp-input" name="otp_code" id="otp_code"
                       maxlength="6" placeholder="000000" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Verify &amp; Continue</button>
        </form>

        <p class="text-center mt-3 mb-0 small">
            Didn't get a code?
            <a href="verify.php?resend=1">Resend code</a> |
            <a href="login.php">Back to Login</a>
        </p>

        <?php if (DEV_MODE) { ?>
        <div class="alert alert-secondary mt-3 small mb-0">
            <strong>Local testing:</strong> when <code>MEDIQUICK_DEV_MODE=1</code> is set,
            the OTP is written to the git-ignored, web-denied file <code>storage/otp_log.txt</code>.
            (It is not shown on this page for security.)
        </div>
        <?php } ?>
    </div>
</div>

<script>
document.getElementById("otpForm").addEventListener("submit", function (e) {
    var input = document.getElementById("otp_code");
    var val = input.value.replace(/\D/g, "");
    input.value = val;
    if (val.length != 6) {
        e.preventDefault();
        input.classList.add("is-invalid");
    }
});
document.getElementById("otp_code").addEventListener("input", function () {
    this.value = this.value.replace(/\D/g, "").slice(0, 6);
});
</script>

<?php require_once "includes/footer.php"; ?>
