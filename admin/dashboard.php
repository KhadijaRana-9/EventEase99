<?php
/* Platform overview for the super admin: totals across ALL tenants. */
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/analytics.php";
require_role("super_admin");

$stats = [
    "tenants"   => db_count("tenants"),
    "active"    => db_count("tenants", ["status" => "active"]),
    "pending"   => db_count("tenants", ["status" => "pending"]),
    "suspended" => db_count("tenants", ["status" => ['$in' => ["suspended", "deactivated"]]]),
    "users"     => db_count("users"),
    "events"    => db_count("events"),
    "bookings"  => db_count("bookings"),
];
$analytics = build_analytics(null);

// Revenue per tenant (confirmed bookings)
$perTenant = [];
foreach (db_find("bookings", ["status" => "confirmed"], ["projection" => ["tenantId" => 1, "totalAmount" => 1, "quantity" => 1]]) as $b) {
    $perTenant[$b["tenantId"]]["revenue"] = ($perTenant[$b["tenantId"]]["revenue"] ?? 0) + $b["totalAmount"];
    $perTenant[$b["tenantId"]]["tickets"] = ($perTenant[$b["tenantId"]]["tickets"] ?? 0) + $b["quantity"];
}
$tenants = db_find("tenants", [], ["sort" => ["createdAt" => -1]]);
$pendingTenants = array_filter($tenants, fn($t) => $t["status"] === "pending");
$activity = db_find("activity_logs", [], ["sort" => ["createdAt" => -1], "limit" => 8]);

$page_title = "Platform overview";
$active = "dashboard";
include __DIR__ . "/../includes/dash-header.php";
?>
<?php if ($pendingTenants): ?>
    <div class="alert alert-info"><?= count($pendingTenants) ?> business(es) waiting for activation. <a href="<?= url("admin/tenants.php?status=pending") ?>">Review now</a></div>
<?php endif; ?>
<div class="stat-grid">
    <div class="stat"><div class="ico"><?= icon("building") ?></div><div><b><?= $stats["tenants"] ?></b><span><?= $stats["active"] ?> active &middot; <?= $stats["pending"] ?> pending &middot; <?= $stats["suspended"] ?> suspended</span></div></div>
    <div class="stat"><div class="ico navy"><?= icon("users") ?></div><div><b><?= $stats["users"] ?></b><span>Users</span></div></div>
    <div class="stat"><div class="ico amber"><?= icon("calendar") ?></div><div><b><?= $stats["events"] ?></b><span>Events &middot; <?= $stats["bookings"] ?> bookings</span></div></div>
    <div class="stat"><div class="ico green"><?= icon("money") ?></div><div><b><?= money($analytics["totals"]["revenue"]) ?></b><span>Platform revenue (confirmed)</span></div></div>
</div>
<div class="grid-2">
    <div class="card">
        <div class="card-head"><h3>Revenue and bookings, all tenants</h3><span class="muted small">Last 6 months</span></div>
        <div class="chart" data-chart="bar-line" data-config="<?= chart_attr(["labels" => $analytics["months"], "bars" => $analytics["revenue"], "line" => $analytics["bookings"], "barName" => "Revenue (PKR)", "lineName" => "Bookings"]) ?>"></div>
    </div>
    <div class="card">
        <h3>Booking status</h3>
        <div class="chart" data-chart="donut" data-config="<?= chart_attr(["items" => [
            ["label" => "Confirmed", "value" => $analytics["status"]["confirmed"], "color" => "#198754"],
            ["label" => "Pending", "value" => $analytics["status"]["pending"], "color" => "#e0a93b"],
            ["label" => "Cancelled", "value" => $analytics["status"]["cancelled"], "color" => "#c0353f"],
        ]]) ?>"></div>
    </div>
</div>
<div class="grid-2" style="margin-top:20px">
    <div class="card">
        <div class="card-head"><h3>Tenants</h3><a class="btn btn-ghost btn-sm" href="<?= url("admin/tenants.php") ?>">Manage</a></div>
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Business</th><th>Status</th><th>Tickets</th><th>Revenue</th></tr></thead>
            <?php foreach ($tenants as $t): ?>
                <tr><td><a href="<?= url("admin/tenant-view.php?id=" . sid($t)) ?>"><b><?= e($t["name"]) ?></b></a><br><span class="muted small"><?= e($t["city"]) ?></span></td>
                    <td><?= badge($t["status"]) ?></td><td><?= $perTenant[sid($t)]["tickets"] ?? 0 ?></td><td><?= money($perTenant[sid($t)]["revenue"] ?? 0) ?></td></tr>
            <?php endforeach; ?>
        </table></div>
    </div>
    <div class="card">
        <div class="card-head"><h3>Latest activity</h3><a class="btn btn-ghost btn-sm" href="<?= url("admin/activity.php") ?>">Full log</a></div>
        <?php foreach ($activity as $a): ?>
            <div class="list-row"><div><b><?= e($a["userName"]) ?></b> <span class="muted small"><?= e(str_replace("_", " ", $a["action"])) ?></span><br><span class="small"><?= e($a["details"]) ?></span></div><span class="muted small"><?= time_ago($a["createdAt"]) ?></span></div>
        <?php endforeach; ?>
    </div>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
