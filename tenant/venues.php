<?php
/* Venues of this tenant: list and delete. */
require_once __DIR__ . "/../includes/functions.php";
require_role("tenant_admin");

if (is_post()) {
    verify_csrf();
    $venue = tenant_find_or_deny("venues", post_str("id", 30), "tenant/venues.php");
    $used = tenant_count("events", ["venueId" => sid($venue)]);
    if ($used > 0) {
        flash("error", "\"" . $venue["name"] . "\" is used by $used event(s). Mark it unavailable instead of deleting it.");
    } else {
        tenant_delete("venues", ["_id" => $venue["_id"]]);
        log_activity("venue_deleted", $venue["name"]);
        flash("success", "Venue deleted.");
    }
    redirect("tenant/venues.php");
}

$venues = tenant_find("venues", [], ["sort" => ["name" => 1]]);
$usage = [];
foreach (tenant_find("events", [], ["projection" => ["venueId" => 1]]) as $ev) {
    $usage[$ev["venueId"]] = ($usage[$ev["venueId"]] ?? 0) + 1;
}
$page_title = "Venues";
$active = "venues";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="quick-actions"><a class="btn" href="<?= url("tenant/venue-form.php") ?>"><?= icon("plus") ?>Add venue</a></div>
<?php if (!$venues): ?>
    <div class="empty-state"><h3>No venues yet</h3><p>Add the halls, lawns and rooms where you hold events. Every event needs one.</p></div>
<?php else: ?>
<div class="event-grid">
    <?php foreach ($venues as $v): ?>
        <article class="event-card">
            <div class="thumb"><img src="<?= e(img_url($v["image"] ?? "", "assets/images/placeholder-venue.svg")) ?>" alt="" loading="lazy"><span class="cat"><?= e($v["city"]) ?></span></div>
            <div class="body">
                <h3 style="margin-bottom:4px"><?= e($v["name"]) ?></h3>
                <p class="meta"><?= icon("pin") ?><?= e($v["address"]) ?></p>
                <p class="meta"><?= icon("users") ?>Capacity <?= (int)$v["capacity"] ?> &middot; <?= $usage[sid($v)] ?? 0 ?> event(s)</p>
                <?php if (!empty($v["facilities"])): ?><p class="small muted" style="margin-top:6px"><?= e(implode(" · ", $v["facilities"])) ?></p><?php endif; ?>
                <div class="foot">
                    <?= badge($v["status"]) ?>
                    <div class="actions">
                        <a class="btn btn-ghost btn-sm" href="<?= url("tenant/venue-form.php?id=" . sid($v)) ?>">Edit</a>
                        <form method="post" onsubmit="return confirm('Delete this venue?');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= sid($v) ?>"><button class="btn btn-ghost btn-sm">Delete</button></form>
                    </div>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
