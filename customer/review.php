<?php
/* Saves a review. Only customers with a confirmed booking for a PAST event can review it, once. */
require_once __DIR__ . "/../includes/functions.php";
require_role("customer");
if (!is_post()) redirect("customer/bookings.php");
verify_csrf();

$eventId = oid(post_str("event_id", 30));
$rating = post_int("rating");
$comment = post_str("comment", 600);
$event = $eventId ? db_find_one("events", ["_id" => $eventId]) : null;
$back = $event ? "event-details.php?id=" . sid($event) . "#reviews" : "customer/bookings.php";

$attended = $event && $event["eventDate"] < date("Y-m-d")
    && db_count("bookings", ["eventId" => sid($event), "userId" => current_user_id(), "status" => "confirmed"]) > 0;

if (!$attended) {
    flash("error", "You can review an event only after attending it.");
} elseif ($rating === null || $rating < 1 || $rating > 5) {
    flash("error", "Choose a rating from 1 to 5.");
} elseif (mb_strlen($comment) < 5) {
    flash("error", "Write a few words about the event.");
} else {
    $ok = db_insert("reviews", [
        "tenantId" => $event["tenantId"], "eventId" => sid($event), "eventTitle" => $event["title"],
        "userId" => current_user_id(), "userName" => $_SESSION["name"], "rating" => $rating, "comment" => $comment, "isSample" => false,
    ]);
    if ($ok === false) {
        flash("error", "You have already reviewed this event.");
    } else {
        notify_tenant_admins($event["tenantId"], "review", "New review", $_SESSION["name"] . " rated " . $event["title"] . " " . $rating . "/5.", "event-details.php?id=" . sid($event));
        log_activity("review_posted", "Review for " . $event["title"], $event["tenantId"]);
        flash("success", "Thank you, your review is posted.");
    }
}
redirect($back);
