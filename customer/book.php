<?php
/*
 * Step 1 of booking (POST from event-details.php).
 * Creates a PENDING booking. Seats are NOT taken yet; they are taken
 * atomically when the payment succeeds (customer/checkout.php).
 *
 * Duplicate protection: the form carries a one-time token. It is saved
 * on the booking and MongoDB has a unique index on it, so pressing the
 * button twice (or refreshing) can never create two bookings.
 */
require_once __DIR__ . "/../includes/functions.php";
require_role("customer");
if (!is_post()) redirect("events.php");
verify_csrf();

$eventId = oid(post_str("event_id", 30));
$quantity = post_int("quantity");
$attendeeName = post_str("attendee_name", 80);
$attendeePhone = post_str("attendee_phone", 11);
$token = post_str("form_token", 64);
$back = "event-details.php?id=" . ($eventId ? (string)$eventId : "");

// Same form sent again? Then continue with the booking it already created.
if ($token !== "") {
    $existing = db_find_one("bookings", ["formToken" => $token, "userId" => current_user_id()]);
    if ($existing) {
        redirect("customer/checkout.php?id=" . sid($existing));
    }
}
if ($token === "" || !isset($_SESSION["booking_tokens"][$token])) {
    flash("error", "This booking form has expired. Please try again.");
    redirect($back);
}

$event = $eventId ? db_find_one("events", public_event_filter(["_id" => $eventId])) : null;
$error = null;
if (!$event)                                     $error = "This event is no longer on sale.";
elseif ($quantity === null || $quantity < 1 || $quantity > 10) $error = "Choose between 1 and 10 tickets.";
elseif ($quantity > $event["availableSeats"])    $error = "Only " . $event["availableSeats"] . " seats are left. Choose fewer tickets.";
elseif (mb_strlen($attendeeName) < 3)            $error = "Enter the name to print on the tickets.";
elseif (!valid_phone($attendeePhone))            $error = "Mobile number must be 11 digits starting with 03.";
elseif (db_count("customers", ["tenantId" => $event["tenantId"], "userId" => current_user_id(), "status" => "blocked"]) > 0)
                                                 $error = "This organizer is not accepting bookings from your account. Contact them for help.";
if ($error) {
    flash("error", $error);
    redirect($back);
}

$user = current_user();
$bookingId = db_insert("bookings", [
    "tenantId"      => $event["tenantId"],          // copied from the EVENT, never from the form
    "eventId"       => sid($event),
    "eventTitle"    => $event["title"],
    "eventDate"     => $event["eventDate"],
    "userId"        => current_user_id(),
    "customerId"    => null,                         // filled when the booking is confirmed
    "customerName"  => $user["name"],
    "customerEmail" => $user["email"],
    "attendeeName"  => $attendeeName,
    "attendeePhone" => $attendeePhone,
    "reference"     => make_code("EE"),
    "quantity"      => $quantity,
    "unitPrice"     => (float)$event["price"],
    "totalAmount"   => $quantity * (float)$event["price"],
    "status"        => "pending",
    "formToken"     => $token,
]);
if ($bookingId === false) {
    // Unique index hit: the same token was just used in another tab
    $existing = db_find_one("bookings", ["formToken" => $token, "userId" => current_user_id()]);
    redirect($existing ? "customer/checkout.php?id=" . sid($existing) : $back);
}
unset($_SESSION["booking_tokens"][$token]);
log_activity("booking_created", "Pending booking for " . $event["title"], $event["tenantId"]);
redirect("customer/checkout.php?id=" . $bookingId);
