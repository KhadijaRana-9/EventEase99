<?php
/*
 * Forgot password: creates a one-time reset link.
 * - a random 32-byte token is emailed; only its SHA-256 hash is stored
 * - it expires after 30 minutes and works once
 * - the same message is shown whether or not the email exists
 */
require_once __DIR__ . "/includes/functions.php";

$sent = false;
if (is_post()) {
    verify_csrf();
    $email = strtolower(post_str("email", 150));
    if (valid_email($email)) {
        $user = db_find_one("users", ["email" => $email, "status" => "active"]);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            db_insert("password_resets", [
                "userId" => sid($user),
                "tokenHash" => hash("sha256", $token),
                "expiresAt" => date("Y-m-d H:i:s", time() + 30 * 60),
                "used" => false,
            ]);
            $scheme = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
            $link = $scheme . "://" . ($_SERVER["HTTP_HOST"] ?? "localhost") . url("reset-password.php?token=" . $token);
            send_email($email, "Reset your EventEase password",
                "Hi " . $user["name"] . ",\n\nUse this link within 30 minutes to choose a new password:\n$link\n\nIf you did not ask for this, ignore this email.\n\nEventEase",
                $user["tenantId"] ?? null);
            log_activity("password_reset_requested", "Reset link sent to " . $email, $user["tenantId"] ?? null);
        }
    }
    $sent = true;
}
$page_title = "Reset your password";
include __DIR__ . "/includes/header.php";
?>
<section class="page">
    <div class="container" style="max-width:480px">
        <div class="card">
            <h1>Forgot your password?</h1>
            <?php if ($sent): ?>
                <div class="alert alert-success" style="margin-top:16px">If an account uses that email, a reset link is on its way. It works for 30 minutes.</div>
                <p class="demo-note">Demo setup: without an email server, the message is saved in the super admin's Email outbox.</p>
            <?php else: ?>
                <p class="muted">Enter your account email and we will send a link to choose a new password.</p>
                <form method="post" class="validate-form" novalidate style="margin-top:16px">
                    <?= csrf_field() ?>
                    <div class="field"><label for="email">Email</label>
                        <input type="email" id="email" name="email" data-rule="email" autocomplete="email" required></div>
                    <button class="btn btn-block">Send reset link</button>
                </form>
            <?php endif; ?>
            <p style="margin-top:16px"><a href="<?= url("login.php") ?>">Back to log in</a></p>
        </div>
    </div>
</section>
<?php include __DIR__ . "/includes/footer.php"; ?>
