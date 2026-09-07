<?php

// MY PROFILE PAGE


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

if (!is_logged_in()) {
    redirect("login.php");
}

$user_id = (int)$_SESSION['user_id'];
$error = "";
$success = "";

$res = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
$user = mysqli_fetch_assoc($res);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = clean_input($_POST['full_name'] ?? "");
    $phone = clean_input($_POST['phone'] ?? "");
    $address = clean_input($_POST['address'] ?? "");
    $new_pass = $_POST['new_password'] ?? "";

    if ($full_name === "") {
        $error = "Name cannot be empty.";
    } elseif ($phone !== "" && !preg_match('/^[0-9+\-\s]{7,15}$/', $phone)) {
        $error = "Enter a valid phone number.";
    } else {
        $safe_name = mysqli_real_escape_string($conn, $full_name);
        $safe_phone = mysqli_real_escape_string($conn, $phone);
        $safe_addr = mysqli_real_escape_string($conn, $address);

        mysqli_query($conn, "UPDATE users SET full_name = '$safe_name', phone = '$safe_phone', address = '$safe_addr' WHERE user_id = $user_id");

        if ($new_pass !== "") {
            if (strlen($new_pass) < 6) {
                $error = "New password must be at least 6 characters.";
            } else {
                $hash = password_hash($new_pass, PASSWORD_DEFAULT);
                mysqli_query($conn, "UPDATE users SET password = '$hash' WHERE user_id = $user_id");
            }
        }

        if ($error === "") {
            $_SESSION['full_name'] = $full_name;
            $success = "Profile updated successfully.";
            $user['full_name'] = $full_name;
            $user['phone'] = $phone;
            $user['address'] = $address;
        }
    }
}

$page_title = "My Profile";
require_once "includes/header.php";
?>

<section class="page-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="card form-card">
                    <div class="card-body p-4 p-md-5">
                        <h2 class="mb-2">My Profile</h2>
                        <p class="text-muted mb-4">Update your account details below.</p>

                        <?php if ($error) { ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php } ?>
                        <?php if ($success) { ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php } ?>

                        <form method="POST" id="profileForm" novalidate>
                            <div class="mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="full_name" id="full_name" class="form-control"
                                       value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                <div class="invalid-feedback">Name must be letters only (2+ characters).</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email (cannot change)</label>
                                <input type="email" class="form-control"
                                       value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" id="phone" class="form-control"
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                       placeholder="07X XXX XXXX">
                                <div class="invalid-feedback">Enter a valid phone (7-15 digits).</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <textarea name="address" id="address" class="form-control" rows="2"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                <div class="invalid-feedback">Address is too short.</div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">New Password (leave blank to keep)</label>
                                <div class="password-wrap">
                                    <input type="password" name="new_password" id="new_password" class="form-control" minlength="6">
                                    <button type="button" class="password-toggle" title="Show password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback">Password must be at least 6 characters.</div>
                            </div>
                            <button type="submit" class="btn btn-primary px-4">Save Changes</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.getElementById("profileForm").addEventListener("submit", function (e) {
    var ok = true;
    var name = document.getElementById("full_name");
    var phone = document.getElementById("phone");
    var addr = document.getElementById("address");
    var pass = document.getElementById("new_password");
    [name, phone, addr, pass].forEach(function (el) { el.classList.remove("is-invalid"); });
    if (!/^[A-Za-z\s]{2,100}$/.test(name.value.trim())) {
        name.classList.add("is-invalid"); ok = false;
    }
    if (phone.value.trim() !== "" && !/^[0-9+\-\s]{7,15}$/.test(phone.value.trim())) {
        phone.classList.add("is-invalid"); ok = false;
    }
    if (addr.value.trim() !== "" && addr.value.trim().length < 5) {
        addr.classList.add("is-invalid"); ok = false;
    }
    if (pass.value !== "" && pass.value.length < 6) {
        pass.classList.add("is-invalid"); ok = false;
    }
    if (!ok) e.preventDefault();
});
</script>

<?php require_once "includes/footer.php"; ?>
