<?php
/* Super admin: one tenant's profile, team, events and numbers. */
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/analytics.php";
require_role("super_admin");

$tenant = db_find_one("tenants", ["_id" => oid(get_str("id", 30))]);
if (!$tenant) {
    flash("error", "Tenant not found.");
    redirect("admin/tenants.php");
}
$tid = sid($tenant);
$team = db_find("users", ["tenantId" => $tid], ["sort" => ["role" => -1]]);
$events = db_find("events", ["tenantId" => $tid], ["sort" => ["eventDate" => -1]]);
$a = build_analytics($tid);

$page_title = $tenant["name"];
$active = "tenants";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="stat-grid">
    <div class="stat"><div class="ico"><?= icon("calendar") ?></div><div><b><?= count($events) ?></b><span>Events</span></div></div>
    <div class="stat"><div class="ico navy"><?= icon("ticket") ?></div><div><b><?= $a["totals"]["bookings"] ?></b><span>Bookings</span></div></div>
    <div class="stat"><div class="ico green"><?= icon("money") ?></div><div><b><?= money($a["totals"]["revenue"]) ?></b><span>Revenue</span></div></div>
    <div class="stat"><div class="ico amber"><?= icon("users") ?></div><div><b><?= $a["totals"]["customers"] ?></b><span>Customers</span></div></div>
</div>
<div class="grid-2">
    <div class="card">
        <h3>Events</h3>
        <div class="table-wrap"><table class="data">
            <?php foreach ($events as $ev): ?>
                <tr><td><b><?= e($ev["title"]) ?></b><br><span class="muted small"><?= nice_date($ev["eventDate"]) ?> &middot; <?= e($ev["venueName"]) ?></span></td>
                    <td><?= $ev["capacity"] - $ev["availableSeats"] ?>/<?= (int)$ev["capacity"] ?></td><td><?= badge($ev["status"]) ?></td>
                    <td><a class="btn btn-ghost btn-sm" href="<?= url("event-details.php?id=" . sid($ev)) ?>">View</a></td></tr>
            <?php endforeach; ?>
            <?php if (!$events): ?><tr><td class="muted">No events yet.</td></tr><?php endif; ?>
        </table></div>
    </div>
    <div class="stack">
        <div class="card">
            <div class="card-head"><h3>Profile</h3><?= badge($tenant["status"]) ?></div>
            <dl class="kv">
                <dt>Tenant ID</dt><dd style="word-break:break-all"><?= e($tid) ?></dd>
                <dt>Category</dt><dd><?= e($tenant["category"]) ?></dd>
                <dt>Owner</dt><dd><?= e($tenant["ownerName"]) ?></dd>
                <dt>Contact</dt><dd><?= e($tenant["email"]) ?><br><?= e($tenant["phone"]) ?></dd>
                <dt>City</dt><dd><?= e($tenant["city"]) ?></dd>
                <dt>Registered</dt><dd><?= nice_date($tenant["createdAt"]) ?></dd>
            </dl>
            <a class="btn btn-ghost btn-sm" style="margin-top:14px" href="<?= url("admin/tenants.php") ?>">Change status</a>
        </div>
        <div class="card">
            <h3>Team</h3>
            <?php foreach ($team as $u): ?>
                <div class="list-row"><div><b><?= e($u["name"]) ?></b><br><span class="muted small"><?= e($u["email"]) ?> &middot; <?= e(str_replace("_", " ", $u["role"])) ?></span></div><?= badge($u["status"]) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
