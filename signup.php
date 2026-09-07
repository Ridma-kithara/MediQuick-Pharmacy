<?php
// ============================================================
// SIGN UP PAGE
// Creates account (POST), then sends OTP for email verification.
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

if (is_logged_in()) {
    redirect("index.php");
}

$error = "";
$full_name = "";
$email = "";
$phone = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = clean_input($_POST['full_name'] ?? "");
    $email = clean_input($_POST['email'] ?? "");
    $phone = clean_input($_POST['phone'] ?? "");
    $password = $_POST['password'] ?? "";
    $confirm_password = $_POST['confirm_password'] ?? "";

    // Server-side validation
    if ($full_name == "") {
        $error = "Full name is required.";
    } elseif ($email == "") {
        $error = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif ($phone != "" && !preg_match('/^[0-9+\-\s]{7,15}$/', $phone)) {
        $error = "Enter a valid phone number.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password != $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if email already exists
        $safe_email = mysqli_real_escape_string($conn, $email);
        $check = mysqli_query($conn, "SELECT user_id FROM users WHERE email = '$safe_email'");

        if (mysqli_num_rows($check) > 0) {
            $error = "This email is already registered. Please login.";
        } else {
            // Insert new user (not verified yet)
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $safe_name = mysqli_real_escape_string($conn, $full_name);
            $safe_phone = mysqli_real_escape_string($conn, $phone);

            $sql = "INSERT INTO users (full_name, email, password, phone, role, is_verified)
                    VALUES ('$safe_name', '$safe_email', '$hashed', '$safe_phone', 'customer', 0)";

            if (mysqli_query($conn, $sql)) {
                $new_id = mysqli_insert_id($conn);

                // Generate and send OTP
                $otp_code = generate_otp();
                $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));
                mysqli_query($conn, "UPDATE users SET verification_code = '$otp_code', code_expiry = '$expiry' WHERE user_id = $new_id");
                send_otp_email($email, $full_name, $otp_code);

                // Pending session until OTP is verified
                $_SESSION['pending_user_id'] = $new_id;
                $_SESSION['pending_name'] = $full_name;
                $_SESSION['pending_role'] = 'customer';
                $_SESSION['pending_email'] = $email;

                redirect("verify.php");
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

$page_title = "Sign Up";
require_once "includes/header.php";
?>

<div class="container page-section">
    <div class="auth-card card p-4 shadow-sm">
        <h2 class="text-center mb-1">Create Account</h2>
        <p class="text-center text-muted small mb-4">Sign up and verify your email with OTP</p>

        <?php if ($error != "") { ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php } ?>

        <!-- Sign up form uses POST method -->
        <form method="POST" action="signup.php" id="signupForm">
            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" class="form-control" name="full_name" id="full_name"
                       value="<?php echo htmlspecialchars($full_name); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" class="form-control" name="email" id="email"
                       value="<?php echo htmlspecialchars($email); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Phone (optional)</label>
                <input type="text" class="form-control" name="phone" id="phone"
                       value="<?php echo htmlspecialchars($phone); ?>" placeholder="07X XXX XXXX">
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="password-wrap">
                    <input type="password" class="form-control" name="password" id="password" required minlength="6">
                    <button type="button" class="password-toggle" title="Show password"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm Password</label>
                <div class="password-wrap">
                    <input type="password" class="form-control" name="confirm_password" id="confirm_password" required>
                    <button type="button" class="password-toggle" title="Show password"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100">Sign Up</button>
        </form>

        <p class="text-center mt-3 mb-0 small">
            Already have an account? <a href="login.php">Login here</a>
        </p>
    </div>
</div>

<script>
// JS validation with regex
document.getElementById("signupForm").addEventListener("submit", function (e) {
    var ok = true;
    var name = document.getElementById("full_name");
    var email = document.getElementById("email");
    var phone = document.getElementById("phone");
    var pass = document.getElementById("password");
    var conf = document.getElementById("confirm_password");

    var nameRe = /^[A-Za-z\s]{2,100}$/;
    var emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    var phoneRe = /^[0-9+\-\s]{7,15}$/;

    [name, email, phone, pass, conf].forEach(function (el) {
        el.classList.remove("is-invalid");
    });

    if (!nameRe.test(name.value.trim())) {
        name.classList.add("is-invalid");
        ok = false;
    }
    if (!emailRe.test(email.value.trim())) {
        email.classList.add("is-invalid");
        ok = false;
    }
    if (phone.value.trim() != "" && !phoneRe.test(phone.value.trim())) {
        phone.classList.add("is-invalid");
        ok = false;
    }
    if (pass.value.length < 6) {
        pass.classList.add("is-invalid");
        ok = false;
    }
    if (pass.value != conf.value) {
        conf.classList.add("is-invalid");
        ok = false;
    }
    if (!ok) {
        e.preventDefault();
    }
});
</script>

<?php require_once "includes/footer.php"; ?>
