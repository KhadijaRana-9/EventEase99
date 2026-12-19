<?php
require_once __DIR__ . "/includes/functions.php";
$page_title = "Help centre";
include __DIR__ . "/includes/header.php";
?>
<section class="page-banner"><div class="container"><h1>Help centre</h1><p>Short answers for guests and event companies.</p></div></section>
<section class="page">
    <div class="container narrow">
        <div class="card">
            <h2>Booking tickets</h2>
            <ol style="margin:12px 0 0 20px">
                <li><a href="<?= url("register.php") ?>">Create an account</a> and log in.</li>
                <li>Open an event from <a href="<?= url("events.php") ?>">Events</a>, choose 1 to 10 tickets and select "Continue to payment".</li>
                <li>Pay by card or mobile wallet. Seats are reserved the moment payment succeeds.</li>
                <li>Your e-ticket with a booking reference appears straight away and in "My bookings".</li>
            </ol>
        </div>
        <div class="card" id="payments">
            <h2>Payments and refunds</h2>
            <p>Payments on this site are a <b>demonstration</b>: no real money is charged and only the last 4 card digits are stored.</p>
            <p>Test values: any 16-digit card with a future expiry works. A card ending in 0000, or wallet number 03000000000, is declined so you can see the failure path.</p>
            <p>You can cancel up to 24 hours before an event. The seats go back on sale and your payment is marked "Refund pending" until the organizer completes it.</p>
        </div>
        <div class="card" id="organizers">
            <h2>For event companies</h2>
            <ol style="margin:12px 0 0 20px">
                <li><a href="<?= url("register-business.php") ?>">Register your business</a>. You get a private workspace and a unique tenant ID immediately.</li>
                <li>Add venues, staff and draft events while the EventEase team reviews your workspace.</li>
                <li>Once active, publish events. Bookings, customers, payments and analytics fill your dashboard automatically.</li>
                <li>Staff accounts only see the events you assign to them and the areas you tick.</li>
            </ol>
            <p style="margin-top:10px">Your data is isolated: other businesses can never see your events, bookings or customers.</p>
        </div>
        <div class="card">
            <h2>Account help</h2>
            <p>Forgot your password? <a href="<?= url("forgot-password.php") ?>">Request a reset link</a>; it works for 30 minutes.</p>
        </div>
    </div>
</section>
<?php include __DIR__ . "/includes/footer.php"; ?>
