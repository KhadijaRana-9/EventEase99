<?php
/* Create or edit an event (?id=... to edit). */
require_once __DIR__ . "/../includes/functions.php";
require_role("tenant_admin", "staff");
require_permission("events");

$isAdmin = current_role() === "tenant_admin";
$event = null;
if (get_str("id") !== "" || post_str("id", 30) !== "") {
    $event = tenant_find_or_deny("events", is_post() ? post_str("id", 30) : get_str("id"), "tenant/events.php");
    if (!$isAdmin && !in_array(current_user_id(), $event["assignedStaff"] ?? [])) {
        flash("error", "You can only edit events assigned to you.");
        redirect("tenant/events.php");
    }
}

// Choices: platform categories + this tenant's own categories; this tenant's venues; this tenant's staff
$categories = db_find("categories", ['$or' => [["tenantId" => null], ["tenantId" => current_tenant_id()]]], ["sort" => ["name" => 1]]);
$venues = tenant_find("venues", ["status" => "available"], ["sort" => ["name" => 1]]);
if ($event && !in_array($event["venueId"], array_map("sid", $venues))) {
    $current = tenant_find_one("venues", ["_id" => oid($event["venueId"])]);
    if ($current) $venues[] = $current;   // keep the current venue selectable even if unavailable now
}
$staffList = $isAdmin ? tenant_find("users", ["role" => "staff", "status" => "active"], ["sort" => ["name" => 1]]) : [];

$errors = [];
$form = $event ?? ["title" => "", "description" => "", "categoryId" => "", "venueId" => "", "eventDate" => "", "startTime" => "",
    "price" => "", "capacity" => "", "image" => "", "status" => "draft", "isFeatured" => false, "assignedStaff" => []];

if (is_post()) {
    verify_csrf();
    $form["title"] = post_str("title", 120);
    $form["description"] = post_str("description", 3000);
    $form["categoryId"] = post_str("category_id", 30);
    $form["venueId"] = post_str("venue_id", 30);
    $form["eventDate"] = post_str("event_date", 10);
    $form["startTime"] = post_str("start_time", 5);
    $form["price"] = post_float("price");
    $form["capacity"] = post_int("capacity");
    $form["status"] = post_str("status", 20) === "published" ? "published" : "draft";
    $form["isFeatured"] = isset($_POST["is_featured"]);
    if ($isAdmin) {
        $chosen = is_array($_POST["staff"] ?? null) ? $_POST["staff"] : [];
        $validStaff = array_map("sid", $staffList);
        $form["assignedStaff"] = array_values(array_intersect(array_map("strval", $chosen), $validStaff));
    } elseif (!$event) {
        $form["assignedStaff"] = [current_user_id()];   // staff who create an event manage it
    }
    $imageUrl = post_str("image_url", 500);

    // Only categories/venues this tenant may use
    $category = null;
    foreach ($categories as $c) if (sid($c) === $form["categoryId"]) $category = $c;
    $venue = null;
    foreach ($venues as $v) if (sid($v) === $form["venueId"]) $venue = $v;

    $sold = $event ? $event["capacity"] - $event["availableSeats"] : 0;
    if (mb_strlen($form["title"]) < 3) $errors[] = "Enter an event title.";
    if (mb_strlen($form["description"]) < 20) $errors[] = "Describe the event in at least 20 characters.";
    if (!$category) $errors[] = "Choose a category.";
    if (!$venue) $errors[] = "Choose a venue. Add one under Venues first if the list is empty.";
    if (!valid_date($form["eventDate"])) $errors[] = "Choose the event date.";
    elseif ($form["eventDate"] < date("Y-m-d") && (!$event || $form["eventDate"] !== $event["eventDate"])) $errors[] = "The event date cannot be in the past.";
    if (!valid_time($form["startTime"])) $errors[] = "Enter a start time.";
    if ($form["price"] === null || $form["price"] < 0) $errors[] = "Ticket price cannot be negative.";
    if ($form["capacity"] === null || $form["capacity"] < 1) $errors[] = "Capacity must be at least 1.";
    elseif ($form["capacity"] < $sold) $errors[] = "Capacity cannot be lower than the $sold tickets already sold.";
    elseif ($venue && $form["capacity"] > $venue["capacity"]) $errors[] = "Capacity is larger than the venue holds (" . $venue["capacity"] . ").";
    if ($form["status"] === "published" && !tenant_is_active()) $errors[] = "Your workspace is not active yet, so save the event as a draft for now.";
    if ($imageUrl !== "" && !preg_match('#^https://#', $imageUrl)) $errors[] = "Image link must start with https://";

    [$uploaded, $uploadError] = $errors ? [null, null] : upload_image("image", "events");
    if ($uploadError) $errors[] = $uploadError;

    if (!$errors) {
        $data = [
            "title" => $form["title"], "description" => $form["description"],
            "categoryId" => sid($category), "categoryName" => $category["name"],
            "venueId" => sid($venue), "venueName" => $venue["name"], "city" => $venue["city"],
            "eventDate" => $form["eventDate"], "startTime" => $form["startTime"],
            "price" => round($form["price"], 2), "capacity" => $form["capacity"],
            "status" => $form["status"], "isFeatured" => $form["isFeatured"],
            "assignedStaff" => $form["assignedStaff"], "updatedAt" => now(),
        ];
        if ($uploaded) $data["image"] = $uploaded;
        elseif ($imageUrl !== "") $data["image"] = $imageUrl;

        if ($event) {
            $data["availableSeats"] = $form["capacity"] - $sold;   // keep sold seats
            tenant_update("events", ["_id" => $event["_id"]], ['$set' => $data]);
            log_activity("event_updated", $data["title"]);

            // Tell confirmed customers if something important changed
            $changes = [];
            if ($event["eventDate"] !== $data["eventDate"]) $changes[] = "date is now " . nice_date($data["eventDate"]);
            if ($event["startTime"] !== $data["startTime"]) $changes[] = "start time is now " . nice_time($data["startTime"]);
            if ($event["venueId"] !== $data["venueId"]) $changes[] = "venue is now " . $data["venueName"];
            if ($changes) {
                $text = $data["title"] . ": the " . implode(", the ", $changes) . ".";
                $bookings = tenant_find("bookings", ["eventId" => sid($event), "status" => "confirmed"]);
                foreach ($bookings as $b) {
                    notify($b["userId"], current_tenant_id(), "event_update", "Event updated", $text, "event-details.php?id=" . sid($event));
                    send_email($b["customerEmail"], "Update: " . $data["title"], "Hi " . $b["customerName"] . ",\n\n" . $text . "\nYour tickets are still valid.\n\nEventEase", current_tenant_id());
                }
                // Bookings keep a copy of the date for history lists
                tenant_update("bookings", ["eventId" => sid($event)], ['$set' => ["eventDate" => $data["eventDate"], "eventTitle" => $data["title"]]], true);
                flash("success", "Changes saved. " . count($bookings) . " customer(s) were notified about the change.");
            } else {
                tenant_update("bookings", ["eventId" => sid($event)], ['$set' => ["eventTitle" => $data["title"]]], true);
                flash("success", "Changes saved.");
            }
        } else {
            $data["availableSeats"] = $form["capacity"];
            $data["image"] = $data["image"] ?? "";
            $data["createdBy"] = current_user_id();
            tenant_insert("events", $data);
            log_activity("event_created", $data["title"]);
            flash("success", "Event created" . ($data["status"] === "published" ? " and published." : " as a draft."));
        }
        redirect("tenant/events.php");
    }
}

$page_title = $event ? "Edit event" : "Create event";
$active = "events";
include __DIR__ . "/../includes/dash-header.php";
?>
<form class="grid-2 validate-form" method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <?php if ($event): ?><input type="hidden" name="id" value="<?= sid($event) ?>"><?php endif; ?>
    <div class="card">
        <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
        <div class="field"><label for="title">Event title</label><input id="title" name="title" value="<?= e($form["title"]) ?>" data-rule="required" maxlength="120"></div>
        <div class="field"><label for="description">Description</label><textarea id="description" name="description" rows="6" data-rule="required"><?= e($form["description"]) ?></textarea></div>
        <div class="field-row">
            <div class="field"><label for="category_id">Category</label><select id="category_id" name="category_id">
                <option value="">Choose</option>
                <?php foreach ($categories as $c): ?><option value="<?= sid($c) ?>" <?= $form["categoryId"] === sid($c) ? "selected" : "" ?>><?= e($c["name"]) ?><?= $c["tenantId"] ? " (yours)" : "" ?></option><?php endforeach; ?>
            </select></div>
            <div class="field"><label for="venue_id">Venue</label><select id="venue_id" name="venue_id">
                <option value="">Choose</option>
                <?php foreach ($venues as $v): ?><option value="<?= sid($v) ?>" data-capacity="<?= (int)$v["capacity"] ?>" <?= $form["venueId"] === sid($v) ? "selected" : "" ?>><?= e($v["name"]) ?> (<?= e($v["city"]) ?>, <?= (int)$v["capacity"] ?> seats)</option><?php endforeach; ?>
            </select>
            <?php if (!$venues): ?><p class="hint">No venues yet. <a href="<?= url("tenant/venue-form.php") ?>">Add a venue</a>.</p><?php endif; ?></div>
        </div>
        <div class="field-row-3">
            <div class="field"><label for="event_date">Date</label><input type="date" id="event_date" name="event_date" value="<?= e($form["eventDate"]) ?>" min="<?= $event ? "" : date("Y-m-d") ?>" data-rule="required"></div>
            <div class="field"><label for="start_time">Start time</label><input type="time" id="start_time" name="start_time" value="<?= e($form["startTime"]) ?>" data-rule="required"></div>
            <div class="field"><label for="price">Ticket price (PKR)</label><input type="number" id="price" name="price" min="0" step="50" value="<?= e($form["price"]) ?>" data-rule="nonnegative"></div>
        </div>
        <div class="field"><label for="capacity">Tickets available (capacity)</label><input type="number" id="capacity" name="capacity" min="1" value="<?= e($form["capacity"]) ?>" data-rule="positive">
            <?php if ($event): ?><p class="hint"><?= $event["capacity"] - $event["availableSeats"] ?> sold &middot; <?= (int)$event["availableSeats"] ?> still available.</p><?php endif; ?></div>
    </div>
    <div class="stack">
        <div class="card">
            <h3>Image</h3>
            <img id="imgPreview" src="<?= e(img_url($form["image"])) ?>" alt="" style="border-radius:12px;margin:12px 0;aspect-ratio:16/9;object-fit:cover;width:100%">
            <div class="field"><label for="image">Upload (JPG, PNG or WebP, up to 2 MB)</label><input type="file" id="image" name="image" accept="image/png,image/jpeg,image/webp" data-preview="imgPreview"></div>
            <div class="field"><label for="image_url">Or image link (https)</label><input id="image_url" name="image_url" placeholder="https://images.unsplash.com/..." value="<?= preg_match('#^https://#', $form["image"]) ? e($form["image"]) : "" ?>"></div>
        </div>
        <div class="card">
            <h3>Publishing</h3>
            <div class="field" style="margin-top:12px"><label for="status">Status</label><select id="status" name="status">
                <option value="draft" <?= $form["status"] !== "published" ? "selected" : "" ?>>Draft (hidden)</option>
                <option value="published" <?= $form["status"] === "published" ? "selected" : "" ?> <?= tenant_is_active() ? "" : "disabled" ?>>Published (on sale)</option>
            </select><?php if (!tenant_is_active()): ?><p class="hint">Publishing opens once EventEase activates your workspace.</p><?php endif; ?></div>
            <div class="check"><input type="checkbox" id="is_featured" name="is_featured" <?= !empty($form["isFeatured"]) ? "checked" : "" ?>><label for="is_featured">Feature on the home page</label></div>
            <?php if ($isAdmin): ?>
                <h3 style="margin-top:16px">Assigned staff</h3>
                <?php if (!$staffList): ?><p class="hint">No staff yet. <a href="<?= url("tenant/staff.php") ?>">Add staff</a> to delegate events.</p><?php endif; ?>
                <?php foreach ($staffList as $s): ?>
                    <div class="check"><input type="checkbox" id="st<?= sid($s) ?>" name="staff[]" value="<?= sid($s) ?>" <?= in_array(sid($s), $form["assignedStaff"] ?? []) ? "checked" : "" ?>><label for="st<?= sid($s) ?>"><?= e($s["name"]) ?></label></div>
                <?php endforeach; ?>
            <?php endif; ?>
            <div style="display:flex;gap:10px;margin-top:14px">
                <button class="btn"><?= $event ? "Save changes" : "Create event" ?></button>
                <a class="btn btn-ghost" href="<?= url("tenant/events.php") ?>">Cancel</a>
            </div>
        </div>
    </div>
</form>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
