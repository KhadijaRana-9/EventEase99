<?php
/* api/notifications.php - unread count for the bell (polled every 30 seconds). */
require_once __DIR__ . "/../includes/functions.php";
header("Content-Type: application/json; charset=utf-8");
echo json_encode(["unread" => unread_count()]);
