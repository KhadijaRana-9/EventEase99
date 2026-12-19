<?php
/* Tenant events: list, search, publish/unpublish, cancel, delete. */
require_once __DIR__ . "/../includes/functions.php";
require_role("tenant_admin", "staff");
require_permission("events");

if (is_post()) {
    verify_csrf();
    // tenant_find_or_deny = only an event of THIS tenant (and assigned, for staff)
    $event = tenant_find_or_deny("events", post_str("id", 30), "tenant/events.php");
    if (current_role() === "staff" && !in_array(current_user_id(), $event["assignedStaff"] ?? [])) {
        flash("error", "You can only manage events assigned to you.");
        redirect("tenant/events.php");
    }
    $action = post_str("action", 20);
    $confirmed = tenant_count("bookings", ["eventId" => sid($event), "status" => "confirmed"]);

    if ($action === "publish") {
        if (!tenant_is_active()) {
            flash("error", "Your workspace must be activated by EventEase before events can be published.");
        } elseif ($event["eventDate"] < date("Y-m-d")) {
            flash("error", "Past events cannot be published. Change the date first.");
        } else {
            tenant_update("events", ["_id" => $event["_id"]], ['$set' => ["status" => "published", "updatedAt" => now()]]);
            log_activity("event_published", $event["title"]);
            flash("success", "\"" . $event["title"] . "\" is now live on the website.");
        }
    } elseif ($action === "unpublish") {
        tenant_update("events", ["_id" => $event["_id"]], ['$set' => ["status" => "draft", "updatedAt" => now()]]);
        log_activity("event_unpublished", $event["title"]);
        flash("success", "\"" . $event["title"] . "\" is hidden from the website. Existing bookings stay valid.");
    } elseif ($action === "cancel") {
        require_once __DIR__ . "/../includes/booking.php";
        tenant_update("events", ["_id" => $event["_id"]], ['$set' => ["status" => "cancelled", "updatedAt" => now()]]);
        $open = tenant_find("bookings", ["eventId" => sid($event), "status" => ['$in' => ["pending", "confirmed"]]]);
        foreach ($open as $b) cancel_booking($b, "business");
        log_activity("event_cancelled", $event["title"] . " (" . count($open) . " bookings cancelled)");
        flash("success", "Event cancelled. " . count($open) . " booking(s) were cancelled and customers notified.");
    } elseif ($action === "delete") {
        if (current_role() !== "tenant_admin") {
            flash("error", "Only the business admin can delete events.");
        } elseif (tenant_count("bookings", ["eventId" => sid($event)]) > 0) {
            flash("error", "This event has bookings, so it cannot be deleted. Cancel it instead; the history is kept.");
        } else {
            tenant_delete("events", ["_id" => $event["_id"]]);
            log_activity("event_deleted", $event["title"]);
            flash("success", "Event deleted.");
        }
    }
    redirect("tenant/events.php");
}

$filter = staff_event_filter();
$status = get_str("status", 20);
if (in_array($status, ["draft", "published", "cancelled"])) $filter["status"] = $status;
$q = get_str("q", 80);
if ($q !== "") $filter["title"] = search_regex($q);
$when = get_str("when", 10);
if ($when === "past") $filter["eventDate"] = ['$lt' => date("Y-m-d")];
if ($when === "upcoming") $filter["eventDate"] = ['$gte' => date("Y-m-d")];

$perPage = 15;
$page = page_number();
$total = tenant_count("events", $filter);
$events = tenant_find("events", $filter, ["sort" => ["eventDate" => -1], "limit" => $perPage, "skip" => ($page - 1) * $perPage]);

$page_title = current_role() === "staff" ? "My events" : "Events";
$active = "events";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="card">
    <form class="toolbar" method="get">
        <div class="field grow"><label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Event title"></div>
        <div class="field"><label for="status">Status</label><select id="status" name="status">
            <option value="">All</option>
            <?php foreach (["published", "draft", "cancelled"] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? "selected" : "" ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
        </select></div>
        <div class="field"><label for="when">When</label><select id="when" name="when">
            <option value="">Any time</option><option value="upcoming" <?= $when === "upcoming" ? "selected" : "" ?>>Upcoming</option><option value="past" <?= $when === "past" ? "selected" : "" ?>>Past</option>
        </select></div>
        <button class="btn btn-dark">Filter</button>
        <?php if (current_role() === "tenant_admin" || can("events")): ?><a class="btn" href="<?= url("tenant/event-form.php") ?>" style="margin-left:auto"><?= icon("plus") ?>Create event</a><?php endif; ?>
    </form>

    <?php if (!$events): ?>
        <div class="empty-state"><h3>No events here yet</h3><p><?= current_role() === "staff" ? "Events assigned to you by your admin appear here." : "Create your first event; it stays a draft until you publish it." ?></p></div>
    <?php else: ?>
    <div class="table-wrap"><table class="data">
        <thead><tr><th>Event</th><th>Date</th><th>Price</th><th>Seats</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($events as $ev): $sold = $ev["capacity"] - $ev["availableSeats"]; ?>
            <tr>
                <td><div class="cell-title"><img src="<?= e(img_url($ev["image"])) ?>" alt=""><div><b><?= e($ev["title"]) ?></b><span class="muted small"><?= e($ev["categoryName"]) ?> &middot; <?= e($ev["venueName"]) ?><?= !empty($ev["isFeatured"]) ? " &middot; Featured" : "" ?></span></div></div></td>
                <td><?= nice_date($ev["eventDate"]) ?><br><span class="muted small"><?= nice_time($ev["startTime"]) ?></span></td>
                <td><?= money($ev["price"]) ?></td>
                <td><?= $sold ?> / <?= (int)$ev["capacity"] ?><br><span class="muted small"><?= (int)$ev["availableSeats"] ?> left</span></td>
                <td><?= badge($ev["status"]) ?><?= $ev["eventDate"] < date("Y-m-d") ? ' <span class="badge badge-grey">Past</span>' : "" ?></td>
                <td><div class="actions">
                    <?php if ($ev["status"] !== "cancelled"): ?><a class="btn btn-ghost btn-sm" href="<?= url("tenant/event-form.php?id=" . sid($ev)) ?>">Edit</a><?php endif; ?>
                    <a class="btn btn-ghost btn-sm" href="<?= url("event-details.php?id=" . sid($ev)) ?>">View</a>
                    <?php foreach (["publish" => $ev["status"] === "draft", "unpublish" => $ev["status"] === "published", "cancel" => $ev["status"] !== "cancelled", "delete" => current_role() === "tenant_admin" && $sold === 0] as $act => $show): if (!$show) continue; ?>
                        <form method="post" <?= in_array($act, ["cancel", "delete"]) ? "onsubmit=\"return confirm('" . ($act === "cancel" ? "Cancel this event? All its bookings will be cancelled and customers notified." : "Delete this event permanently?") . "');\"" : "" ?>>
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= sid($ev) ?>"><input type="hidden" name="action" value="<?= $act ?>">
                            <button class="btn btn-sm <?= $act === "publish" ? "btn-success" : ($act === "delete" || $act === "cancel" ? "btn-ghost" : "btn-light") ?>"><?= ucfirst($act) ?></button>
                        </form>
                    <?php endforeach; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?= pagination($page, $perPage, $total) ?>
    <?php endif; ?>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
