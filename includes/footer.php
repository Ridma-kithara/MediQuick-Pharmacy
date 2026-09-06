</main>

<footer class="site-footer pt-5 pb-3 mt-auto">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <h5>MediQuick Pharmacy</h5>
                <p class="small mb-0">
                    No. 24, Main Street, Kurunegala, Sri Lanka.<br>
                    Your trusted online pharmacy for fast, safe medicine delivery.
                </p>
            </div>
            <div class="col-md-4">
                <h6>Quick Links</h6>
                <ul class="list-unstyled mb-0">
                    <li><a href="<?php echo $base; ?>index.php">Home</a></li>
                    <li><a href="<?php echo $base; ?>about.php">About</a></li>
                    <li><a href="<?php echo $base; ?>products.php">Products</a></li>
                    <li><a href="<?php echo $base; ?>health-tips.php">Health Tips</a></li>
                    <li><a href="<?php echo $base; ?>faq.php">FAQs</a></li>
                    <li><a href="<?php echo $base; ?>login.php">Login</a></li>
                    <li><a href="<?php echo $base; ?>signup.php">Sign Up</a></li>
                </ul>
            </div>
            <div class="col-md-4">
                <h6>Contact</h6>
                <p class="small mb-1">Phone: 037 222 1234</p>
                <p class="small mb-1">Email: care@mediquick.lk</p>
                <p class="small mb-0">Open: 8.00 AM - 9.00 PM Daily</p>
            </div>
        </div>

        <hr class="mt-4 mb-3">

        <!-- Bottom links: Contact Us + Profile -->
        <div class="text-center footer-bottom-links mb-3">
            <a href="<?php echo $base; ?>contact.php">
                <i class="bi bi-envelope"></i> Contact Us
            </a>
            <span style="color:rgba(255,255,255,0.3);">|</span>
            <a href="<?php echo $base; ?>profile.php">
                <i class="bi bi-person-circle"></i> Profile
            </a>
        </div>

        <p class="text-center small mb-0">
            &copy; <?php echo date("Y"); ?> MediQuick Pharmacy. All rights reserved.
        </p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo $base; ?>assets/js/main.js"></script>
</body>
</html>
