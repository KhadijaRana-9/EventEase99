<?php
require_once __DIR__ . "/includes/functions.php";
if (is_logged_in()) redirect(role_home(current_role()));
$page_title = "Create an account";
include __DIR__ . "/includes/header.php";
?>
<div class="auth-wrap">
    <div class="auth-visual" style="background-image:url('https://images.unsplash.com/photo-1530103862676-de8c9debad1d?auto=format&fit=crop&w=1200&q=80')">
        <div>
            <h2>Book in minutes</h2>
            <p>A free account keeps every ticket in one place, lets you cancel up to 24 hours before an event, and lets you review events you attended.</p>
        </div>
    </div>
    <div class="auth-panel">
        <div class="inner">
            <h1>Create your account</h1>
            <p class="muted">For guests booking tickets. Running events? <a href="<?= url("register-business.php") ?>">Register a business</a>.</p>
            <form method="post" action="<?= url("auth/register-process.php") ?>" class="validate-form" novalidate style="margin-top:20px">
                <?= csrf_field() ?>
                <div class="field"><label for="name">Full name</label>
                    <input id="name" name="name" value="<?= e(old("name")) ?>" data-rule="name" autocomplete="name" required></div>
                <div class="field-row">
                    <div class="field"><label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= e(old("email")) ?>" data-rule="email" autocomplete="email" required></div>
                    <div class="field"><label for="phone">Mobile number</label>
                        <input id="phone" name="phone" value="<?= e(old("phone")) ?>" data-rule="phone" placeholder="03001234567" maxlength="11" inputmode="numeric" required></div>
                </div>
                <div class="field-row">
                    <div class="field"><label for="password">Password</label>
                        <input type="password" id="password" name="password" data-rule="password" autocomplete="new-password" required>
                        <p class="hint">8+ characters with a letter and a number.</p></div>
                    <div class="field"><label for="confirm">Confirm password</label>
                        <input type="password" id="confirm" name="confirm" data-rule="confirm" autocomplete="new-password" required></div>
                </div>
                <button class="btn btn-block" type="submit">Create account</button>
            </form>
            <p style="margin-top:18px">Already registered? <a href="<?= url("login.php") ?>">Log in</a></p>
        </div>
    </div>
</div>
<?php include __DIR__ . "/includes/footer.php"; ?>
