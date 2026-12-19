<?php
/* Tenant bookings list with filters. Staff see bookings of their assigned events only. */
require_once __DIR__ . "/../includes/functions.php";
require_role("tenant_admin", "staff");
require_permission("bookings");

$eventIds = staff_event_ids();
$filter = $eventIds === null ? [] : ["eventId" => ['$in' => $eventIds]];
$status = get_str("status", 20);
if (in_array($status, ["pending", "confirmed", "cancelled"])) $filter["status"] = $status;
$eventId = get_str("event", 30);
if (oid($eventId) && ($eventIds === null || in_array($eventId, $eventIds))) $filter["eventId"] = $eventId;
$q = get_str("q", 80);
if ($q !== "") {
    $r = search_regex($q);
    $filter['$or'] = [["customerName" => $r], ["reference" => $r], ["customerEmail" => $r]];
}

$perPage = 20;
$page = page_number();
$total = tenant_count("bookings", $filter);
$bookings = tenant_find("bookings", $filter, ["sort" => ["createdAt" => -1], "limit" => $perPage, "skip" => ($page - 1) * $perPage]);
$events = tenant_find("events", staff_event_filter(), ["sort" => ["eventDate" => -1], "projection" => ["title" => 1]]);

$page_title = "Bookings";
$active = "bookings";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="card">
    <form class="toolbar" method="get">
        <div class="field grow"><label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Customer, email or reference"></div>
        <div class="field"><label for="event">Event</label><select id="event" name="event"><option value="">All events</option>
            <?php foreach ($events as $ev): ?><option value="<?= sid($ev) ?>" <?= $eventId === sid($ev) ? "selected" : "" ?>><?= e($ev["title"]) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">All</option>
            <?php foreach (["confirmed", "pending", "cancelled"] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? "selected" : "" ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-dark">Filter</button>
    </form>
    <p class="muted small"><?= $total ?> booking(s)</p>
    <?php if (!$bookings): ?>
        <div class="empty-state"><h3>No bookings match</h3><p>Change the filters or wait for customers to book.</p></div>
    <?php else: ?>
    <div class="table-wrap"><table class="data">
        <thead><tr><th>Reference</th><th>Customer</th><th>Event</th><th>Tickets</th><th>Total</th><th>Status</th><th>Booked</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td><b><?= e($b["reference"]) ?></b></td>
                <td><?= e($b["customerName"]) ?><br><span class="muted small"><?= e($b["customerEmail"]) ?></span></td>
                <td><?= e($b["eventTitle"]) ?><br><span class="muted small"><?= nice_date($b["eventDate"]) ?></span></td>
                <td><?= (int)$b["quantity"] ?></td>
                <td><?= money($b["totalAmount"]) ?></td>
                <td><?= badge($b["status"]) ?></td>
                <td class="muted small"><?= nice_date($b["createdAt"]) ?></td>
                <td><a class="btn btn-ghost btn-sm" href="<?= url("tenant/booking-view.php?id=" . sid($b)) ?>">Open</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?= pagination($page, $perPage, $total) ?>
    <?php endif; ?>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
