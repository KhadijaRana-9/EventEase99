<?php
/* E-ticket (printable). Only the owner of a confirmed booking can open it. */
require_once __DIR__ . "/../includes/functions.php";
require_role("customer");

$id = oid(get_str("id", 30));
$b = $id ? db_find_one("bookings", ["_id" => $id, "userId" => current_user_id(), "status" => "confirmed"]) : null;
if (!$b) {
    flash("error", "No ticket found. Tickets exist only for confirmed bookings.");
    redirect("customer/bookings.php");
}
$event = db_find_one("events", ["_id" => oid($b["eventId"])]);
$org = db_find_one("tenants", ["_id" => oid($b["tenantId"])]);
$payment = db_find_one("payments", ["bookingId" => sid($b), "status" => ['$in' => ["success", "refund_pending"]]]);

$page_title = "E-ticket " . $b["reference"];
$active = "bookings";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="ticket">
    <div class="ticket-main">
        <span class="badge badge-purple"><?= e($event["categoryName"] ?? "Event") ?></span>
        <h2 style="margin-top:10px"><?= e($b["eventTitle"]) ?></h2>
        <p class="muted">by <?= e($org["name"] ?? "") ?></p>
        <div class="ticket-grid">
            <div><small>Date</small><b><?= date("D, d M Y", strtotime($b["eventDate"])) ?></b></div>
            <div><small>Time</small><b><?= nice_time($event["startTime"] ?? "") ?></b></div>
            <div><small>Venue</small><b><?= e($event["venueName"] ?? "") ?>, <?= e($event["city"] ?? "") ?></b></div>
            <div><small>Name on tickets</small><b><?= e($b["attendeeName"]) ?></b></div>
            <div><small>Tickets</small><b><?= (int)$b["quantity"] ?></b></div>
            <div><small>Total paid</small><b><?= money($b["totalAmount"]) ?></b></div>
            <div><small>Payment</small><b><?= $payment ? e(ucfirst($payment["method"])) . " &middot; " . e($payment["transactionRef"]) : "-" ?></b></div>
            <div><small>Booked on</small><b><?= nice_date($b["createdAt"]) ?></b></div>
        </div>
        <p class="hint" style="margin-top:16px">Demo payment: no real money was charged.</p>
    </div>
    <div class="ticket-stub">
        <small>Booking reference</small>
        <div class="ref"><?= e($b["reference"]) ?></div>
        <svg class="qr" viewBox="0 0 21 21" aria-hidden="true">
            <?php
            // Decorative code pattern made from the reference (not a scannable QR code).
            $hash = hash("sha256", $b["reference"]);
            for ($i = 0; $i < 441; $i++) {
                $x = $i % 21;
                $y = intdiv($i, 21);
                $inCorner = ($x < 7 && $y < 7) || ($x > 13 && $y < 7) || ($x < 7 && $y > 13);
                if (!$inCorner && hexdec($hash[$i % 64]) % 2 === 0) {
                    echo '<rect x="' . $x . '" y="' . $y . '" width="1" height="1" fill="#141a33"/>';
                }
            }
            // three corner squares, like a real QR code
            foreach ([[0, 0], [14, 0], [0, 14]] as [$cx, $cy]) {
                echo '<rect x="' . ($cx + .5) . '" y="' . ($cy + .5) . '" width="6" height="6" fill="none" stroke="#141a33"/>';
                echo '<rect x="' . ($cx + 2) . '" y="' . ($cy + 2) . '" width="3" height="3" fill="#141a33"/>';
            }
            ?>
        </svg>
        <small>Show this reference at the entrance</small>
    </div>
</div>
<div class="no-print" style="text-align:center;margin-top:22px">
    <button class="btn" onclick="window.print()">Print ticket</button>
    <a class="btn btn-ghost" href="<?= url("customer/bookings.php") ?>">Back to bookings</a>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
