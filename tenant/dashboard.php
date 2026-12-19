<?php
/* Tenant dashboard: every number comes from this tenant's own records. */
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/analytics.php";
require_role("tenant_admin", "staff");

$tenant = current_tenant();
$today = date("Y-m-d");
$eventIds = staff_event_ids();                              // null for admins = all events
$eventFilter = staff_event_filter();
$bookingFilter = $eventIds === null ? [] : ["eventId" => ['$in' => $eventIds]];

$stats = [
    "events"    => tenant_count("events", $eventFilter),
    "upcoming"  => tenant_count("events", $eventFilter + ["eventDate" => ['$gte' => $today], "status" => "published"]),
    "bookings"  => tenant_count("bookings", $bookingFilter),
    "confirmed" => tenant_count("bookings", $bookingFilter + ["status" => "confirmed"]),
    "pending"   => tenant_count("bookings", $bookingFilter + ["status" => "pending"]),
    "cancelled" => tenant_count("bookings", $bookingFilter + ["status" => "cancelled"]),
    "customers" => tenant_count("customers"),
];
$analytics = build_analytics(current_tenant_id(), $eventIds);
$recent = tenant_find("bookings", $bookingFilter, ["sort" => ["createdAt" => -1], "limit" => 6]);

// ---- Month calendar ----
$month = get_str("m", 7);
if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date("Y-m");
$first = strtotime($month . "-01");
$monthEvents = tenant_find("events", $eventFilter + ["eventDate" => ['$gte' => date("Y-m-01", $first), '$lte' => date("Y-m-t", $first)], "status" => ['$ne' => "cancelled"]]);
$byDay = [];
foreach ($monthEvents as $ev) $byDay[(int)substr($ev["eventDate"], 8, 2)][] = $ev;

$page_title = "Dashboard";
$active = "dashboard";
include __DIR__ . "/../includes/dash-header.php";
?>
<?php if ($tenant["status"] === "pending"): ?>
    <div class="alert alert-info">Your workspace is waiting for activation by the EventEase team. You can add venues, staff and draft events now; publishing opens once it is active.</div>
<?php endif; ?>

<div class="quick-actions">
    <?php if (can("events")): ?><a class="btn" href="<?= url("tenant/event-form.php") ?>"><?= icon("plus") ?>Create event</a><?php endif; ?>
    <?php if (can("bookings")): ?><a class="btn btn-ghost" href="<?= url("tenant/bookings.php?status=pending") ?>">Pending bookings (<?= $stats["pending"] ?>)</a><?php endif; ?>
    <?php if (current_role() === "tenant_admin"): ?>
        <a class="btn btn-ghost" href="<?= url("tenant/venue-form.php") ?>">Add venue</a>
        <a class="btn btn-ghost" href="<?= url("tenant/staff.php") ?>">Invite staff</a>
    <?php endif; ?>
</div>

<div class="stat-grid">
    <div class="stat"><div class="ico"><?= icon("calendar") ?></div><div><b><?= $stats["events"] ?></b><span>Total events &middot; <?= $stats["upcoming"] ?> upcoming</span></div></div>
    <div class="stat"><div class="ico navy"><?= icon("ticket") ?></div><div><b><?= $stats["bookings"] ?></b><span>Bookings</span></div></div>
    <div class="stat"><div class="ico green"><?= icon("money") ?></div><div><b><?= money($analytics["totals"]["revenue"]) ?></b><span>Revenue (confirmed)</span></div></div>
    <div class="stat"><div class="ico amber"><?= icon("users") ?></div><div><b><?= $stats["customers"] ?></b><span>Customers</span></div></div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h3>Booking trend</h3><span class="muted small">Last 6 months</span></div>
        <div class="chart" data-chart="bar-line" data-config="<?= chart_attr(["labels" => $analytics["months"], "bars" => $analytics["revenue"], "line" => $analytics["bookings"], "barName" => "Revenue (PKR)", "lineName" => "Bookings"]) ?>"></div>
    </div>
    <div class="card">
        <div class="card-head"><h3>Booking status</h3></div>
        <div class="chart" data-chart="donut" data-config="<?= chart_attr(["items" => [
            ["label" => "Confirmed", "value" => $stats["confirmed"], "color" => "#198754"],
            ["label" => "Pending", "value" => $stats["pending"], "color" => "#e0a93b"],
            ["label" => "Cancelled", "value" => $stats["cancelled"], "color" => "#c0353f"],
        ]]) ?>"></div>
    </div>
</div>

<div class="grid-2" style="margin-top:20px">
    <div class="card">
        <div class="card-head"><h3>Recent bookings</h3><?php if (can("bookings")): ?><a class="btn btn-ghost btn-sm" href="<?= url("tenant/bookings.php") ?>">View all</a><?php endif; ?></div>
        <?php if (!$recent): ?><p class="muted">No bookings yet. They appear here as customers book.</p><?php endif; ?>
        <div class="table-wrap"><table class="data">
            <?php foreach ($recent as $b): ?>
                <tr>
                    <td><b><?= e($b["customerName"]) ?></b><br><span class="muted small"><?= e($b["eventTitle"]) ?></span></td>
                    <td><?= (int)$b["quantity"] ?> tkt</td>
                    <td><?= money($b["totalAmount"]) ?></td>
                    <td><?= badge($b["status"]) ?></td>
                    <td class="muted small"><?= time_ago($b["createdAt"]) ?></td>
                    <?php if (can("bookings")): ?><td><a class="btn btn-ghost btn-sm" href="<?= url("tenant/booking-view.php?id=" . sid($b)) ?>">Open</a></td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </table></div>
    </div>
    <div class="card">
        <div class="cal-head">
            <a class="btn btn-ghost btn-sm" href="?m=<?= date("Y-m", strtotime("-1 month", $first)) ?>" aria-label="Previous month">&larr;</a>
            <h3><?= date("F Y", $first) ?></h3>
            <a class="btn btn-ghost btn-sm" href="?m=<?= date("Y-m", strtotime("+1 month", $first)) ?>" aria-label="Next month">&rarr;</a>
        </div>
        <table class="calendar">
            <thead><tr><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th><th>Sun</th></tr></thead>
            <tbody><tr>
            <?php
            $offset = (int)date("N", $first) - 1;           // Monday = 0
            $daysInMonth = (int)date("t", $first);
            for ($i = 0; $i < $offset; $i++) echo '<td class="other"></td>';
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $isToday = date("Y-m-d", strtotime($month . "-" . str_pad($day, 2, "0", STR_PAD_LEFT))) === $today;
                echo '<td class="' . ($isToday ? "today" : "") . '"><span class="day">' . $day . "</span>";
                foreach ($byDay[$day] ?? [] as $ev) {
                    $link = can("events") ? url("tenant/event-form.php?id=" . sid($ev)) : url("event-details.php?id=" . sid($ev));
                    echo '<a class="ev" href="' . $link . '" title="' . e($ev["title"]) . '">' . e($ev["title"]) . "</a>";
                }
                echo "</td>";
                if (($day + $offset) % 7 === 0 && $day < $daysInMonth) echo "</tr><tr>";
            }
            $rest = (7 - ($daysInMonth + $offset) % 7) % 7;
            for ($i = 0; $i < $rest; $i++) echo '<td class="other"></td>';
            ?>
            </tr></tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
