<?php
/* Super admin: every user on the platform. Activate / deactivate accounts. */
require_once __DIR__ . "/../includes/functions.php";
require_role("super_admin");

if (is_post()) {
    verify_csrf();
    $user = db_find_one("users", ["_id" => oid(post_str("id", 30))]);
    if (!$user) {
        flash("error", "User not found.");
    } elseif (sid($user) === current_user_id()) {
        flash("error", "You cannot deactivate your own account.");
    } else {
        $new = $user["status"] === "active" ? "inactive" : "active";
        db_update("users", ["_id" => $user["_id"]], ['$set' => ["status" => $new]]);
        log_activity("user_" . $new, $user["email"], $user["tenantId"] ?? null);
        flash("success", $user["name"] . " is now " . $new . ".");
    }
    redirect("admin/users.php?" . http_build_query(["role" => get_str("role"), "q" => get_str("q")]));
}

$filter = [];
$role = get_str("role", 20);
if (in_array($role, ["super_admin", "tenant_admin", "staff", "customer"])) $filter["role"] = $role;
$q = get_str("q", 80);
if ($q !== "") {
    $r = search_regex($q);
    $filter['$or'] = [["name" => $r], ["email" => $r]];
}
$perPage = 25;
$page = page_number();
$total = db_count("users", $filter);
$users = db_find("users", $filter, ["sort" => ["createdAt" => -1], "limit" => $perPage, "skip" => ($page - 1) * $perPage]);
$names = tenant_names();

$page_title = "Users";
$active = "users";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="card">
    <form class="toolbar" method="get">
        <div class="field grow"><label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Name or email"></div>
        <div class="field"><label for="role">Role</label><select id="role" name="role"><option value="">All roles</option>
            <?php foreach (["super_admin" => "Super admin", "tenant_admin" => "Tenant admin", "staff" => "Staff", "customer" => "Customer"] as $k => $v): ?><option value="<?= $k ?>" <?= $role === $k ? "selected" : "" ?>><?= $v ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-dark">Filter</button>
    </form>
    <p class="muted small"><?= $total ?> user(s)</p>
    <div class="table-wrap"><table class="data">
        <thead><tr><th>User</th><th>Role</th><th>Business</th><th>Last login</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><b><?= e($u["name"]) ?></b><br><span class="muted small"><?= e($u["email"]) ?></span></td>
                <td><?= e(ucwords(str_replace("_", " ", $u["role"]))) ?></td>
                <td><?= $u["tenantId"] ? e($names[$u["tenantId"]]["name"] ?? "-") : '<span class="muted">-</span>' ?></td>
                <td class="muted small"><?= !empty($u["lastLoginAt"]) ? time_ago($u["lastLoginAt"]) : "Never" ?></td>
                <td><?= badge($u["status"]) ?></td>
                <td><?php if (sid($u) !== current_user_id()): ?>
                    <form method="post" onsubmit="return confirm('<?= $u["status"] === "active" ? "Deactivate" : "Activate" ?> <?= e($u["email"]) ?>?');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= sid($u) ?>">
                        <button class="btn btn-sm <?= $u["status"] === "active" ? "btn-ghost" : "btn-success" ?>"><?= $u["status"] === "active" ? "Deactivate" : "Activate" ?></button></form>
                <?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?= pagination($page, $perPage, $total) ?>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
