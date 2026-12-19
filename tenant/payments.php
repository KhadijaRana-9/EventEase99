<?php
/* Payment history + revenue summary for this tenant. */
require_once __DIR__ . "/../includes/functions.php";
require_role("tenant_admin");

$filter = [];
$status = get_str("status", 20);
if (in_array($status, ["success", "failed", "refund_pending", "refunded"])) $filter["status"] = $status;
$method = get_str("method", 10);
if (in_array($method, ["card", "wallet", "cash", "free"])) $filter["method"] = $method;
$from = get_str("from", 10);
$to = get_str("to", 10);
if (valid_date($from)) $filter["createdAt"]['$gte'] = $from . " 00:00:00";
if (valid_date($to)) $filter["createdAt"]['$lte'] = $to . " 23:59:59";

$all = tenant_find("payments", $filter, ["sort" => ["createdAt" => -1]]);
$sum = ["success" => 0, "refund_pending" => 0, "refunded" => 0, "failed" => 0];
foreach ($all as $p) $sum[$p["status"]] = ($sum[$p["status"]] ?? 0) + $p["amount"];

$perPage = 25;
$page = page_number();
$payments = array_slice($all, ($page - 1) * $perPage, $perPage);

$page_title = "Payments";
$active = "payments";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="demo-note" style="margin-bottom:18px">Online payments on EventEase are simulated (marked "Demo"). Cash payments recorded by your team are marked "Manual".</div>
<div class="stat-grid">
    <div class="stat"><div class="ico green"><?= icon("money") ?></div><div><b><?= money($sum["success"]) ?></b><span>Collected</span></div></div>
    <div class="stat"><div class="ico amber"><?= icon("clock") ?></div><div><b><?= money($sum["refund_pending"]) ?></b><span>Refunds pending</span></div></div>
    <div class="stat"><div class="ico navy"><?= icon("check") ?></div><div><b><?= money($sum["refunded"]) ?></b><span>Refunded</span></div></div>
    <div class="stat"><div class="ico red"><?= icon("card") ?></div><div><b><?= count(array_filter($all, fn($p) => $p["status"] === "failed")) ?></b><span>Failed attempts</span></div></div>
</div>
<div class="card">
    <form class="toolbar" method="get">
        <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">All</option>
            <?php foreach (["success", "failed", "refund_pending", "refunded"] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? "selected" : "" ?>><?= ucfirst(str_replace("_", " ", $s)) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="method">Method</label><select id="method" name="method"><option value="">All</option>
            <?php foreach (["card", "wallet", "cash", "free"] as $m): ?><option value="<?= $m ?>" <?= $method === $m ? "selected" : "" ?>><?= ucfirst($m) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="<?= e($from) ?>"></div>
        <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="<?= e($to) ?>"></div>
        <button class="btn btn-dark">Filter</button>
    </form>
    <?php if (!$payments): ?><div class="empty-state"><h3>No payments match</h3></div><?php else: ?>
    <div class="table-wrap"><table class="data">
        <thead><tr><th>Date</th><th>Booking</th><th>Event</th><th>Method</th><th>Amount</th><th>Status</th><th>Transaction</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
            <tr>
                <td class="small"><?= e($p["createdAt"]) ?></td>
                <td><a href="<?= url("tenant/booking-view.php?id=" . e($p["bookingId"])) ?>"><?= e($p["bookingReference"]) ?></a></td>
                <td><?= e($p["eventTitle"] ?? "") ?></td>
                <td><?= e(ucfirst($p["method"])) ?><?= $p["cardLast4"] ? " ••••" . e($p["cardLast4"]) : "" ?><?= $p["walletProvider"] ? " (" . e($p["walletProvider"]) . ")" : "" ?></td>
                <td><?= money($p["amount"]) ?></td>
                <td><?= badge($p["status"]) ?></td>
                <td class="small"><?= e($p["transactionRef"]) ?> <span class="badge <?= !empty($p["isSimulated"]) ? "badge-sample" : "badge-grey" ?>"><?= !empty($p["isSimulated"]) ? "Demo" : "Manual" ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?= pagination($page, $perPage, count($all)) ?>
    <?php endif; ?>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
