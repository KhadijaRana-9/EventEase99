<?php
/*
 * tests/isolation.php - AUTOMATED TENANT ISOLATION TEST
 * Open in the browser while logged in as the super admin:
 *   http://localhost/EventEase-MongoDB/tests/isolation.php
 *
 * It pretends to be Tenant A (by setting the tenant in a temporary
 * session) and tries to read, change and delete Tenant B's records using
 * the same helper functions every tenant page uses. Every attempt must
 * fail. Then it does the same from Tenant B's side.
 * Nothing real is changed: the only record it creates is deleted again.
 */
require_once __DIR__ . "/../includes/functions.php";
require_role("super_admin");
// The test below pretends to be tenant A, then tenant B, by changing $_SESSION.
// Close the session first, so those changes are never saved: the admin stays
// an admin even if this page is stopped halfway.
session_write_close();
set_time_limit(120);

$tenants = db_find("tenants", ["status" => "active"], ["sort" => ["createdAt" => 1], "limit" => 2]);
if (count($tenants) < 2) {
    die("Need at least two active tenants to run this test.");
}
$results = [];
$realSession = $_SESSION;   // put the admin session back afterwards

function test($name, $passed)
{
    global $results;
    $results[] = [$name, $passed];
}

foreach ([[$tenants[0], $tenants[1]], [$tenants[1], $tenants[0]]] as [$me, $other]) {
    $A = $me["name"];
    $B = $other["name"];
    $_SESSION["tenant_id"] = sid($me);      // act as tenant A
    $_SESSION["role"] = "tenant_admin";

    foreach (["events", "bookings", "customers", "venues", "payments"] as $collection) {
        $theirs = db_find_one($collection, ["tenantId" => sid($other)]);
        if (!$theirs) {
            test("$A vs $B: $B has no $collection to test", true);
            continue;
        }
        $id = $theirs["_id"];
        test("$A cannot READ $B's $collection record", tenant_find_one($collection, ["_id" => $id]) === null);
        test("$A's $collection list contains none of $B's records",
            count(array_filter(tenant_find($collection), fn($r) => $r["tenantId"] !== sid($me))) === 0);
        test("$A cannot UPDATE $B's $collection record", tenant_update($collection, ["_id" => $id], ['$set' => ["isolationTest" => true]]) === 0);
        test("$A cannot DELETE $B's $collection record", tenant_delete($collection, ["_id" => $id]) === 0);
        test("$B's $collection record is unchanged", db_find_one($collection, ["_id" => $id, "isolationTest" => true]) === null);
    }

    // Inserting with someone else's tenantId is overwritten with our own
    $newId = tenant_insert("venues", ["name" => "Isolation test venue", "tenantId" => sid($other), "city" => "Test", "capacity" => 1]);
    $saved = db_find_one("venues", ["_id" => oid($newId)]);
    test("$A's insert is stored under $A even if $B's tenantId is sent", $saved && $saved["tenantId"] === sid($me));
    db_delete("venues", ["_id" => oid($newId)]);

    // A tenant can never change a record's tenantId
    $mine = db_find_one("events", ["tenantId" => sid($me)]);
    if ($mine) {
        tenant_update("events", ["_id" => $mine["_id"]], ['$set' => ["tenantId" => sid($other)]]);
        test("$A cannot move its own event to $B", db_find_one("events", ["_id" => $mine["_id"]])["tenantId"] === sid($me));
    }
}
$_SESSION = $realSession;

$passed = count(array_filter($results, fn($r) => $r[1]));
$page_title = "Isolation test";
$active = "activity";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="card">
    <div class="card-head">
        <h3>Tenant isolation: <?= e($tenants[0]["name"]) ?> vs <?= e($tenants[1]["name"]) ?></h3>
        <span class="badge <?= $passed === count($results) ? "badge-green" : "badge-red" ?>"><?= $passed ?> / <?= count($results) ?> passed</span>
    </div>
    <div class="table-wrap"><table class="data">
        <?php foreach ($results as [$name, $ok]): ?>
            <tr><td><?= e($name) ?></td><td><?= $ok ? badge("success") : badge("failed") ?></td></tr>
        <?php endforeach; ?>
    </table></div>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>
