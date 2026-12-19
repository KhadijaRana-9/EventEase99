<?php
/* Super admin: all bookings and revenue across the platform (read-only). */
require_once __DIR__ . "/../includes/functions.php";
require_role("super_admin");

$filter = [];
$tenantId = get_str("tenant", 30);
if (oid($tenantId)) $filter["tenantId"] = $tenantId;
$status = get_str("status", 20);
if (in_array($status, ["pending", "confirmed", "cancelled"])) $filter["status"] = $status;
$q = get_str("q", 80);
if ($q !== "") {
    $r = search_regex($q);
    $filter['$or'] = [["reference" => $r], ["customerName" => $r], ["eventTitle" => $r]];
}
$all = db_find("bookings", $filter, ["sort" => ["createdAt" => -1]]);
$revenue = array_sum(array_map(fn($b) => $b["status"] === "confirmed" ? $b["totalAmount"] : 0, $all));
$perPage = 25;
$page = page_number();
$bookings = array_slice($all, ($page - 1) * $perPage, $perPage);
$names = tenant_names();

$page_title = "All bookings";
$active = "bookings";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="card">
    <form class="toolbar" method="get">
        <div class="field grow"><label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Reference, customer or event"></div>
        <div class="field"><label for="tenant">Tenant</label><select id="tenant" name="tenant"><option value="">All tenants</option>
            <?php foreach ($names as $id => $t): ?><option value="<?= e($id) ?>" <?= $tenantId === $id ? "selected" : "" ?>><?= e($t["name"]) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">All</option>
            <?php foreach (["confirmed", "pending", "cancelled"] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? "selected" : "" ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-dark">Filter</button>
    </form>
    <p class="muted small"><?= count($all) ?> booking(s) &middot; <?= money($revenue) ?> confirmed revenue</p>
    <div class="table-wrap"><table class="data">
        <thead><tr><th>Reference</th><th>Tenant</th><th>Event</th><th>Customer</th><th>Tickets</th><th>Total</th><th>Status</th><th>Booked</th></tr></thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
            <tr><td><b><?= e($b["reference"]) ?></b></td><td><?= e($names[$b["tenantId"]]["name"] ?? "-") ?></td><td><?= e($b["eventTitle"]) ?></td>
                <td><?= e($b["customerName"]) ?></td><td><?= (int)$b["quantity"] ?></td><td><?= money($b["totalAmount"]) ?></td><td><?= badge($b["status"]) ?></td><td class="muted small"><?= nice_date($b["createdAt"]) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?= pagination($page, $perPage, count($all)) ?>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
