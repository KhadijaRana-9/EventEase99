<?php
/* My account for super admin, tenant admin and staff: name, phone, password. */
require_once __DIR__ . "/includes/functions.php";
require_role("super_admin", "tenant_admin", "staff");

if (is_post()) {
    verify_csrf();
    $user = current_user();
    if (post_str("action", 20) === "profile") {
        $name = post_str("name", 80);
        $phone = post_str("phone", 11);
        if (mb_strlen($name) < 3 || !valid_phone($phone)) {
            flash("error", "Enter your name and an 11-digit phone starting with 03.");
        } else {
            db_update("users", ["_id" => $user["_id"]], ['$set' => ["name" => $name, "phone" => $phone]]);
            $_SESSION["name"] = $name;
            flash("success", "Details saved.");
        }
    } else {
        $error = !password_verify(post_raw("current"), $user["passwordHash"])
            ? "Your current password is not correct."
            : password_problem(post_raw("password"), post_raw("confirm"));
        if ($error) {
            flash("error", $error);
        } else {
            db_update("users", ["_id" => $user["_id"]], ['$set' => ["passwordHash" => password_hash(post_raw("password"), PASSWORD_DEFAULT)]]);
            log_activity("password_changed", "Changed own password");
            flash("success", "Password changed.");
        }
    }
    redirect("account.php");
}
$user = current_user();
$page_title = "My account";
$active = "account";
include __DIR__ . "/includes/dash-header.php";
?>
<div class="grid-2-even">
    <form class="card validate-form" method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="profile">
        <h3>Your details</h3>
        <dl class="kv" style="margin:12px 0"><dt>Email (login)</dt><dd><?= e($user["email"]) ?></dd><dt>Role</dt><dd><?= e(ucwords(str_replace("_", " ", $user["role"]))) ?></dd>
            <?php if ($user["role"] === "staff"): ?><dt>Permissions</dt><dd><?= e(implode(", ", $user["permissions"]) ?: "None") ?></dd><?php endif; ?></dl>
        <div class="field"><label for="name">Full name</label><input id="name" name="name" value="<?= e($user["name"]) ?>" data-rule="name"></div>
        <div class="field"><label for="phone">Phone</label><input id="phone" name="phone" value="<?= e($user["phone"]) ?>" data-rule="phone" maxlength="11"></div>
        <button class="btn">Save</button>
    </form>
    <form class="card validate-form" method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <h3>Change password</h3>
        <div class="field" style="margin-top:12px"><label for="current">Current password</label><input type="password" id="current" name="current" data-rule="required" autocomplete="current-password"></div>
        <div class="field"><label for="password">New password</label><input type="password" id="password" name="password" data-rule="password" autocomplete="new-password"></div>
        <div class="field"><label for="confirm">Confirm new password</label><input type="password" id="confirm" name="confirm" data-rule="confirm" autocomplete="new-password"></div>
        <button class="btn">Change password</button>
    </form>
</div>
<?php include __DIR__ . "/includes/dash-footer.php"; ?>
