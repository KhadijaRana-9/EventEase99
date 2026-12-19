<?php
/* Booking history + cancellation (up to 24 hours before the event). */
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/booking.php";
require_role("customer");

if (is_post()) {
    verify_csrf();
    $id = oid(post_str("cancel_id", 30));
    $booking = $id ? db_find_one("bookings", ["_id" => $id, "userId" => current_user_id()]) : null;   // own bookings only
    $event = $booking ? db_find_one("events", ["_id" => oid($booking["eventId"])]) : null;
    if (!$booking) {
        flash("error", "That booking was not found.");
    } elseif (!customer_can_cancel($booking, $event ?? [])) {
        flash("error", "Bookings can only be cancelled up to 24 hours before the event starts.");
    } else {
        cancel_booking($booking, "customer");
        flash("success", "Booking " . $booking["reference"] . " cancelled." . ($booking["status"] === "confirmed" ? " Your refund is pending." : ""));
    }
    redirect("customer/bookings.php");
}

$show = get_str("show") === "past" ? "past" : "upcoming";
$filter = ["userId" => current_user_id()];
$filter["eventDate"] = $show === "past" ? ['$lt' => date("Y-m-d")] : ['$gte' => date("Y-m-d")];
$bookings = db_find("bookings", $filter, ["sort" => ["eventDate" => $show === "past" ? -1 : 1, "createdAt" => -1]]);

// Load the events once for start times and review links
$events = [];
foreach (array_unique(array_column($bookings, "eventId")) as $eid) {
    $ev = db_find_one("events", ["_id" => oid($eid)]);
    if ($ev) $events[$eid] = $ev;
}
$reviewed = array_column(db_find("reviews", ["userId" => current_user_id()], ["projection" => ["eventId" => 1]]), "eventId");

$page_title = "My bookings";
$active = "bookings";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="card">
    <div class="card-head">
        <div class="quick-actions" style="margin:0">
            <a class="btn btn-sm <?= $show === "upcoming" ? "" : "btn-ghost" ?>" href="?show=upcoming">Upcoming</a>
            <a class="btn btn-sm <?= $show === "past" ? "" : "btn-ghost" ?>" href="?show=past">Past</a>
        </div>
        <a class="btn btn-light btn-sm" href="<?= url("events.php") ?>">Book another event</a>
    </div>
    <?php if (!$bookings): ?>
        <div class="empty-state"><h3>No <?= $show ?> bookings</h3><p><?= $show === "upcoming" ? "When you book an event it shows up here." : "Events you attended will appear here." ?></p></div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Event</th><th>Date</th><th>Tickets</th><th>Total</th><th>Status</th><th>Reference</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($bookings as $b): $ev = $events[$b["eventId"]] ?? null; ?>
                <tr>
                    <td><div class="cell-title"><?php if ($ev): ?><img src="<?= e(img_url($ev["image"])) ?>" alt=""><?php endif; ?><div><b><?= e($b["eventTitle"]) ?></b><span class="muted small"><?= $ev ? e($ev["venueName"]) : "" ?></span></div></div></td>
                    <td><?= nice_date($b["eventDate"]) ?></td>
                    <td><?= (int)$b["quantity"] ?></td>
                    <td><?= money($b["totalAmount"]) ?></td>
                    <td><?= badge($b["status"]) ?></td>
                    <td><?= e($b["reference"]) ?></td>
                    <td><div class="actions">
                        <?php if ($b["status"] === "confirmed"): ?><a class="btn btn-light btn-sm" href="<?= url("customer/ticket.php?id=" . sid($b)) ?>">E-ticket</a><?php endif; ?>
                        <?php if ($b["status"] === "pending" && $show === "upcoming"): ?><a class="btn btn-sm" href="<?= url("customer/checkout.php?id=" . sid($b)) ?>">Pay now</a><?php endif; ?>
                        <?php if ($show === "upcoming" && customer_can_cancel($b, $ev ?? [])): ?>
                            <form method="post" onsubmit="return confirm('Cancel booking <?= e($b["reference"]) ?>? Your seats will be released.');">
                                <?= csrf_field() ?><input type="hidden" name="cancel_id" value="<?= sid($b) ?>">
                                <button class="btn btn-ghost btn-sm">Cancel</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($show === "past" && $b["status"] === "confirmed" && !in_array($b["eventId"], $reviewed)): ?>
                            <a class="btn btn-ghost btn-sm" href="<?= url("event-details.php?id=" . $b["eventId"] . "#reviews") ?>">Write a review</a>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    <p class="hint" style="margin-top:14px">You can cancel up to 24 hours before an event starts. Refunds for demo payments are marked as pending.</p>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
