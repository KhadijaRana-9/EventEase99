<?php
/* Customer profile inside this tenant: notes, phone, status, booking history. */
require_once __DIR__ . "/../includes/functions.php";
require_role("tenant_admin", "staff");
require_permission("customers");

$id = is_post() ? post_str("id", 30) : get_str("id", 30);
$customer = tenant_find_or_deny("customers", $id, "tenant/customers.php");

if (is_post()) {
    verify_csrf();
    $action = post_str("action", 20);
    if ($action === "save") {
        $phone = post_str("phone", 11);
        $notes = post_str("notes", 1000);
        if ($phone !== "" && !valid_phone($phone)) {
            flash("error", "Phone must be 11 digits starting with 03.");
        } else {
            // Only this tenant's copy changes; the person's own account is not touched
            tenant_update("customers", ["_id" => $customer["_id"]], ['$set' => ["phone" => $phone, "notes" => $notes, "updatedAt" => now()]]);
            log_activity("customer_updated", $customer["name"]);
            flash("success", "Customer details saved.");
        }
    } elseif ($action === "status" && current_role() === "tenant_admin") {
        $new = $customer["status"] === "blocked" ? "active" : "blocked";
        tenant_update("customers", ["_id" => $customer["_id"]], ['$set' => ["status" => $new]]);
        log_activity("customer_" . $new, $customer["name"]);
        flash("success", $new === "blocked" ? "Customer blocked. They can no longer book your events." : "Customer unblocked.");
    }
    redirect("tenant/customer-view.php?id=" . sid($customer));
}

$bookings = tenant_find("bookings", ["userId" => $customer["userId"]], ["sort" => ["createdAt" => -1]]);
$spent = array_sum(array_map(fn($b) => $b["status"] === "confirmed" ? $b["totalAmount"] : 0, $bookings));

$page_title = $customer["name"];
$active = "customers";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="grid-2">
    <div class="card">
        <div class="card-head"><h3>Booking history with your business</h3><span class="muted"><?= count($bookings) ?> bookings &middot; <?= money($spent) ?> spent</span></div>
        <?php if (!$bookings): ?><p class="muted">No bookings.</p><?php endif; ?>
        <div class="table-wrap"><table class="data">
            <?php foreach ($bookings as $b): ?>
                <tr>
                    <td><b><?= e($b["eventTitle"]) ?></b><br><span class="muted small"><?= e($b["reference"]) ?> &middot; <?= nice_date($b["eventDate"]) ?></span></td>
                    <td><?= (int)$b["quantity"] ?> tkt</td>
                    <td><?= money($b["totalAmount"]) ?></td>
                    <td><?= badge($b["status"]) ?></td>
                    <?php if (can("bookings")): ?><td><a class="btn btn-ghost btn-sm" href="<?= url("tenant/booking-view.php?id=" . sid($b)) ?>">Open</a></td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </table></div>
    </div>
    <div class="stack">
        <form class="card validate-form" method="post" novalidate>
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= sid($customer) ?>"><input type="hidden" name="action" value="save">
            <div class="card-head"><h3>Profile</h3><?= badge($customer["status"]) ?></div>
            <dl class="kv"><dt>Email</dt><dd><?= e($customer["email"]) ?></dd><dt>Customer since</dt><dd><?= nice_date($customer["createdAt"]) ?></dd></dl>
            <div class="field" style="margin-top:14px"><label for="phone">Phone</label><input id="phone" name="phone" value="<?= e($customer["phone"]) ?>" maxlength="11"></div>
            <div class="field"><label for="notes">Private notes (only your team sees these)</label><textarea id="notes" name="notes" maxlength="1000"><?= e($customer["notes"] ?? "") ?></textarea></div>
            <button class="btn">Save</button>
        </form>
        <?php if (current_role() === "tenant_admin"): ?>
        <form class="card" method="post" onsubmit="return confirm('<?= $customer["status"] === "blocked" ? "Unblock" : "Block" ?> this customer?');">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= sid($customer) ?>"><input type="hidden" name="action" value="status">
            <h3>Status</h3>
            <p class="muted small">Blocked customers cannot book your events. Their existing tickets stay valid.</p>
            <button class="btn <?= $customer["status"] === "blocked" ? "btn-success" : "btn-danger" ?> btn-sm"><?= $customer["status"] === "blocked" ? "Unblock customer" : "Block customer" ?></button>
        </form>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
