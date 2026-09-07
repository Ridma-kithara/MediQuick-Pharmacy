<?php

// ABOUT PAGE


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

$page_title = "About Us";
require_once "includes/header.php";
?>

<div class="container py-5">
    <h1 class="section-title text-start mb-3">About MediQuick Pharmacy</h1>
    <p class="text-muted mb-4">Your trusted online pharmacy in Kurunegala, Sri Lanka.</p>

    <div class="row g-4">
        <div class="col-md-8">
            <div class="card p-4">
                <h4 style="color:#0c3b36;">Who we are</h4>
                <p>
                    MediQuick Pharmacy is an online pharmacy service based in Kurunegala.
                    We help customers order genuine over-the-counter and prescription medicines
                    from home, with safe delivery across the city.
                </p>

                <h4 style="color:#0c3b36;" class="mt-3">Our mission</h4>
                <p>
                    To make quality medicines easy to access, while keeping safety first —
                    including prescription checks by our pharmacy staff before restricted
                    medicines are approved.
                </p>

                <h4 style="color:#0c3b36;" class="mt-3">What we offer</h4>
                <ul>
                    <li>Genuine, pharmacist-verified medicines</li>
                    <li>Upload prescriptions for restricted drugs</li>
                    <li>Secure login with email OTP verification</li>
                    <li>Same-day delivery across Kurunegala</li>
                    <li>Order tracking and digital receipts</li>
                </ul>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4" style="background:#0c3b36;color:#fff;">
                <h5 class="text-white">Visit / Contact</h5>
                <p class="mb-1">No. 24, Main Street</p>
                <p class="mb-1">Kurunegala, Sri Lanka</p>
                <p class="mb-1">Phone: 037 222 1234</p>
                <p class="mb-1">Email: care@mediquick.lk</p>
                <p class="mb-0">Open: 8.00 AM – 9.00 PM Daily</p>
                <a href="contact.php" class="btn btn-gold mt-3">Contact Us</a>
            </div>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
