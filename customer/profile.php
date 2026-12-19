<?php
/* Customer profile + password change. */
require_once __DIR__ . "/../includes/functions.php";
require_role("customer");

if (is_post()) {
    verify_csrf();
    $action = post_str("action", 20);
    if ($action === "profile") {
        $name = post_str("name", 80);
        $phone = post_str("phone", 11);
        if (mb_strlen($name) < 3) flash("error", "Name must be at least 3 characters.");
        elseif (!valid_phone($phone)) flash("error", "Mobile number must be 11 digits starting with 03.");
        else {
            db_update("users", ["_id" => oid(current_user_id())], ['$set' => ["name" => $name, "phone" => $phone, "updatedAt" => now()]]);
            // keep each tenant's copy of this customer up to date
            db_update("customers", ["userId" => current_user_id()], ['$set' => ["name" => $name, "phone" => $phone]], true);
            $_SESSION["name"] = $name;
            flash("success", "Profile saved.");
        }
    } elseif ($action === "password") {
        $user = current_user();
        $error = !password_verify(post_raw("current"), $user["passwordHash"])
            ? "Your current password is not correct."
            : password_problem(post_raw("password"), post_raw("confirm"));
        if ($error) flash("error", $error);
        else {
            db_update("users", ["_id" => oid(current_user_id())], ['$set' => ["passwordHash" => password_hash(post_raw("password"), PASSWORD_DEFAULT)]]);
            log_activity("password_changed", "Customer changed password");
            flash("success", "Password changed.");
        }
    }
    redirect("customer/profile.php");
}
$user = current_user();
$page_title = "Profile";
$active = "profile";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="grid-2-even">
    <form class="card validate-form" method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="profile">
        <h3>Your details</h3>
        <div class="field" style="margin-top:14px"><label for="email">Email</label><input id="email" value="<?= e($user["email"]) ?>" disabled><p class="hint">Email cannot be changed because it is your login.</p></div>
        <div class="field"><label for="name">Full name</label><input id="name" name="name" value="<?= e($user["name"]) ?>" data-rule="name"></div>
        <div class="field"><label for="phone">Mobile number</label><input id="phone" name="phone" value="<?= e($user["phone"]) ?>" data-rule="phone" maxlength="11"></div>
        <button class="btn">Save changes</button>
    </form>
    <form class="card validate-form" method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <h3>Change password</h3>
        <div class="field" style="margin-top:14px"><label for="current">Current password</label><input type="password" id="current" name="current" data-rule="required" autocomplete="current-password"></div>
        <div class="field"><label for="password">New password</label><input type="password" id="password" name="password" data-rule="password" autocomplete="new-password"></div>
        <div class="field"><label for="confirm">Confirm new password</label><input type="password" id="confirm" name="confirm" data-rule="confirm" autocomplete="new-password"></div>
        <button class="btn">Change password</button>
    </form>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
