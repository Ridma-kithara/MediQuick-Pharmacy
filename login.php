<?php
// ============================================================
// LOGIN PAGE
// Uses POST method. After correct password, sends OTP email.
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

// If already logged in, go home
if (is_logged_in()) {
    redirect("index.php");
}

$error = "";
$email = "";

// Form submitted with POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = clean_input($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";

    // Basic validation
    if ($email == "") {
        $error = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif ($password == "") {
        $error = "Password is required.";
    } else {
        // Look up user in database
        $safe_email = mysqli_real_escape_string($conn, $email);
        $sql = "SELECT user_id, full_name, password, role FROM users WHERE email = '$safe_email'";
        $result = mysqli_query($conn, $sql);
        $user = mysqli_fetch_assoc($result);

        // Check password
        if ($user && password_verify($password, $user['password'])) {

            // Create OTP and save in database
            $otp_code = generate_otp();
            $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));
            $uid = (int)$user['user_id'];

            mysqli_query($conn, "UPDATE users SET verification_code = '$otp_code', code_expiry = '$expiry' WHERE user_id = $uid");

            // Send OTP to email (and log file in DEV_MODE)
            send_otp_email($email, $user['full_name'], $otp_code);

            // Save pending login in session
            $_SESSION['pending_user_id'] = $uid;
            $_SESSION['pending_name'] = $user['full_name'];
            $_SESSION['pending_role'] = $user['role'];
            $_SESSION['pending_email'] = $email;

            redirect("verify.php");
        } else {
            $error = "Incorrect email or password.";
        }
    }
}

$page_title = "Login";
require_once "includes/header.php";
?>

<div class="container page-section">
    <div class="auth-card card p-4 shadow-sm">
        <h2 class="text-center mb-1">Login</h2>
        <p class="text-center text-muted small mb-4">Enter your details to continue</p>

        <?php if ($error != "") { ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php } ?>

        <!-- Login form uses POST method -->
        <form method="POST" action="login.php" id="loginForm">
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" class="form-control" name="email" id="email"
                       value="<?php echo htmlspecialchars($email); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="password-wrap">
                    <input type="password" class="form-control" name="password" id="password" required>
                    <button type="button" class="password-toggle" title="Show password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
            <div class="text-end mb-3">
                <a href="forgot_password.php" class="small">Forgot Password?</a>
            </div>
            <button type="submit" class="btn btn-primary w-100">Login</button>
        </form>

        <p class="text-center mt-3 mb-0 small">
            Don't have an account? <a href="signup.php">Sign up here</a>
        </p>
    </div>
</div>

<script>
// Simple JS validation with regex
document.getElementById("loginForm").addEventListener("submit", function (e) {
    var email = document.getElementById("email");
    var pass = document.getElementById("password");
    var emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    var ok = true;

    if (!emailRe.test(email.value.trim())) {
        email.classList.add("is-invalid");
        ok = false;
    } else {
        email.classList.remove("is-invalid");
    }

    if (pass.value == "") {
        pass.classList.add("is-invalid");
        ok = false;
    } else {
        pass.classList.remove("is-invalid");
    }

    if (!ok) {
        e.preventDefault();
    }
});
</script>

<?php require_once "includes/footer.php"; ?>
