<?php
/*
 * api/events.php - live search for the events page.
 * Called by assets/js/main.js with fetch(); returns JSON:
 *   { "count": 3, "html": "<div class='event-grid'>...</div>" }
 * The cards are rendered (and escaped) by PHP, the same as the normal page.
 */
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/event-search.php";
header("Content-Type: application/json; charset=utf-8");

[$filter, $sort] = event_search_query($_GET);
$events = db_find("events", $filter, ["sort" => $sort, "limit" => 24]);
$count = db_count("events", $filter);

ob_start();
if ($events) {
    echo '<div class="event-grid">';
    foreach ($events as $ev) event_card($ev);
    echo "</div>";
} else {
    echo '<div class="empty-state"><h3>No events match your search</h3><p>Try a shorter word, a venue or a city.</p></div>';
}
echo json_encode(["count" => $count, "html" => ob_get_clean()]);
