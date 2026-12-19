<?php
/* Super admin: platform-wide event categories (available to every tenant). */
require_once __DIR__ . "/../includes/functions.php";
require_role("super_admin");

if (is_post()) {
    verify_csrf();
    $action = post_str("action", 20);
    if ($action === "add" || $action === "edit") {
        $name = post_str("name", 50);
        $image = post_str("image", 500);
        if (mb_strlen($name) < 3) {
            flash("error", "Category name must be at least 3 characters.");
        } elseif ($image !== "" && !preg_match('#^https://#', $image)) {
            flash("error", "Image link must start with https://");
        } elseif ($action === "add") {
            if (db_insert("categories", ["tenantId" => null, "name" => $name, "image" => $image]) === false) {
                flash("error", "That category already exists.");
            } else {
                log_activity("category_created", $name);
                flash("success", "Category added.");
            }
        } else {
            $cat = db_find_one("categories", ["_id" => oid(post_str("id", 30)), "tenantId" => null]);
            if ($cat) {
                db_update("categories", ["_id" => $cat["_id"]], ['$set' => ["name" => $name, "image" => $image]]);
                db_update("events", ["categoryId" => sid($cat)], ['$set' => ["categoryName" => $name]], true);
                log_activity("category_updated", $name);
                flash("success", "Category saved.");
            }
        }
    } elseif ($action === "delete") {
        $cat = db_find_one("categories", ["_id" => oid(post_str("id", 30)), "tenantId" => null]);
        if ($cat && db_count("events", ["categoryId" => sid($cat)]) > 0) {
            flash("error", "\"" . $cat["name"] . "\" is used by events and cannot be deleted.");
        } elseif ($cat) {
            db_delete("categories", ["_id" => $cat["_id"]]);
            log_activity("category_deleted", $cat["name"]);
            flash("success", "Category deleted.");
        }
    }
    redirect("admin/categories.php");
}
$categories = db_find("categories", ["tenantId" => null], ["sort" => ["name" => 1]]);
$tenantCats = db_find("categories", ["tenantId" => ['$ne' => null]], ["sort" => ["name" => 1]]);
$names = tenant_names();
$page_title = "Categories";
$active = "categories";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="grid-2">
    <div class="card">
        <h3>Platform categories</h3>
        <?php foreach ($categories as $c): ?>
            <form method="post" class="list-row" style="gap:10px">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= sid($c) ?>">
                <?php if ($c["image"]): ?><img src="<?= e($c["image"]) ?>" alt="" style="width:46px;height:46px;border-radius:10px;object-fit:cover"><?php endif; ?>
                <label class="sr-only" for="n<?= sid($c) ?>">Name</label><input id="n<?= sid($c) ?>" name="name" value="<?= e($c["name"]) ?>" style="max-width:200px">
                <label class="sr-only" for="i<?= sid($c) ?>">Image link</label><input id="i<?= sid($c) ?>" name="image" value="<?= e($c["image"]) ?>" placeholder="Image link">
                <span class="muted small" style="white-space:nowrap"><?= db_count("events", ["categoryId" => sid($c)]) ?> events</span>
                <button class="btn btn-light btn-sm" name="action" value="edit">Save</button>
                <button class="btn btn-ghost btn-sm" name="action" value="delete" onclick="return confirm('Delete this category?')">Delete</button>
            </form>
        <?php endforeach; ?>
    </div>
    <div class="stack">
        <form class="card" method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="add">
            <h3>Add category</h3>
            <div class="field" style="margin-top:12px"><label for="name">Name</label><input id="name" name="name" maxlength="50"></div>
            <div class="field"><label for="image">Image link (https)</label><input id="image" name="image"></div>
            <button class="btn">Add category</button>
        </form>
        <div class="card">
            <h3>Tenant-specific categories</h3>
            <p class="muted small">Created by businesses for their own events; visible only to them.</p>
            <?php foreach ($tenantCats as $c): ?><div class="list-row"><b><?= e($c["name"]) ?></b><span class="muted small"><?= e($names[$c["tenantId"]]["name"] ?? "") ?></span></div><?php endforeach; ?>
            <?php if (!$tenantCats): ?><p class="muted">None yet.</p><?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
