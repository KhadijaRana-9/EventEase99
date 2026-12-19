<?php
/* Super admin: platform activity log (audit trail), including blocked cross-tenant attempts. */
require_once __DIR__ . "/../includes/functions.php";
require_role("super_admin");

$filter = [];
$tenantId = get_str("tenant", 30);
if (oid($tenantId)) $filter["tenantId"] = $tenantId;
$action = get_str("action", 40);
if ($action !== "" && preg_match('/^[a-z_]+$/', $action)) $filter["action"] = $action;
$security = get_str("security") === "1";
if ($security) $filter["action"] = ['$in' => ["cross_tenant_blocked", "access_denied", "login_failed"]];

$perPage = 40;
$page = page_number();
$total = db_count("activity_logs", $filter);
$logs = db_find("activity_logs", $filter, ["sort" => ["createdAt" => -1], "limit" => $perPage, "skip" => ($page - 1) * $perPage]);
$names = tenant_names();

$page_title = "Activity log";
$active = "activity";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="card">
    <form class="toolbar" method="get">
        <div class="field"><label for="tenant">Tenant</label><select id="tenant" name="tenant"><option value="">All</option>
            <?php foreach ($names as $id => $t): ?><option value="<?= e($id) ?>" <?= $tenantId === $id ? "selected" : "" ?>><?= e($t["name"]) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="action">Action</label><input id="action" name="action" value="<?= e($action) ?>" placeholder="e.g. booking_confirmed"></div>
        <div class="check" style="margin:0 0 10px"><input type="checkbox" id="security" name="security" value="1" <?= $security ? "checked" : "" ?>><label for="security">Security events only</label></div>
        <button class="btn btn-dark">Filter</button>
    </form>
    <p class="muted small"><?= $total ?> entries</p>
    <div class="table-wrap"><table class="data">
        <thead><tr><th>When</th><th>User</th><th>Role</th><th>Tenant</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
            <tr>
                <td class="small" style="white-space:nowrap"><?= e($l["createdAt"]) ?></td>
                <td><?= e($l["userName"]) ?></td>
                <td class="small"><?= e(str_replace("_", " ", $l["role"])) ?></td>
                <td class="small"><?= $l["tenantId"] ? e($names[$l["tenantId"]]["name"] ?? "") : "-" ?></td>
                <td><span class="badge <?= in_array($l["action"], ["cross_tenant_blocked", "access_denied", "login_failed"]) ? "badge-red" : "badge-grey" ?>"><?= e(str_replace("_", " ", $l["action"])) ?></span></td>
                <td class="small"><?= e($l["details"]) ?></td>
                <td class="small muted"><?= e($l["ip"]) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?= pagination($page, $perPage, $total) ?>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
