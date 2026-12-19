<?php
/* Business profile, logo, branding, contact details and the tenant's own categories. */
require_once __DIR__ . "/../includes/functions.php";
require_role("tenant_admin");

$tenant = current_tenant();
if (is_post()) {
    verify_csrf();
    $action = post_str("action", 20);
    if ($action === "profile") {
        $data = [
            "name" => post_str("name", 80), "tagline" => post_str("tagline", 140), "category" => post_str("category", 60),
            "email" => strtolower(post_str("email", 150)), "phone" => post_str("phone", 11),
            "city" => post_str("city", 60), "address" => post_str("address", 200), "brandColor" => post_str("brand_color", 7),
        ];
        $error = mb_strlen($data["name"]) < 3 ? "Business name must be at least 3 characters."
            : (!valid_email($data["email"]) ? "Enter a valid business email."
            : (!valid_phone($data["phone"]) ? "Phone must be 11 digits starting with 03."
            : (!preg_match('/^#[0-9a-fA-F]{6}$/', $data["brandColor"]) ? "Choose a brand colour." : null)));
        [$logo, $uploadError] = $error ? [null, null] : upload_image("logo", "logos");
        $error = $error ?: $uploadError;
        if ($error) {
            flash("error", $error);
        } else {
            if ($logo) $data["logo"] = $logo;
            if (isset($_POST["remove_logo"])) $data["logo"] = "";
            $data["updatedAt"] = now();
            db_update("tenants", ["_id" => oid(current_tenant_id())], ['$set' => $data]);   // only its own tenant document
            log_activity("tenant_profile_updated", $data["name"]);
            flash("success", "Business profile saved.");
        }
    } elseif ($action === "add_category") {
        $name = post_str("category_name", 50);
        if (mb_strlen($name) < 3) {
            flash("error", "Category name must be at least 3 characters.");
        } elseif (db_count("categories", ["tenantId" => null, "name" => $name]) > 0) {
            flash("error", "\"$name\" already exists as a platform category.");
        } elseif (tenant_insert("categories", ["name" => $name, "image" => ""]) === false) {
            flash("error", "You already have that category.");
        } else {
            log_activity("category_created", $name);
            flash("success", "Category added. It appears in your event form.");
        }
    } elseif ($action === "delete_category") {
        $cat = tenant_find_or_deny("categories", post_str("id", 30), "tenant/settings.php");
        if (tenant_count("events", ["categoryId" => sid($cat)]) > 0) {
            flash("error", "This category is used by events, so it cannot be deleted.");
        } else {
            tenant_delete("categories", ["_id" => $cat["_id"]]);
            flash("success", "Category deleted.");
        }
    }
    redirect("tenant/settings.php");
}
$myCategories = tenant_find("categories", [], ["sort" => ["name" => 1]]);
$page_title = "Settings";
$active = "settings";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="grid-2">
    <form class="card validate-form" method="post" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="profile">
        <div class="card-head"><h3>Business profile</h3><a class="btn btn-ghost btn-sm" href="<?= url("organizer.php?slug=" . urlencode($tenant["slug"])) ?>">View public page</a></div>
        <div class="field-row">
            <div class="field"><label for="name">Business name</label><input id="name" name="name" value="<?= e($tenant["name"]) ?>" data-rule="name"></div>
            <div class="field"><label for="category">Business category</label><input id="category" name="category" value="<?= e($tenant["category"]) ?>"></div>
        </div>
        <div class="field"><label for="tagline">Tagline (shown on your public page)</label><input id="tagline" name="tagline" value="<?= e($tenant["tagline"]) ?>" maxlength="140"></div>
        <div class="field-row">
            <div class="field"><label for="email">Contact email</label><input type="email" id="email" name="email" value="<?= e($tenant["email"]) ?>" data-rule="email"></div>
            <div class="field"><label for="phone">Contact phone</label><input id="phone" name="phone" value="<?= e($tenant["phone"]) ?>" data-rule="phone" maxlength="11"></div>
        </div>
        <div class="field-row">
            <div class="field"><label for="city">City</label><input id="city" name="city" value="<?= e($tenant["city"]) ?>"></div>
            <div class="field"><label for="address">Address</label><input id="address" name="address" value="<?= e($tenant["address"] ?? "") ?>"></div>
        </div>
        <div class="field-row">
            <div class="field"><label for="brand_color">Brand colour</label><input type="color" id="brand_color" name="brand_color" value="<?= e($tenant["brandColor"]) ?>"></div>
            <div class="field"><label for="logo">Logo (JPG, PNG or WebP, up to 2 MB)</label><input type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp" data-preview="logoPreview"></div>
        </div>
        <div style="display:flex;gap:14px;align-items:center;margin-bottom:16px">
            <img id="logoPreview" src="<?= e(img_url($tenant["logo"], "assets/images/placeholder-logo.svg")) ?>" alt="Current logo" style="width:64px;height:64px;border-radius:14px;object-fit:cover;background:var(--lavender)">
            <?php if ($tenant["logo"]): ?><span class="check"><input type="checkbox" id="remove_logo" name="remove_logo"><label for="remove_logo">Remove logo</label></span><?php endif; ?>
        </div>
        <button class="btn">Save profile</button>
    </form>
    <div class="stack">
        <div class="card">
            <h3>Workspace</h3>
            <dl class="kv" style="margin-top:12px">
                <dt>Tenant ID</dt><dd style="word-break:break-all"><?= e(current_tenant_id()) ?></dd>
                <dt>Public address</dt><dd>organizer.php?slug=<?= e($tenant["slug"]) ?></dd>
                <dt>Status</dt><dd><?= badge($tenant["status"]) ?></dd>
                <dt>Created</dt><dd><?= nice_date($tenant["createdAt"]) ?></dd>
            </dl>
        </div>
        <div class="card">
            <h3>Your event categories</h3>
            <p class="muted small">Platform categories are always available. Add your own for special event types.</p>
            <?php foreach ($myCategories as $c): ?>
                <div class="list-row"><b><?= e($c["name"]) ?></b>
                    <form method="post" onsubmit="return confirm('Delete this category?');"><?= csrf_field() ?><input type="hidden" name="action" value="delete_category"><input type="hidden" name="id" value="<?= sid($c) ?>"><button class="btn btn-ghost btn-sm">Delete</button></form></div>
            <?php endforeach; ?>
            <form method="post" style="display:flex;gap:8px;margin-top:12px">
                <?= csrf_field() ?><input type="hidden" name="action" value="add_category">
                <label for="category_name" class="sr-only">New category</label>
                <input id="category_name" name="category_name" placeholder="e.g. Mehndi nights" maxlength="50">
                <button class="btn btn-light">Add</button>
            </form>
        </div>
        <div class="card"><h3>Account</h3><p class="muted small">Change your own password and details.</p><a class="btn btn-ghost btn-sm" href="<?= url("account.php") ?>">My account</a></div>
    </div>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
