<?php
require_once __DIR__ . "/includes/functions.php";
if (is_logged_in()) {
    redirect(role_home(current_role()));
}
// Where to go after login (only pages inside this site are accepted)
$next = get_str("next", 200);
if ($next !== "" && !preg_match('#^[a-z0-9\-/]+\.php(\?[a-z0-9=&_\-]*)?$#i', $next)) {
    $next = "";
}
$page_title = "Log in";
include __DIR__ . "/includes/header.php";
?>
<div class="auth-wrap">
    <div class="auth-visual" style="background-image:url('https://images.unsplash.com/photo-1459749411175-04bf5292ceea?auto=format&fit=crop&w=1200&q=80')">
        <div>
            <h2>Welcome back</h2>
            <p>One login for everyone: guests see their tickets, businesses manage their workspace, and the platform team runs EventEase.</p>
        </div>
    </div>
    <div class="auth-panel">
        <div class="inner">
            <h1>Log in</h1>
            <p class="muted">Use the email you registered with.</p>
            <form method="post" action="<?= url("auth/login-process.php") ?>" class="validate-form" novalidate style="margin-top:20px">
                <?= csrf_field() ?>
                <input type="hidden" name="next" value="<?= e($next) ?>">
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e(old("email")) ?>" data-rule="email" autocomplete="email" required>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" data-rule="required" autocomplete="current-password" required>
                </div>
                <div style="display:flex;justify-content:flex-end;margin:-6px 0 14px"><a class="small" href="<?= url("forgot-password.php") ?>">Forgot password?</a></div>
                <button class="btn btn-block" type="submit">Log in</button>
            </form>
            <p style="margin-top:18px">New here? <a href="<?= url("register.php") ?>">Create a customer account</a> or <a href="<?= url("register-business.php") ?>">register a business</a>.</p>

            <details class="demo-logins">
                <summary>Sample accounts for the demo</summary>
                <table>
                    <tr><td>Super admin</td><td>admin@eventease.pk</td><td>Admin@123</td></tr>
                    <tr><td>Tenant admin</td><td>owner@royaloccasions.pk</td><td>Tenant@123</td></tr>
                    <tr><td>Tenant admin</td><td>owner@techsummit.pk</td><td>Tenant@123</td></tr>
                    <tr><td>Staff</td><td>manager@royaloccasions.pk</td><td>Staff@123</td></tr>
                    <tr><td>Customer</td><td>ayesha@example.com</td><td>Customer@123</td></tr>
                </table>
            </details>
        </div>
    </div>
</div>
<?php include __DIR__ . "/includes/footer.php"; ?>
