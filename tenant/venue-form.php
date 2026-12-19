<?php
/* Add or edit a venue. */
require_once __DIR__ . "/../includes/functions.php";
require_role("tenant_admin");

$venue = null;
$idText = is_post() ? post_str("id", 30) : get_str("id", 30);
if ($idText !== "") {
    $venue = tenant_find_or_deny("venues", $idText, "tenant/venues.php");
}
$form = $venue ?? ["name" => "", "address" => "", "city" => current_tenant()["city"] ?? "", "capacity" => "", "facilities" => [], "image" => "", "status" => "available"];
$errors = [];

if (is_post()) {
    verify_csrf();
    $form["name"] = post_str("name", 100);
    $form["address"] = post_str("address", 200);
    $form["city"] = post_str("city", 60);
    $form["capacity"] = post_int("capacity");
    $form["status"] = post_str("status", 20) === "unavailable" ? "unavailable" : "available";
    $form["facilities"] = array_values(array_filter(array_map("trim", explode(",", post_str("facilities", 400)))));
    $imageUrl = post_str("image_url", 500);

    if (mb_strlen($form["name"]) < 3) $errors[] = "Enter the venue name.";
    if (mb_strlen($form["address"]) < 5) $errors[] = "Enter the address.";
    if ($form["city"] === "") $errors[] = "Enter the city.";
    if ($form["capacity"] === null || $form["capacity"] < 1) $errors[] = "Capacity must be at least 1.";
    if ($imageUrl !== "" && !preg_match('#^https://#', $imageUrl)) $errors[] = "Image link must start with https://";
    [$uploaded, $uploadError] = $errors ? [null, null] : upload_image("image", "venues");
    if ($uploadError) $errors[] = $uploadError;

    if (!$errors) {
        $data = ["name" => $form["name"], "address" => $form["address"], "city" => $form["city"], "capacity" => $form["capacity"],
                 "facilities" => $form["facilities"], "status" => $form["status"], "updatedAt" => now()];
        if ($uploaded) $data["image"] = $uploaded;
        elseif ($imageUrl !== "") $data["image"] = $imageUrl;
        if ($venue) {
            tenant_update("venues", ["_id" => $venue["_id"]], ['$set' => $data]);
            // Events show the venue name and city: keep them in sync
            tenant_update("events", ["venueId" => sid($venue)], ['$set' => ["venueName" => $data["name"], "city" => $data["city"]]], true);
            log_activity("venue_updated", $data["name"]);
            flash("success", "Venue saved.");
        } else {
            $data["image"] = $data["image"] ?? "";
            tenant_insert("venues", $data);
            log_activity("venue_created", $data["name"]);
            flash("success", "Venue added.");
        }
        redirect("tenant/venues.php");
    }
}
$page_title = $venue ? "Edit venue" : "Add venue";
$active = "venues";
include __DIR__ . "/../includes/dash-header.php";
?>
<form class="card validate-form" method="post" enctype="multipart/form-data" novalidate style="max-width:820px">
    <?= csrf_field() ?>
    <?php if ($venue): ?><input type="hidden" name="id" value="<?= sid($venue) ?>"><?php endif; ?>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <div class="field"><label for="name">Venue name</label><input id="name" name="name" value="<?= e($form["name"]) ?>" data-rule="required"></div>
    <div class="field"><label for="address">Address</label><input id="address" name="address" value="<?= e($form["address"]) ?>" data-rule="required"></div>
    <div class="field-row-3">
        <div class="field"><label for="city">City</label><input id="city" name="city" value="<?= e($form["city"]) ?>" data-rule="required"></div>
        <div class="field"><label for="capacity">Capacity (guests)</label><input type="number" id="capacity" name="capacity" min="1" value="<?= e($form["capacity"]) ?>" data-rule="positive"></div>
        <div class="field"><label for="status">Availability</label><select id="status" name="status">
            <option value="available">Available</option><option value="unavailable" <?= $form["status"] === "unavailable" ? "selected" : "" ?>>Unavailable</option></select></div>
    </div>
    <div class="field"><label for="facilities">Facilities (separate with commas)</label><input id="facilities" name="facilities" value="<?= e(implode(", ", $form["facilities"])) ?>" placeholder="Parking, Air conditioning, Stage"></div>
    <div class="field-row">
        <div class="field"><label for="image">Photo (JPG, PNG or WebP, up to 2 MB)</label><input type="file" id="image" name="image" accept="image/png,image/jpeg,image/webp"></div>
        <div class="field"><label for="image_url">Or photo link (https)</label><input id="image_url" name="image_url" value="<?= preg_match('#^https://#', $form["image"]) ? e($form["image"]) : "" ?>"></div>
    </div>
    <button class="btn"><?= $venue ? "Save venue" : "Add venue" ?></button>
    <a class="btn btn-ghost" href="<?= url("tenant/venues.php") ?>">Cancel</a>
</form>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
