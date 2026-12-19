<?php
/* One booking: details, payments, and actions (confirm, cancel, mark refunded). */
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/booking.php";
require_role("tenant_admin", "staff");
require_permission("bookings");

$id = is_post() ? post_str("id", 30) : get_str("id", 30);
$booking = tenant_find_or_deny("bookings", $id, "tenant/bookings.php");
$eventIds = staff_event_ids();
if ($eventIds !== null && !in_array($booking["eventId"], $eventIds)) {
    flash("error", "This booking belongs to an event that is not assigned to you.");
    redirect("tenant/bookings.php");
}

if (is_post()) {
    verify_csrf();
    $action = post_str("action", 20);
    if ($action === "confirm" && $booking["status"] === "pending") {
        // Payment collected outside the website (e.g. cash at the office)
        $error = confirm_booking($booking);
        if ($error) {
            flash("error", $error);
        } else {
            tenant_insert("payments", [
                "bookingId" => sid($booking), "bookingReference" => $booking["reference"], "userId" => $booking["userId"],
                "eventTitle" => $booking["eventTitle"], "amount" => (float)$booking["totalAmount"], "method" => "cash",
                "walletProvider" => null, "cardLast4" => null, "status" => "success",
                "transactionRef" => "MANUAL-" . strtoupper(bin2hex(random_bytes(4))), "isSimulated" => false,
                "recordedBy" => current_user_id(),
            ]);
            flash("success", "Booking confirmed and the cash payment recorded.");
        }
    } elseif ($action === "cancel" && in_array($booking["status"], ["pending", "confirmed"])) {
        cancel_booking($booking, "business");
        flash("success", "Booking cancelled and the customer notified.");
    } elseif ($action === "refunded") {
        $n = tenant_update("payments", ["bookingId" => sid($booking), "status" => "refund_pending"], ['$set' => ["status" => "refunded", "refundedAt" => now()]], true);
        if ($n) {
            notify($booking["userId"], current_tenant_id(), "refund", "Refund completed", "Your refund for " . $booking["reference"] . " has been processed.", "customer/bookings.php");
            log_activity("refund_completed", $booking["reference"]);
            flash("success", "Refund marked as completed.");
        }
    }
    redirect("tenant/booking-view.php?id=" . sid($booking));
}

$event = tenant_find_one("events", ["_id" => oid($booking["eventId"])]);
$payments = tenant_find("payments", ["bookingId" => sid($booking)], ["sort" => ["createdAt" => -1]]);
$customer = $booking["customerId"] ? tenant_find_one("customers", ["_id" => oid($booking["customerId"])]) : null;

$page_title = "Booking " . $booking["reference"];
$active = "bookings";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="grid-2">
    <div class="card">
        <div class="card-head"><h3><?= e($booking["eventTitle"]) ?></h3><?= badge($booking["status"]) ?></div>
        <dl class="kv">
            <dt>Reference</dt><dd><?= e($booking["reference"]) ?></dd>
            <dt>Event date</dt><dd><?= nice_date($booking["eventDate"]) ?><?= $event ? ", " . nice_time($event["startTime"]) . " at " . e($event["venueName"]) : "" ?></dd>
            <dt>Tickets</dt><dd><?= (int)$booking["quantity"] ?> &times; <?= money($booking["unitPrice"]) ?></dd>
            <dt>Total</dt><dd><?= money($booking["totalAmount"]) ?></dd>
            <dt>Name on tickets</dt><dd><?= e($booking["attendeeName"]) ?> (<?= e($booking["attendeePhone"]) ?>)</dd>
            <dt>Booked on</dt><dd><?= e($booking["createdAt"]) ?></dd>
            <?php if (!empty($booking["confirmedAt"])): ?><dt>Confirmed on</dt><dd><?= e($booking["confirmedAt"]) ?></dd><?php endif; ?>
            <?php if (!empty($booking["cancelledAt"])): ?><dt>Cancelled on</dt><dd><?= e($booking["cancelledAt"]) ?> by <?= e($booking["cancelledBy"] ?? "customer") ?></dd><?php endif; ?>
        </dl>
        <div class="actions" style="margin-top:20px">
            <?php if ($booking["status"] === "pending"): ?>
                <form method="post" onsubmit="return confirm('Confirm this booking as paid in cash?');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= sid($booking) ?>"><input type="hidden" name="action" value="confirm"><button class="btn btn-success btn-sm">Confirm (cash received)</button></form>
            <?php endif; ?>
            <?php if (in_array($booking["status"], ["pending", "confirmed"])): ?>
                <form method="post" onsubmit="return confirm('Cancel this booking and notify the customer?');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= sid($booking) ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-ghost btn-sm">Cancel booking</button></form>
            <?php endif; ?>
            <?php if (array_filter($payments, fn($p) => $p["status"] === "refund_pending")): ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= sid($booking) ?>"><input type="hidden" name="action" value="refunded"><button class="btn btn-light btn-sm">Mark refund completed</button></form>
            <?php endif; ?>
        </div>
    </div>
    <div class="stack">
        <div class="card">
            <h3>Customer</h3>
            <dl class="kv" style="margin-top:12px">
                <dt>Name</dt><dd><?= e($booking["customerName"]) ?></dd>
                <dt>Email</dt><dd><?= e($booking["customerEmail"]) ?></dd>
            </dl>
            <?php if ($customer && can("customers")): ?><a class="btn btn-ghost btn-sm" style="margin-top:12px" href="<?= url("tenant/customer-view.php?id=" . sid($customer)) ?>">Customer profile</a><?php endif; ?>
        </div>
        <div class="card">
            <h3>Payments</h3>
            <?php if (!$payments): ?><p class="muted">No payment attempts yet.</p><?php endif; ?>
            <?php foreach ($payments as $p): ?>
                <div class="list-row">
                    <div><b><?= money($p["amount"]) ?></b> &middot; <?= e(ucfirst($p["method"])) ?><?= $p["cardLast4"] ? " ••••" . e($p["cardLast4"]) : "" ?><?= $p["walletProvider"] ? " (" . e($p["walletProvider"]) . ")" : "" ?>
                        <br><span class="muted small"><?= e($p["transactionRef"]) ?> &middot; <?= e($p["createdAt"]) ?><?= !empty($p["isSimulated"]) ? " &middot; demo payment" : "" ?></span></div>
                    <?= badge($p["status"]) ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
