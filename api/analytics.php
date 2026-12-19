<?php
/*
 * api/analytics.php - chart data as JSON.
 * The tenant comes from the SESSION (never from the URL), so a business
 * can only ever download its own numbers. Super admins get platform totals.
 */
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/analytics.php";
header("Content-Type: application/json; charset=utf-8");

if (!is_logged_in() || !in_array(current_role(), ["tenant_admin", "super_admin"], true)) {
    http_response_code(403);
    echo json_encode(["error" => "Not allowed"]);
    exit;
}
$months = (int)($_GET["months"] ?? 6);
$months = in_array($months, [3, 6, 12], true) ? $months : 6;
$tenantId = current_role() === "tenant_admin" ? current_tenant_id() : null;
echo json_encode(build_analytics($tenantId, null, $months));
