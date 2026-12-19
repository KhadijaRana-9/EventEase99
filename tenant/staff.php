<?php
/* Staff accounts of this tenant: add, set permissions, activate/deactivate. */
require_once __DIR__ . "/../includes/functions.php";
require_role("tenant_admin");

if (is_post()) {
    verify_csrf();
    $action = post_str("action", 20);
    $chosen = is_array($_POST["permissions"] ?? null) ? array_map("strval", $_POST["permissions"]) : [];
    $permissions = array_values(array_intersect($chosen, array_keys(STAFF_PERMISSIONS)));   // only known permissions

    if ($action === "add") {
        $name = post_str("name", 80);
        $email = strtolower(post_str("email", 150));
        $phone = post_str("phone", 11);
        $password = post_raw("password");
        remember_input(["name", "email", "phone"]);
        $error = mb_strlen($name) < 3 ? "Enter the staff member's name."
            : (!valid_email($email) ? "Enter a valid email."
            : (!valid_phone($phone) ? "Phone must be 11 digits starting with 03." : password_problem($password)));
        if (!$error) {
            $id = tenant_insert("users", [
                "name" => $name, "email" => $email, "phone" => $phone,
                "passwordHash" => password_hash($password, PASSWORD_DEFAULT),
                "role" => "staff", "permissions" => $permissions, "status" => "active",
            ]);
            if ($id === false) {
                $error = "An account with this email already exists.";
            } else {
                forget_input();
                log_activity("staff_added", $name . " (" . implode(", ", $permissions) . ")");
                notify($id, current_tenant_id(), "welcome", "You joined " . current_tenant()["name"], "Log in to see the events assigned to you.", "tenant/dashboard.php");
                send_email($email, "You have been added to " . current_tenant()["name"] . " on EventEase",
                    "Hi $name,\n\nAn account was created for you. Log in with this email; your admin will give you the password.\n\nEventEase", current_tenant_id());
                flash("success", $name . " added. Share the password with them securely.");
            }
        }
        if ($error) flash("error", $error);
    } else {
        $staff = tenant_find_or_deny("users", post_str("id", 30), "tenant/staff.php");
        if ($staff["role"] !== "staff") {
            flash("error", "Only staff accounts can be changed here.");
        } elseif ($action === "permissions") {
            tenant_update("users", ["_id" => $staff["_id"]], ['$set' => ["permissions" => $permissions]]);
            log_activity("staff_permissions", $staff["name"] . ": " . implode(", ", $permissions));
            flash("success", "Permissions updated for " . $staff["name"] . ".");
        } elseif ($action === "toggle") {
            $new = $staff["status"] === "active" ? "inactive" : "active";
            tenant_update("users", ["_id" => $staff["_id"]], ['$set' => ["status" => $new]]);
            log_activity("staff_" . $new, $staff["name"]);
            flash("success", $staff["name"] . " is now " . $new . ".");
        }
    }
    redirect("tenant/staff.php");
}

$team = tenant_find("users", [], ["sort" => ["role" => -1, "name" => 1]]);
$assigned = [];
foreach (tenant_find("events", [], ["projection" => ["assignedStaff" => 1]]) as $ev) {
    foreach ($ev["assignedStaff"] ?? [] as $sid) $assigned[$sid] = ($assigned[$sid] ?? 0) + 1;
}
$page_title = "Staff";
$active = "staff";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="grid-2">
    <div class="card">
        <h3>Your team</h3>
        <p class="muted small">Staff only see the events you assign to them (on each event's edit page) and only the areas ticked below.</p>
        <?php foreach ($team as $u): ?>
            <div class="list-row" style="align-items:flex-start;flex-wrap:wrap">
                <div class="cell-title"><span class="avatar"><?= e(strtoupper(substr($u["name"], 0, 1))) ?></span>
                    <div><b><?= e($u["name"]) ?></b><span class="muted small"><?= e($u["email"]) ?> &middot; <?= $u["role"] === "tenant_admin" ? "Admin" : "Staff &middot; " . ($assigned[sid($u)] ?? 0) . " event(s)" ?></span></div></div>
                <?php if ($u["role"] === "staff"): ?>
                    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                        <form method="post" class="perm-list" style="align-items:center">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= sid($u) ?>"><input type="hidden" name="action" value="permissions">
                            <?php foreach (STAFF_PERMISSIONS as $key => $label): ?>
                                <span class="check" style="margin:0"><input type="checkbox" id="p<?= sid($u) . $key ?>" name="permissions[]" value="<?= $key ?>" <?= in_array($key, $u["permissions"] ?? []) ? "checked" : "" ?>><label for="p<?= sid($u) . $key ?>"><?= ucfirst($key) ?></label></span>
                            <?php endforeach; ?>
                            <button class="btn btn-light btn-sm">Save</button>
                        </form>
                        <?= badge($u["status"]) ?>
                        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= sid($u) ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-ghost btn-sm"><?= $u["status"] === "active" ? "Deactivate" : "Activate" ?></button></form>
                    </div>
                <?php else: ?>
                    <span class="badge badge-purple">Full access</span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <form class="card validate-form" method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="add">
        <h3>Add staff member</h3>
        <div class="field" style="margin-top:12px"><label for="name">Full name</label><input id="name" name="name" value="<?= e(old("name")) ?>" data-rule="name"></div>
        <div class="field"><label for="email">Email (their login)</label><input type="email" id="email" name="email" value="<?= e(old("email")) ?>" data-rule="email"></div>
        <div class="field"><label for="phone">Phone</label><input id="phone" name="phone" value="<?= e(old("phone")) ?>" data-rule="phone" maxlength="11"></div>
        <div class="field"><label for="password">Temporary password</label><input type="password" id="password" name="password" data-rule="password" autocomplete="new-password"><p class="hint">8+ characters with a letter and a number. They can change it later.</p></div>
        <label>Permissions</label>
        <?php foreach (STAFF_PERMISSIONS as $key => $label): ?>
            <div class="check"><input type="checkbox" id="new<?= $key ?>" name="permissions[]" value="<?= $key ?>" <?= $key !== "customers" ? "checked" : "" ?>><label for="new<?= $key ?>"><?= e($label) ?></label></div>
        <?php endforeach; ?>
        <button class="btn" style="margin-top:8px">Add staff member</button>
    </form>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
