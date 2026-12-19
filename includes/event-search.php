<?php
/*
 * Builds the MongoDB filter + sort for the public event search.
 * Shared by events.php (normal page) and api/events.php (live search),
 * so both always return the same results.
 */
function event_search_query($input)
{
    $filter = public_event_filter();

    $q = trim((string)($input["q"] ?? ""));
    if ($q !== "") {
        $regex = search_regex(mb_substr($q, 0, 80));
        $filter['$or'] = [["title" => $regex], ["venueName" => $regex], ["description" => $regex]];
    }
    $category = trim((string)($input["category"] ?? ""));
    if ($category !== "") {
        $filter["categoryName"] = $category;
    }
    $city = trim((string)($input["city"] ?? ""));
    if ($city !== "") {
        $filter["city"] = $city;
    }
    $from = (string)($input["from"] ?? "");
    if (valid_date($from) && $from > date("Y-m-d")) {
        $filter["eventDate"]['$gte'] = $from;
    }
    $to = (string)($input["to"] ?? "");
    if (valid_date($to)) {
        $filter["eventDate"]['$lte'] = $to;
    }
    $maxPrice = (string)($input["max_price"] ?? "");
    if (is_numeric($maxPrice)) {
        $filter["price"] = ['$lte' => (float)$maxPrice];
    }

    $sorts = [
        "date"       => ["eventDate" => 1, "startTime" => 1],
        "price_low"  => ["price" => 1, "eventDate" => 1],
        "price_high" => ["price" => -1, "eventDate" => 1],
    ];
    $sortKey = (string)($input["sort"] ?? "date");
    $sort = $sorts[$sortKey] ?? $sorts["date"];

    return [$filter, $sort];
}
