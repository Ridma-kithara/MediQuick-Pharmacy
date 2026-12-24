<?php

// FAQ PAGE
// Frequently asked questions


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

$page_title = "FAQs";
require_once "includes/header.php";

// Simple FAQ list (no database needed for student project)
$faqs = array(
    array(
        "q" => "Do I need an account to order?",
        "a" => "Yes. Please sign up and verify your email with the OTP code before placing an order."
    ),
    array(
        "q" => "When do I need to upload a prescription?",
        "a" => "Only for medicines marked as Prescription (Rx). Over-the-counter items like Paracetamol do not need a prescription."
    ),
    array(
        "q" => "How do I receive the login OTP?",
        "a" => "After login or sign up, a 6-digit code is sent to your email. For local XAMPP testing only, set MEDIQUICK_DEV_MODE=1 and check the git-ignored storage/otp_log.txt file."
    ),
    array(
        "q" => "What payment methods are available?",
        "a" => "You can pay by card (mock payment form) or choose Cash on Delivery."
    ),
    array(
        "q" => "Can I cancel an order?",
        "a" => "Yes. If your order status is still Pending, you can cancel it from the My Orders page."
    ),
    array(
        "q" => "How long does delivery take?",
        "a" => "We aim for same-day delivery within Kurunegala city limits for orders placed before 3 PM."
    ),
    array(
        "q" => "What if a product is out of stock?",
        "a" => "Out of Stock items cannot be added to the cart. Low stock items show how many are left."
    )
);
?>

<div class="container py-5">
    <h1 class="section-title text-start mb-2">Frequently Asked Questions</h1>
    <p class="text-muted mb-4">Quick answers about ordering on MediQuick.</p>

    <div class="accordion" id="faqAccordion">
        <?php foreach ($faqs as $i => $faq) { ?>
        <div class="accordion-item mb-2 border rounded">
            <h2 class="accordion-header">
                <button class="accordion-button <?php if ($i > 0) echo 'collapsed'; ?>" type="button"
                        data-bs-toggle="collapse" data-bs-target="#faq<?php echo $i; ?>">
                    <?php echo htmlspecialchars($faq['q']); ?>
                </button>
            </h2>
            <div id="faq<?php echo $i; ?>" class="accordion-collapse collapse <?php if ($i == 0) echo 'show'; ?>"
                 data-bs-parent="#faqAccordion">
                <div class="accordion-body">
                    <?php echo htmlspecialchars($faq['a']); ?>
                </div>
            </div>
        </div>
        <?php } ?>
    </div>

    <p class="mt-4">
        Still need help? <a href="contact.php">Contact us</a>
    </p>
</div>

<?php require_once "includes/footer.php"; ?>
