<?php
/*
 * includes/booking.php
 * Shared booking actions used by customers and tenant staff:
 *   confirm_booking()  - takes seats ATOMICALLY and confirms
 *   cancel_booking()   - releases seats and marks the payment for refund
 */

/**
 * Confirms a pending booking.
 * 1. ONE atomic MongoDB update takes the seats, but only if enough are left
 *    (filter: availableSeats >= quantity). Two buyers can never get the
 *    same last seat.
 * 2. The booking is switched pending -> confirmed. The filter includes
 *    status = pending, so a double submit cannot confirm it twice; if that
 *    happens the seats are given back.
 * Returns null on success or an error message.
 */
function confirm_booking($booking)
{
    $qty = (int)$booking["quantity"];
    $event = db_find_and_update(
        "events",
        ["_id" => oid($booking["eventId"]), "status" => "published", "availableSeats" => ['$gte' => $qty]],
        ['$inc' => ["availableSeats" => -$qty], '$set' => ["updatedAt" => now()]]
    );
    if (!$event) {
        return "Not enough seats are left for this booking. Choose fewer tickets.";
    }

    $customerId = upsert_customer_record($booking);
    $changed = db_update("bookings", ["_id" => $booking["_id"], "status" => "pending"], ['$set' => [
        "status" => "confirmed", "confirmedAt" => now(), "customerId" => $customerId,
    ]]);
    if ($changed === 0) {
        // Already confirmed by another request: give the seats back
        db_update("events", ["_id" => oid($booking["eventId"])], ['$inc' => ["availableSeats" => $qty]]);
        return null;
    }

    // Notifications + email
    $link = "customer/ticket.php?id=" . sid($booking);
    notify($booking["userId"], $booking["tenantId"], "booking", "Booking confirmed",
        $booking["quantity"] . " ticket(s) for " . $booking["eventTitle"] . ". Reference " . $booking["reference"] . ".", $link);
    notify_tenant_admins($booking["tenantId"], "booking", "New booking",
        $booking["customerName"] . " booked " . $booking["quantity"] . " ticket(s) for " . $booking["eventTitle"] . ".",
        "tenant/booking-view.php?id=" . sid($booking));
    send_email($booking["customerEmail"], "Your tickets for " . $booking["eventTitle"],
        "Hi " . $booking["customerName"] . ",\n\nYour booking is confirmed.\n\nEvent: " . $booking["eventTitle"]
        . "\nDate: " . nice_date($booking["eventDate"]) . "\nTickets: " . $booking["quantity"]
        . "\nTotal: " . money($booking["totalAmount"]) . "\nBooking reference: " . $booking["reference"]
        . "\n\nShow this reference at the entrance.\n\nEventEase", $booking["tenantId"]);
    log_activity("booking_confirmed", "Booking " . $booking["reference"] . " confirmed", $booking["tenantId"]);
    return null;
}

/**
 * The tenant's own record of this customer (tenant-scoped "customers"
 * collection). Created on the first confirmed booking with this tenant.
 */
function upsert_customer_record($booking)
{
    $existing = db_find_one("customers", ["tenantId" => $booking["tenantId"], "userId" => $booking["userId"]]);
    if ($existing) {
        return sid($existing);
    }
    $user = db_find_one("users", ["_id" => oid($booking["userId"])]);
    $id = db_insert("customers", [
        "tenantId" => $booking["tenantId"], "userId" => $booking["userId"],
        "name" => $user["name"] ?? $booking["customerName"], "email" => $user["email"] ?? $booking["customerEmail"],
        "phone" => $user["phone"] ?? $booking["attendeePhone"], "status" => "active", "notes" => "",
    ]);
    if ($id === false) {   // created at the same moment by another request
        $existing = db_find_one("customers", ["tenantId" => $booking["tenantId"], "userId" => $booking["userId"]]);
        return $existing ? sid($existing) : null;
    }
    return $id;
}

/**
 * Cancels a booking. Confirmed seats go back to the event and the
 * payment is marked "refund_pending". $by = "customer" | "business".
 */
function cancel_booking($booking, $by)
{
    $changed = db_update("bookings", ["_id" => $booking["_id"], "status" => ['$in' => ["pending", "confirmed"]]],
        ['$set' => ["status" => "cancelled", "cancelledAt" => now(), "cancelledBy" => $by]]);
    if ($changed === 0) {
        return;   // already cancelled
    }
    if ($booking["status"] === "confirmed") {
        db_update("events", ["_id" => oid($booking["eventId"])], ['$inc' => ["availableSeats" => (int)$booking["quantity"]]]);
        db_update("payments", ["bookingId" => sid($booking), "status" => "success"], ['$set' => ["status" => "refund_pending", "updatedAt" => now()]], true);
    }
    notify($booking["userId"], $booking["tenantId"], "cancellation", "Booking cancelled",
        "Your booking " . $booking["reference"] . " for " . $booking["eventTitle"] . " was cancelled"
        . ($booking["status"] === "confirmed" ? ". Your refund is pending." : "."), "customer/bookings.php");
    notify_tenant_admins($booking["tenantId"], "cancellation", "Booking cancelled",
        $booking["reference"] . " (" . $booking["eventTitle"] . ") was cancelled by the " . $by . ".",
        "tenant/booking-view.php?id=" . sid($booking));
    send_email($booking["customerEmail"], "Booking cancelled: " . $booking["eventTitle"],
        "Hi " . $booking["customerName"] . ",\n\nBooking " . $booking["reference"] . " has been cancelled."
        . ($booking["status"] === "confirmed" ? "\nYour refund of " . money($booking["totalAmount"]) . " is pending." : "")
        . "\n\nEventEase", $booking["tenantId"]);
    log_activity("booking_cancelled", "Booking " . $booking["reference"] . " cancelled by " . $by, $booking["tenantId"]);
}

/** Customers may cancel until 24 hours before the event starts. */
function customer_can_cancel($booking, $event)
{
    if (!in_array($booking["status"], ["pending", "confirmed"])) return false;
    $start = strtotime(($event["eventDate"] ?? $booking["eventDate"]) . " " . ($event["startTime"] ?? "00:00"));
    return $start - time() >= 24 * 3600;
}
