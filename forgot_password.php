<?php

// FORGOT PASSWORD
// User enters email - we send OTP - then reset password page


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

if (is_logged_in()) {
    redirect("index.php");
}

$error = "";
$success = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = clean_input($_POST['email'] ?? "");

    if ($email == "") {
        $error = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $safe_email = mysqli_real_escape_string($conn, $email);
        $result = mysqli_query($conn, "SELECT user_id, full_name FROM users WHERE email = '$safe_email'");
        $user = mysqli_fetch_assoc($result);

        if (!$user) {
            // Do not reveal if email exists - same message (simple security)
            $error = "If this email is registered, an OTP has been sent.";
            // Still show tip for student testing
        } else {
            $otp_code = generate_otp();
            $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));
            $uid = (int)$user['user_id'];

            mysqli_query($conn, "UPDATE users SET verification_code = '$otp_code', code_expiry = '$expiry' WHERE user_id = $uid");
            send_otp_email($email, $user['full_name'], $otp_code);

            $_SESSION['reset_user_id'] = $uid;
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_name'] = $user['full_name'];

            redirect("reset_password.php");
        }
    }
}

$page_title = "Forgot Password";
require_once "includes/header.php";
?>

<div class="container page-section">
    <div class="auth-card card p-4 shadow-sm">
        <h2 class="text-center mb-1">Forgot Password</h2>
        <p class="text-center text-muted small mb-4">
            Enter your email. We will send a 6-digit OTP to reset your password.
        </p>

        <?php if ($error != "") { ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php } ?>
        <?php if ($success != "") { ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php } ?>

        <form method="POST" action="forgot_password.php" id="forgotForm">
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" class="form-control" name="email" id="email"
                       value="<?php echo htmlspecialchars($email); ?>" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Send OTP</button>
        </form>

        <p class="text-center mt-3 mb-0 small">
            <a href="login.php">Back to Login</a>
        </p>
    </div>
</div>

<script>
document.getElementById("forgotForm").addEventListener("submit", function (e) {
    var email = document.getElementById("email");
    var emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRe.test(email.value.trim())) {
        e.preventDefault();
        email.classList.add("is-invalid");
    }
});
</script>

<?php require_once "includes/footer.php"; ?>
