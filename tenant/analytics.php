<?php
/* Business analytics. Charts load their data from api/analytics.php (JSON). */
require_once __DIR__ . "/../includes/functions.php";
require_role("tenant_admin");

$page_title = "Analytics";
$active = "analytics";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="toolbar">
    <div class="field"><label for="range">Period</label>
        <select id="range" data-analytics-range>
            <option value="3">Last 3 months</option><option value="6" selected>Last 6 months</option><option value="12">Last 12 months</option>
        </select></div>
</div>
<div id="analytics" data-endpoint="<?= url("api/analytics.php") ?>">
    <div class="stat-grid">
        <div class="stat"><div class="ico green"><?= icon("money") ?></div><div><b data-total="revenue">-</b><span>Revenue (all time)</span></div></div>
        <div class="stat"><div class="ico"><?= icon("ticket") ?></div><div><b data-total="tickets">-</b><span>Tickets sold</span></div></div>
        <div class="stat"><div class="ico navy"><?= icon("list") ?></div><div><b data-total="bookings">-</b><span>Bookings</span></div></div>
        <div class="stat"><div class="ico amber"><?= icon("users") ?></div><div><b data-total="customers">-</b><span>Customers</span></div></div>
    </div>
    <div class="grid-2-even">
        <div class="card"><h3>Monthly revenue (PKR)</h3><div class="chart" data-slot="revenue"></div></div>
        <div class="card"><h3>Booking status</h3><div class="chart" data-slot="status"></div></div>
        <div class="card"><h3>Tickets sold by event</h3><div class="chart" data-slot="events"></div></div>
        <div class="card"><h3>Customer growth</h3><div class="chart" data-slot="growth"></div></div>
        <div class="card"><h3>Bookings per month</h3><div class="chart" data-slot="bookings"></div></div>
        <div class="card"><h3>Popular events</h3><div data-slot="popular"></div></div>
    </div>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
