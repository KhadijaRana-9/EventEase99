<?php
require_once __DIR__ . "/../includes/functions.php";
require_role("customer");

$uid = current_user_id();
$today = date("Y-m-d");
$upcoming = db_find("bookings", ["userId" => $uid, "status" => "confirmed", "eventDate" => ['$gte' => $today]], ["sort" => ["eventDate" => 1], "limit" => 5]);
$pending = db_find("bookings", ["userId" => $uid, "status" => "pending", "eventDate" => ['$gte' => $today]], ["sort" => ["createdAt" => -1]]);
$all = db_find("bookings", ["userId" => $uid], ["projection" => ["status" => 1, "quantity" => 1, "totalAmount" => 1, "eventDate" => 1]]);
$spent = 0; $tickets = 0; $attended = 0;
foreach ($all as $b) {
    if ($b["status"] === "confirmed") {
        $spent += $b["totalAmount"];
        $tickets += $b["quantity"];
        if ($b["eventDate"] < $today) $attended++;
    }
}
$suggested = db_find("events", public_event_filter(), ["sort" => ["eventDate" => 1], "limit" => 3]);

$page_title = "Hello, " . explode(" ", $_SESSION["name"])[0];
$active = "dashboard";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="stat-grid">
    <div class="stat"><div class="ico"><?= icon("ticket") ?></div><div><b><?= count($upcoming) ?></b><span>Upcoming events</span></div></div>
    <div class="stat"><div class="ico amber"><?= icon("clock") ?></div><div><b><?= count($pending) ?></b><span>Awaiting payment</span></div></div>
    <div class="stat"><div class="ico green"><?= icon("check") ?></div><div><b><?= $tickets ?></b><span>Tickets booked</span></div></div>
    <div class="stat"><div class="ico navy"><?= icon("money") ?></div><div><b><?= money($spent) ?></b><span>Total spent</span></div></div>
</div>

<?php if ($pending): ?>
    <div class="alert alert-info">You have <?= count($pending) ?> booking(s) waiting for payment. Seats are only reserved after payment.
        <a href="<?= url("customer/checkout.php?id=" . sid($pending[0])) ?>">Pay now</a></div>
<?php endif; ?>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h3>Your next events</h3><a class="btn btn-ghost btn-sm" href="<?= url("customer/bookings.php") ?>">All bookings</a></div>
        <?php if (!$upcoming): ?>
            <div class="empty-state"><h3>No upcoming tickets</h3><p>Find something to look forward to.</p><a class="btn" href="<?= url("events.php") ?>">Browse events</a></div>
        <?php endif; ?>
        <?php foreach ($upcoming as $b): ?>
            <div class="list-row">
                <div><b><?= e($b["eventTitle"]) ?></b><br><span class="muted small"><?= nice_date($b["eventDate"]) ?> &middot; <?= (int)$b["quantity"] ?> ticket(s) &middot; <?= e($b["reference"]) ?></span></div>
                <a class="btn btn-light btn-sm" href="<?= url("customer/ticket.php?id=" . sid($b)) ?>">E-ticket</a>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="card">
        <h3>You might like</h3>
        <?php foreach ($suggested as $ev): ?>
            <div class="list-row">
                <div class="cell-title"><img src="<?= e(img_url($ev["image"])) ?>" alt=""><div><b><?= e($ev["title"]) ?></b><span class="muted small"><?= nice_date($ev["eventDate"]) ?> &middot; <?= e($ev["city"]) ?></span></div></div>
                <a class="btn btn-ghost btn-sm" href="<?= url("event-details.php?id=" . sid($ev)) ?>">View</a>
            </div>
        <?php endforeach; ?>
        <?php if ($attended): ?><p class="hint" style="margin-top:12px">You attended <?= $attended ?> event(s). You can review them from <a href="<?= url("customer/bookings.php?show=past") ?>">past bookings</a>.</p><?php endif; ?>
    </div>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
