<?php
/* Notification inbox for every role. A user only ever sees their own notifications. */
require_once __DIR__ . "/includes/functions.php";
require_login();

$mine = ["userId" => current_user_id()];
if (is_post()) {
    verify_csrf();
    if (post_str("action", 20) === "read_all") {
        db_update("notifications", $mine + ["isRead" => false], ['$set' => ["isRead" => true]], true);
        flash("success", "All notifications marked as read.");
    } else {
        $id = oid(post_str("id", 30));
        if ($id) {
            $n = db_find_one("notifications", $mine + ["_id" => $id]);
            db_update("notifications", $mine + ["_id" => $id], ['$set' => ["isRead" => true]]);
            // Open the linked page (only links inside this site)
            if ($n && $n["link"] !== "" && preg_match('#^[a-z0-9\-/]+\.php(\?[a-z0-9=&_\-\#]*)?$#i', $n["link"])) {
                redirect($n["link"]);
            }
        }
    }
    redirect("notifications.php");
}

$show = get_str("show") === "unread" ? "unread" : "all";
$filter = $show === "unread" ? $mine + ["isRead" => false] : $mine;
$items = db_find("notifications", $filter, ["sort" => ["createdAt" => -1], "limit" => 100]);

$page_title = "Notifications";
$active = "notifications";
include __DIR__ . "/includes/dash-header.php";
?>
<div class="card">
    <div class="card-head">
        <div class="quick-actions" style="margin:0">
            <a class="btn btn-sm <?= $show === "all" ? "" : "btn-ghost" ?>" href="?show=all">All</a>
            <a class="btn btn-sm <?= $show === "unread" ? "" : "btn-ghost" ?>" href="?show=unread">Unread (<?= unread_count() ?>)</a>
        </div>
        <?php if (unread_count()): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="btn btn-light btn-sm">Mark all as read</button></form>
        <?php endif; ?>
    </div>
    <?php if (!$items): ?><div class="empty-state"><h3>You're all caught up</h3><p>New bookings, cancellations and updates appear here.</p></div><?php endif; ?>
    <?php foreach ($items as $n): ?>
        <div class="notif <?= $n["isRead"] ? "read" : "unread" ?>">
            <span class="dot" aria-hidden="true"></span>
            <div style="flex:1">
                <b><?= e($n["title"]) ?></b> <?php if (!$n["isRead"]): ?><span class="badge badge-purple">New</span><?php endif; ?>
                <p style="margin:2px 0"><?= e($n["message"]) ?></p>
                <span class="muted small"><?= time_ago($n["createdAt"]) ?></span>
            </div>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= sid($n) ?>">
                <button class="btn btn-ghost btn-sm"><?= $n["link"] ? "Open" : "Mark read" ?></button></form>
        </div>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . "/includes/dash-footer.php"; ?>
