<?php
/* api/seats.php?id=... - current seats left for one public event (JSON). */
require_once __DIR__ . "/../includes/functions.php";
header("Content-Type: application/json; charset=utf-8");

$id = oid(get_str("id"));
$event = $id ? db_find_one("events", ["_id" => $id, "status" => "published"], ["projection" => ["availableSeats" => 1, "capacity" => 1]]) : null;
echo json_encode($event
    ? ["seats" => (int)$event["availableSeats"], "capacity" => (int)$event["capacity"]]
    : ["seats" => 0, "capacity" => 0]);
