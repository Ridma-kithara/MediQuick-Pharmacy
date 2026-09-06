<?php

// CONTACT US PAGE


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

$error = "";
$success = "";
$name = "";
$email = "";
$subject = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = clean_input($_POST['name'] ?? "");
    $email = clean_input($_POST['email'] ?? "");
    $subject = clean_input($_POST['subject'] ?? "");
    $message = clean_input($_POST['message'] ?? "");

    if ($name === "" || $email === "" || $message === "") {
        $error = "Please fill all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address.";
    } else {
        $uid = is_logged_in() ? (int)$_SESSION['user_id'] : "NULL";
        $safe_name = mysqli_real_escape_string($conn, $name);
        $safe_email = mysqli_real_escape_string($conn, $email);
        $safe_sub = mysqli_real_escape_string($conn, $subject);
        $safe_msg = mysqli_real_escape_string($conn, $message);

        $sql = "INSERT INTO inquiries (user_id, name, email, subject, message)
                VALUES ($uid, '$safe_name', '$safe_email', '$safe_sub', '$safe_msg')";
        if (mysqli_query($conn, $sql)) {
            $success = "Thank you! Your message has been sent.";
            $name = $email = $subject = $message = "";
        } else {
            $error = "Could not send message. Try again later.";
        }
    }
}

$page_title = "Contact Us";
require_once "includes/header.php";
?>

<section class="page-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="card form-card">
                    <div class="card-body p-4 p-md-5">
                        <h2 class="mb-2">Contact Us</h2>
                        <p class="text-muted mb-4">Have a question? Send us a message.</p>

                        <?php if ($error) { ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php } ?>
                        <?php if ($success) { ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php } ?>

                        <form method="POST" id="contactForm" novalidate>
                            <div class="mb-3">
                                <label class="form-label">Name</label>
                                <input type="text" name="name" id="c_name" class="form-control"
                                       value="<?php echo htmlspecialchars($name ?: ($_SESSION['full_name'] ?? '')); ?>" required>
                                <div class="invalid-feedback">Enter a valid name (letters only).</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" id="c_email" class="form-control"
                                       value="<?php echo htmlspecialchars($email); ?>" required>
                                <div class="invalid-feedback">Enter a valid email address.</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Subject</label>
                                <input type="text" name="subject" class="form-control"
                                       value="<?php echo htmlspecialchars($subject); ?>">
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Message</label>
                                <textarea name="message" id="c_message" class="form-control" rows="4" required><?php echo htmlspecialchars($message); ?></textarea>
                                <div class="invalid-feedback">Message must be at least 10 characters.</div>
                            </div>
                            <button type="submit" class="btn btn-primary px-4">Send Message</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.getElementById("contactForm").addEventListener("submit", function (e) {
    var ok = true;
    var name = document.getElementById("c_name");
    var email = document.getElementById("c_email");
    var msg = document.getElementById("c_message");
    [name, email, msg].forEach(function (el) { el.classList.remove("is-invalid"); });
    if (!/^[A-Za-z\s]{2,100}$/.test(name.value.trim())) {
        name.classList.add("is-invalid"); ok = false;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
        email.classList.add("is-invalid"); ok = false;
    }
    if (msg.value.trim().length < 10) {
        msg.classList.add("is-invalid"); ok = false;
    }
    if (!ok) e.preventDefault();
});
</script>

<?php require_once "includes/footer.php"; ?>
