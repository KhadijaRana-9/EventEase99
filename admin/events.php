<?php
/* Super admin: monitor every event on the platform (read-only; tenants own their events). */
require_once __DIR__ . "/../includes/functions.php";
require_role("super_admin");

$filter = [];
$tenantId = get_str("tenant", 30);
if (oid($tenantId)) $filter["tenantId"] = $tenantId;
$status = get_str("status", 20);
if (in_array($status, ["draft", "published", "cancelled"])) $filter["status"] = $status;
$q = get_str("q", 80);
if ($q !== "") $filter["title"] = search_regex($q);

$perPage = 25;
$page = page_number();
$total = db_count("events", $filter);
$events = db_find("events", $filter, ["sort" => ["eventDate" => -1], "limit" => $perPage, "skip" => ($page - 1) * $perPage]);
$names = tenant_names();

$page_title = "All events";
$active = "events";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="card">
    <form class="toolbar" method="get">
        <div class="field grow"><label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Event title"></div>
        <div class="field"><label for="tenant">Tenant</label><select id="tenant" name="tenant"><option value="">All tenants</option>
            <?php foreach ($names as $id => $t): ?><option value="<?= e($id) ?>" <?= $tenantId === $id ? "selected" : "" ?>><?= e($t["name"]) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">All</option>
            <?php foreach (["published", "draft", "cancelled"] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? "selected" : "" ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-dark">Filter</button>
    </form>
    <p class="muted small"><?= $total ?> event(s)</p>
    <div class="table-wrap"><table class="data">
        <thead><tr><th>Event</th><th>Tenant</th><th>Date</th><th>Sold</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($events as $ev): ?>
            <tr>
                <td><div class="cell-title"><img src="<?= e(img_url($ev["image"])) ?>" alt=""><div><b><?= e($ev["title"]) ?></b><span class="muted small"><?= e($ev["categoryName"]) ?> &middot; <?= e($ev["city"]) ?></span></div></div></td>
                <td><?= e($names[$ev["tenantId"]]["name"] ?? "-") ?></td>
                <td><?= nice_date($ev["eventDate"]) ?></td>
                <td><?= $ev["capacity"] - $ev["availableSeats"] ?> / <?= (int)$ev["capacity"] ?></td>
                <td><?= badge($ev["status"]) ?></td>
                <td><a class="btn btn-ghost btn-sm" href="<?= url("event-details.php?id=" . sid($ev)) ?>">View</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?= pagination($page, $perPage, $total) ?>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
