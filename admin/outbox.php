<?php
/* Super admin: copies of every email the system sent (useful without an SMTP server). */
require_once __DIR__ . "/../includes/functions.php";
require_role("super_admin");

$q = get_str("q", 80);
$filter = $q !== "" ? ['$or' => [["to" => search_regex($q)], ["subject" => search_regex($q)]]] : [];
$mails = db_find("email_outbox", $filter, ["sort" => ["createdAt" => -1], "limit" => 60]);

$page_title = "Email outbox";
$active = "outbox";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="demo-note" style="margin-bottom:18px">Every email is stored here. "Delivered" means PHP mail() accepted it; on a local XAMPP without SMTP they stay "Not sent" but remain readable here.</div>
<div class="card">
    <form class="toolbar" method="get"><div class="field grow"><label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Recipient or subject"></div><button class="btn btn-dark">Search</button></form>
    <?php if (!$mails): ?><div class="empty-state"><h3>No emails yet</h3></div><?php endif; ?>
    <?php foreach ($mails as $m): ?>
        <details class="list-row" style="display:block">
            <summary style="cursor:pointer;display:flex;justify-content:space-between;gap:12px">
                <span><b><?= e($m["subject"]) ?></b><br><span class="muted small">To <?= e($m["to"]) ?> &middot; <?= e($m["createdAt"]) ?></span></span>
                <span class="badge <?= $m["delivered"] ? "badge-green" : "badge-grey" ?>"><?= $m["delivered"] ? "Delivered" : "Not sent" ?></span>
            </summary>
            <pre style="white-space:pre-wrap;font-family:inherit;background:var(--grey-bg);padding:14px;border-radius:10px;margin-top:10px"><?= e($m["body"]) ?></pre>
        </details>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
