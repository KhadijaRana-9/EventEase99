<?php
/* Second half of the reset: checks the token and saves the new password. */
require_once __DIR__ . "/includes/functions.php";

$token = is_post() ? post_str("token", 100) : get_str("token", 100);
$reset = preg_match('/^[a-f0-9]{64}$/', $token)
    ? db_find_one("password_resets", ["tokenHash" => hash("sha256", $token), "used" => false, "expiresAt" => ['$gt' => now()]])
    : null;

if (is_post() && $reset) {
    verify_csrf();
    $password = post_raw("password");
    $error = password_problem($password, post_raw("confirm"));
    if ($error) {
        flash("error", $error);
        redirect("reset-password.php?token=" . $token);
    }
    db_update("users", ["_id" => oid($reset["userId"])], ['$set' => ["passwordHash" => password_hash($password, PASSWORD_DEFAULT)]]);
    db_update("password_resets", ["_id" => $reset["_id"]], ['$set' => ["used" => true, "usedAt" => now()]]);
    // Any other open reset links for this user stop working too
    db_update("password_resets", ["userId" => $reset["userId"], "used" => false], ['$set' => ["used" => true]], true);
    log_activity("password_reset", "Password changed with a reset link");
    flash("success", "Password changed. Log in with your new password.");
    redirect("login.php");
}

$page_title = "Choose a new password";
include __DIR__ . "/includes/header.php";
?>
<section class="page">
    <div class="container" style="max-width:480px">
        <div class="card">
            <h1>Choose a new password</h1>
            <?php if (!$reset): ?>
                <div class="alert alert-error" style="margin-top:16px">This reset link is invalid, already used or older than 30 minutes.</div>
                <a class="btn" href="<?= url("forgot-password.php") ?>">Request a new link</a>
            <?php else: ?>
                <form method="post" class="validate-form" novalidate style="margin-top:16px">
                    <?= csrf_field() ?>
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <div class="field"><label for="password">New password</label>
                        <input type="password" id="password" name="password" data-rule="password" autocomplete="new-password" required>
                        <p class="hint">8+ characters with a letter and a number.</p></div>
                    <div class="field"><label for="confirm">Confirm new password</label>
                        <input type="password" id="confirm" name="confirm" data-rule="confirm" autocomplete="new-password" required></div>
                    <button class="btn btn-block">Save new password</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php include __DIR__ . "/includes/footer.php"; ?>
