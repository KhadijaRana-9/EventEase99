<?php
/*
 * setup.php - first-run setup.
 * 1. Checks that PHP can talk to MongoDB.
 * 2. If the database is empty, creates the indexes and sample data.
 * 3. Afterwards, only a logged-in super admin can reset the sample data.
 */
require_once __DIR__ . "/includes/functions.php";
require_once __DIR__ . "/database/seed.php";

$checks = [];
$checks["PHP mongodb extension"] = extension_loaded("mongodb");
$connected = false;
$dbError = "";
$userCount = 0;
if ($checks["PHP mongodb extension"]) {
    try {
        $userCount = db_count("users");
        $connected = true;
    } catch (Throwable $e) {
        error_log("[EventEase setup] " . $e->getMessage());
        // Short reason for the page, with any user:password@ part removed
        $dbError = preg_replace('#//[^@/\s]+@#', '//***@', $e->getMessage());
        $dbError = mb_substr($dbError, 0, 240);
    }
}
// Never print MONGO_URI here: online it contains the database password.
$checks[getenv("MONGO_URI") ? "MongoDB server reachable (online database)" : "MongoDB server reachable (this computer)"] = $connected;

$message = "";
$canReset = current_role() === "super_admin";

// Once the database has data, this page is private: only the super admin may see it.
// Visitors are sent to the home page, so no database details are ever shown publicly.
if ($connected && $userCount > 0 && !$canReset) {
    redirect("index.php");
}

if ($connected && is_post()) {
    verify_csrf();
    if ($userCount > 0 && $canReset && post_str("confirm_reset") !== "1") {
        $message = "Tick the box to confirm the reset.";
    } elseif ($userCount === 0 || $canReset) {
        ignore_user_abort(true);   // finish loading even if the browser tab is closed
        set_time_limit(300);
        $summary = seed_database();
        logout_user();
        flash("success", "Sample data created: {$summary['tenants']} tenants, {$summary['events']} events, {$summary['bookings']} bookings. Log in with an account below.");
        redirect("login.php");
    } else {
        $message = "Only a logged-in super admin can reset existing data.";
    }
}
$page_title = "Setup";
include __DIR__ . "/includes/header.php";
?>
<section class="page">
    <div class="container narrow">
        <div class="card">
            <h1>EventEase setup</h1>
            <p class="muted">Connects to MongoDB, creates the indexes and loads clearly marked sample data.</p>
            <?php if ($message): ?><div class="alert alert-error"><?= e($message) ?></div><?php endif; ?>

            <table class="data" style="margin:18px 0">
                <?php foreach ($checks as $label => $ok): ?>
                    <tr><td><?= e($label) ?></td><td><?= $ok ? badge("active") : badge("failed") ?></td></tr>
                <?php endforeach; ?>
                <?php if ($connected): ?>
                    <tr><td>Database "<?= e(MONGO_DB) ?>"</td><td><?= $userCount ? e($userCount) . " users found" : "Empty" ?></td></tr>
                <?php endif; ?>
            </table>

            <?php if (!$checks["PHP mongodb extension"]): ?>
                <div class="alert alert-error">Enable the extension: add <code>extension=mongodb</code> to C:\xampp\php\php.ini and restart Apache.</div>
            <?php elseif (!$connected): ?>
                <div class="alert alert-error">
                    <?php if (getenv("MONGO_URI")): ?>
                        Cannot reach the online database. Check the MONGO_URI setting (user name and password) and that Network Access in MongoDB Atlas allows 0.0.0.0/0.
                    <?php else: ?>
                        Start the MongoDB service (Windows Services &rarr; MongoDB Server), then refresh this page.
                    <?php endif; ?>
                    <?php if (!empty($dbError)): ?><br><small><?= e($dbError) ?></small><?php endif; ?>
                </div>
            <?php elseif ($userCount === 0): ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <button class="btn">Create database with sample data</button>
                </form>
            <?php else: ?>
                <p>The database is ready. <a href="<?= url("index.php") ?>">Open the website</a> or <a href="<?= url("login.php") ?>">log in</a>.</p>
                <?php if ($canReset): ?>
                    <form method="post" style="margin-top:12px">
                        <?= csrf_field() ?>
                        <label style="display:flex;gap:8px;align-items:flex-start;margin-bottom:12px">
                            <input type="checkbox" name="confirm_reset" value="1" required>
                            <span>I understand this deletes ALL data and reloads the sample data.</span>
                        </label>
                        <button class="btn btn-danger">Reset to sample data</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php include __DIR__ . "/includes/footer.php"; ?>
