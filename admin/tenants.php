<?php
/* Super admin: activate, suspend or deactivate tenant workspaces. */
require_once __DIR__ . "/../includes/functions.php";
require_role("super_admin");

$statusLabels = ["active" => "Activate", "suspended" => "Suspend", "deactivated" => "Deactivate"];

if (is_post()) {
    verify_csrf();
    $tenant = db_find_one("tenants", ["_id" => oid(post_str("id", 30))]);
    $new = post_str("status", 20);
    if ($tenant && isset($statusLabels[$new]) && $tenant["status"] !== $new) {
        db_update("tenants", ["_id" => $tenant["_id"]], ['$set' => ["status" => $new, "statusChangedAt" => now()]]);
        log_activity("tenant_" . $new, $tenant["name"], sid($tenant));
        $messages = [
            "active" => "Your workspace is active. Published events now appear on EventEase.",
            "suspended" => "Your workspace has been suspended. Contact the EventEase team.",
            "deactivated" => "Your workspace has been deactivated.",
        ];
        notify_tenant_admins(sid($tenant), "tenant", "Workspace " . $new, $messages[$new], "tenant/dashboard.php");
        send_email($tenant["email"], "EventEase workspace " . $new, "Hello " . $tenant["ownerName"] . ",\n\n" . $messages[$new] . "\n\nEventEase", sid($tenant));
        flash("success", $tenant["name"] . " is now " . $new . ".");
    }
    redirect("admin/tenants.php" . (get_str("status") ? "?status=" . get_str("status") : ""));
}

$filter = [];
$status = get_str("status", 20);
if (in_array($status, ["active", "pending", "suspended", "deactivated"])) $filter["status"] = $status;
$q = get_str("q", 80);
if ($q !== "") $filter["name"] = search_regex($q);
$tenants = db_find("tenants", $filter, ["sort" => ["createdAt" => -1]]);

$page_title = "Tenants";
$active = "tenants";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="card">
    <form class="toolbar" method="get">
        <div class="field grow"><label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Business name"></div>
        <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">All</option>
            <?php foreach (["active", "pending", "suspended", "deactivated"] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? "selected" : "" ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-dark">Filter</button>
    </form>
    <div class="table-wrap"><table class="data">
        <thead><tr><th>Business</th><th>Owner</th><th>Events</th><th>Bookings</th><th>Status</th><th>Registered</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($tenants as $t): ?>
            <tr>
                <td><div class="cell-title">
                    <?php if ($t["logo"]): ?><img src="<?= e(img_url($t["logo"])) ?>" alt=""><?php else: ?><span class="avatar" style="background:<?= e($t["brandColor"]) ?>;color:#fff"><?= e(substr($t["name"], 0, 1)) ?></span><?php endif; ?>
                    <div><b><?= e($t["name"]) ?></b><span class="muted small"><?= e($t["category"]) ?> &middot; <?= e($t["city"]) ?></span></div></div></td>
                <td><?= e($t["ownerName"]) ?><br><span class="muted small"><?= e($t["email"]) ?></span></td>
                <td><?= db_count("events", ["tenantId" => sid($t)]) ?></td>
                <td><?= db_count("bookings", ["tenantId" => sid($t)]) ?></td>
                <td><?= badge($t["status"]) ?></td>
                <td class="muted small"><?= nice_date($t["createdAt"]) ?></td>
                <td><div class="actions">
                    <a class="btn btn-ghost btn-sm" href="<?= url("admin/tenant-view.php?id=" . sid($t)) ?>">View</a>
                    <?php foreach ($statusLabels as $value => $label): if ($t["status"] === $value) continue; ?>
                        <form method="post" <?= $value !== "active" ? "onsubmit=\"return confirm('" . $label . " " . e($t["name"]) . "? Its events will be hidden and its team cannot log in.');\"" : "" ?>>
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= sid($t) ?>"><input type="hidden" name="status" value="<?= $value ?>">
                            <button class="btn btn-sm <?= $value === "active" ? "btn-success" : "btn-ghost" ?>"><?= $label ?></button>
                        </form>
                    <?php endforeach; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
