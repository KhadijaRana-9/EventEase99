<?php
/* This tenant's customers (people who booked with this business only). */
require_once __DIR__ . "/../includes/functions.php";
require_role("tenant_admin", "staff");
require_permission("customers");

$filter = [];
$q = get_str("q", 80);
if ($q !== "") {
    $r = search_regex($q);
    $filter['$or'] = [["name" => $r], ["email" => $r], ["phone" => $r]];
}
$status = get_str("status", 20);
if (in_array($status, ["active", "blocked"])) $filter["status"] = $status;

$perPage = 20;
$page = page_number();
$total = tenant_count("customers", $filter);
$customers = tenant_find("customers", $filter, ["sort" => ["createdAt" => -1], "limit" => $perPage, "skip" => ($page - 1) * $perPage]);

// Booking totals per customer (this tenant only)
$totals = [];
foreach (tenant_find("bookings", ["status" => "confirmed"], ["projection" => ["customerId" => 1, "totalAmount" => 1, "quantity" => 1]]) as $b) {
    $k = $b["customerId"] ?? "";
    $totals[$k]["spent"] = ($totals[$k]["spent"] ?? 0) + $b["totalAmount"];
    $totals[$k]["bookings"] = ($totals[$k]["bookings"] ?? 0) + 1;
}

$page_title = "Customers";
$active = "customers";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="card">
    <form class="toolbar" method="get">
        <div class="field grow"><label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Name, email or phone"></div>
        <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">All</option>
            <option value="active" <?= $status === "active" ? "selected" : "" ?>>Active</option><option value="blocked" <?= $status === "blocked" ? "selected" : "" ?>>Blocked</option></select></div>
        <button class="btn btn-dark">Filter</button>
    </form>
    <p class="muted small"><?= $total ?> customer(s). A customer record is created the first time someone books with your business.</p>
    <?php if (!$customers): ?>
        <div class="empty-state"><h3>No customers yet</h3><p>People appear here after their first confirmed booking.</p></div>
    <?php else: ?>
    <div class="table-wrap"><table class="data">
        <thead><tr><th>Customer</th><th>Phone</th><th>Bookings</th><th>Spent</th><th>Status</th><th>Since</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($customers as $c): $t = $totals[sid($c)] ?? ["spent" => 0, "bookings" => 0]; ?>
            <tr>
                <td><div class="cell-title"><span class="avatar"><?= e(strtoupper(substr($c["name"], 0, 1))) ?></span><div><b><?= e($c["name"]) ?></b><span class="muted small"><?= e($c["email"]) ?></span></div></div></td>
                <td><?= e($c["phone"]) ?></td>
                <td><?= $t["bookings"] ?></td>
                <td><?= money($t["spent"]) ?></td>
                <td><?= badge($c["status"]) ?></td>
                <td class="muted small"><?= nice_date($c["createdAt"]) ?></td>
                <td><a class="btn btn-ghost btn-sm" href="<?= url("tenant/customer-view.php?id=" . sid($c)) ?>">Profile</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?= pagination($page, $perPage, $total) ?>
    <?php endif; ?>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
