<?php

// HEALTH TIPS PAGE


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "includes/db.php";
require_once "includes/functions.php";

$page_title = "Health Tips";
require_once "includes/header.php";
?>

<section class="health-tips py-5">
    <div class="container">
        <h1 class="section-title">Health Tips</h1>
        <p class="section-sub">Simple advice from our pharmacists to help you stay well.</p>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="tip-card">
                    <h5>Take antibiotics exactly as prescribed</h5>
                    <p>Finish the full course even if you feel better, to prevent antibiotic resistance.</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="tip-card">
                    <h5>Store medicines correctly</h5>
                    <p>Keep tablets in a cool, dry place away from direct sunlight and out of reach of children.</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="tip-card">
                    <h5>Check for drug interactions</h5>
                    <p>Tell your pharmacist about every medicine you take, including supplements, before starting a new one.</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="tip-card">
                    <h5>Never share prescription medicine</h5>
                    <p>A medicine prescribed for one person can be unsafe for another, even with similar symptoms.</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="tip-card">
                    <h5>Check expiry dates</h5>
                    <p>Do not use medicines after the expiry date printed on the pack. Return expired stock safely.</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="tip-card">
                    <h5>Follow dosage instructions</h5>
                    <p>Taking more than the recommended dose will not make you better faster and can be harmful.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once "includes/footer.php"; ?>
