<?php
/*
 * includes/analytics.php
 * Builds chart data from REAL bookings/payments/customers.
 * $tenantId = a tenant's id (tenant dashboard) or null (whole platform, super admin).
 * $eventIds = limit to these events (staff) or null.
 * Totals are calculated in PHP so the code is easy to follow.
 */

function last_months($count = 6)
{
    $months = [];
    for ($i = $count - 1; $i >= 0; $i--) {
        $months[] = date("Y-m", strtotime(date("Y-m-01") . " -$i months"));
    }
    return $months;
}

function build_analytics($tenantId, $eventIds = null, $months = 6)
{
    $base = $tenantId ? ["tenantId" => $tenantId] : [];
    $bookingFilter = $base;
    if ($eventIds !== null) {
        $bookingFilter["eventId"] = ['$in' => $eventIds];
    }
    $bookings = db_find("bookings", $bookingFilter, ["projection" => [
        "status" => 1, "quantity" => 1, "totalAmount" => 1, "createdAt" => 1, "eventId" => 1, "eventTitle" => 1, "tenantId" => 1,
    ]]);
    $monthKeys = last_months($months);
    $monthly = array_fill_keys($monthKeys, ["revenue" => 0, "bookings" => 0, "tickets" => 0]);
    $status = ["confirmed" => 0, "pending" => 0, "cancelled" => 0];
    $perEvent = [];

    foreach ($bookings as $b) {
        $status[$b["status"]] = ($status[$b["status"]] ?? 0) + 1;
        $month = substr($b["createdAt"], 0, 7);
        if (isset($monthly[$month])) {
            $monthly[$month]["bookings"]++;
            if ($b["status"] === "confirmed") {
                $monthly[$month]["revenue"] += $b["totalAmount"];
                $monthly[$month]["tickets"] += $b["quantity"];
            }
        }
        if ($b["status"] === "confirmed") {
            $key = $b["eventId"];
            $perEvent[$key] = $perEvent[$key] ?? ["title" => $b["eventTitle"], "tickets" => 0, "revenue" => 0];
            $perEvent[$key]["tickets"] += $b["quantity"];
            $perEvent[$key]["revenue"] += $b["totalAmount"];
        }
    }
    uasort($perEvent, fn($a, $b) => $b["tickets"] <=> $a["tickets"]);

    // Customer growth: cumulative customers at the end of each month
    $customers = db_find("customers", $base, ["projection" => ["createdAt" => 1]]);
    $growth = [];
    foreach ($monthKeys as $m) {
        $end = date("Y-m-t 23:59:59", strtotime($m . "-01"));
        $growth[$m] = count(array_filter($customers, fn($c) => $c["createdAt"] <= $end));
    }

    $labels = array_map(fn($m) => date("M", strtotime($m . "-01")), $monthKeys);
    return [
        "months"   => $labels,
        "revenue"  => array_column(array_values($monthly), "revenue"),
        "bookings" => array_column(array_values($monthly), "bookings"),
        "tickets"  => array_column(array_values($monthly), "tickets"),
        "status"   => $status,
        "topEvents" => array_slice(array_values($perEvent), 0, 6),
        "customerGrowth" => array_values($growth),
        "totals" => [
            "revenue"  => array_sum(array_map(fn($e) => $e["revenue"], $perEvent)),
            "tickets"  => array_sum(array_map(fn($e) => $e["tickets"], $perEvent)),
            "bookings" => count($bookings),
            "customers" => count($customers),
        ],
    ];
}

/** Puts chart settings into an HTML attribute (escaped). */
function chart_attr($config)
{
    return e(json_encode($config));
}
