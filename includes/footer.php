<?php forget_input(); ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a class="brand" href="<?= url("index.php") ?>"><?= brand_mark() ?>EventEase</a>
                <p style="margin-top:14px;max-width:36ch">One platform for many event companies. Each business runs its own private workspace; guests discover and book every event in one place.</p>
            </div>
            <div>
                <h4>Attend</h4>
                <a href="<?= url("events.php") ?>">Browse events</a>
                <a href="<?= url("register.php") ?>">Create an account</a>
                <a href="<?= url("customer/bookings.php") ?>">My bookings</a>
            </div>
            <div>
                <h4>Businesses</h4>
                <a href="<?= url("register-business.php") ?>">Register your company</a>
                <a href="<?= url("login.php") ?>">Business login</a>
                <a href="<?= url("help.php#organizers") ?>">Organizer guide</a>
            </div>
            <div>
                <h4>Support</h4>
                <a href="<?= url("help.php") ?>">Help centre</a>
                <a href="<?= url("help.php#payments") ?>">Payments and refunds</a>
                <a href="<?= url("forgot-password.php") ?>">Reset password</a>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date("Y") ?> EventEase. Prices in PKR.</span>
            <span>Payments on this site are simulated for demonstration. No real money is charged.</span>
        </div>
    </div>
</footer>
<script>window.EE_BASE = "<?= BASE_URL ?>";</script>
<script src="<?= url("assets/js/main.js") ?>"></script>
</body>
</html>
