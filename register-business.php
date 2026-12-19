<?php
require_once __DIR__ . "/includes/functions.php";
if (is_logged_in()) redirect(role_home(current_role()));

$businessTypes = ["Weddings & galas", "Conferences & workshops", "Concerts & festivals", "Birthday parties", "Corporate events", "Other events"];
$page_title = "Register your business";
include __DIR__ . "/includes/header.php";
?>
<section class="page-banner">
    <div class="container">
        <h1>Start your EventEase workspace</h1>
        <p>A private dashboard for your events, venues, bookings, customers, staff and revenue. Free to register.</p>
    </div>
</section>
<div class="container narrow" style="margin-top:-40px;position:relative">
    <form class="card validate-form" method="post" action="<?= url("auth/business-process.php") ?>" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <h2>Your business</h2>
        <p class="muted">This is what guests see on your public organizer page.</p>
        <div class="field" style="margin-top:16px"><label for="business_name">Business name</label>
            <input id="business_name" name="business_name" value="<?= e(old("business_name")) ?>" data-rule="name" required></div>
        <div class="field-row">
            <div class="field"><label for="category">Business category</label>
                <select id="category" name="category">
                    <?php foreach ($businessTypes as $t): ?><option <?= old("category") === $t ? "selected" : "" ?>><?= e($t) ?></option><?php endforeach; ?>
                </select></div>
            <div class="field"><label for="city">City</label>
                <input id="city" name="city" value="<?= e(old("city")) ?>" data-rule="required" placeholder="Lahore" required></div>
        </div>
        <div class="field-row">
            <div class="field"><label for="business_email">Business email</label>
                <input type="email" id="business_email" name="business_email" value="<?= e(old("business_email")) ?>" data-rule="email" required></div>
            <div class="field"><label for="business_phone">Business phone</label>
                <input id="business_phone" name="business_phone" value="<?= e(old("business_phone")) ?>" data-rule="phone" maxlength="11" inputmode="numeric" placeholder="03001234567" required></div>
        </div>
        <div class="field"><label for="logo">Logo (optional)</label>
            <input type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp">
            <p class="hint">JPG, PNG or WebP, up to 2 MB. You can add it later in Settings.</p></div>

        <h2 style="margin-top:26px">Owner account</h2>
        <p class="muted">You will log in with this. It becomes the workspace's first admin.</p>
        <div class="field-row" style="margin-top:16px">
            <div class="field"><label for="owner_name">Your full name</label>
                <input id="owner_name" name="owner_name" value="<?= e(old("owner_name")) ?>" data-rule="name" required></div>
            <div class="field"><label for="owner_email">Login email</label>
                <input type="email" id="owner_email" name="owner_email" value="<?= e(old("owner_email")) ?>" data-rule="email" required></div>
        </div>
        <div class="field-row">
            <div class="field"><label for="password">Password</label>
                <input type="password" id="password" name="password" data-rule="password" autocomplete="new-password" required>
                <p class="hint">8+ characters with a letter and a number.</p></div>
            <div class="field"><label for="confirm">Confirm password</label>
                <input type="password" id="confirm" name="confirm" data-rule="confirm" autocomplete="new-password" required></div>
        </div>
        <p class="hint">New workspaces start as <b>pending</b>. You can set everything up straight away; your events go public once the EventEase team activates the workspace.</p>
        <button class="btn" type="submit" style="margin-top:8px">Create workspace</button>
    </form>
</div>
<?php include __DIR__ . "/includes/footer.php"; ?>
