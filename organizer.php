<?php
/* A tenant's public, branded page: logo, colour, contact details, its events. */
require_once __DIR__ . "/includes/functions.php";

$slug = get_str("slug", 80);
$org = $slug !== "" ? db_find_one("tenants", ["slug" => $slug]) : null;
$isOwn = $org && current_tenant_id() === sid($org);
if (!$org || ($org["status"] !== "active" && !$isOwn && current_role() !== "super_admin")) {
    flash("error", "That organizer page is not available.");
    redirect("events.php");
}
$events = db_find("events", ["tenantId" => sid($org), "status" => "published", "eventDate" => ['$gte' => date("Y-m-d")]], ["sort" => ["eventDate" => 1]]);
$reviews = db_find("reviews", ["tenantId" => sid($org)], ["sort" => ["createdAt" => -1], "limit" => 3]);

$page_title = $org["name"];
include __DIR__ . "/includes/header.php";
$brand = preg_match('/^#[0-9a-f]{6}$/i', $org["brandColor"] ?? "") ? $org["brandColor"] : "#5b3fd6";
?>
<section class="page-banner" style="background:linear-gradient(120deg, var(--navy) 40%, <?= e($brand) ?>)">
    <div class="container" style="display:flex;gap:22px;align-items:center;flex-wrap:wrap">
        <?php if ($org["logo"]): ?>
            <img src="<?= e(img_url($org["logo"])) ?>" alt="<?= e($org["name"]) ?> logo" style="width:84px;height:84px;border-radius:20px;object-fit:cover;background:#fff">
        <?php else: ?>
            <span style="width:84px;height:84px;border-radius:20px;background:<?= e($brand) ?>;display:grid;place-items:center;font-size:2rem;font-weight:800;border:3px solid rgba(255,255,255,.3)"><?= e(substr($org["name"], 0, 1)) ?></span>
        <?php endif; ?>
        <div>
            <h1><?= e($org["name"]) ?></h1>
            <p><?= e($org["tagline"]) ?></p>
            <p class="small"><?= e($org["category"]) ?> &middot; <?= e($org["city"]) ?> &middot; <?= e($org["email"]) ?> &middot; <?= e($org["phone"]) ?></p>
        </div>
    </div>
</section>
<section class="section" style="padding-top:40px">
    <div class="container">
        <?php if ($org["status"] !== "active"): ?><div class="alert alert-info">Preview: this page is hidden from the public until the workspace is active.</div><?php endif; ?>
        <div class="section-head"><h2 class="section-title">Upcoming events</h2></div>
        <?php if ($events): ?>
            <div class="event-grid"><?php foreach ($events as $ev) event_card($ev); ?></div>
        <?php else: ?>
            <div class="empty-state"><h3>No upcoming events</h3><p><?= e($org["name"]) ?> has nothing on sale right now.</p></div>
        <?php endif; ?>

        <?php if ($reviews): ?>
            <div class="section-head" style="margin-top:48px"><h2 class="section-title">Recent reviews</h2></div>
            <div class="review-grid">
                <?php foreach ($reviews as $r): ?>
                    <figure class="review"><div><?= stars($r["rating"]) ?> <?php if (!empty($r["isSample"])): ?><span class="badge badge-sample">Sample review</span><?php endif; ?></div>
                        <blockquote><?= e($r["comment"]) ?></blockquote>
                        <figcaption class="muted small"><?= e($r["userName"]) ?> &middot; <?= e($r["eventTitle"]) ?></figcaption></figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php include __DIR__ . "/includes/footer.php"; ?>
