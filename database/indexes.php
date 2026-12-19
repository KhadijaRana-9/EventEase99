<?php
/*
 * database/indexes.php
 * Creates every index the project needs. Unique indexes are also
 * DATA RULES: MongoDB itself refuses a second account with the same
 * email or a second booking from the same form submission.
 * Safe to run more than once.
 */

function create_all_indexes()
{
    // tenants
    db_create_index("tenants", ["slug" => 1], ["unique" => true]);
    db_create_index("tenants", ["status" => 1]);

    // users: one account per email
    db_create_index("users", ["email" => 1], ["unique" => true]);
    db_create_index("users", ["tenantId" => 1, "role" => 1]);

    // categories: no duplicate name inside the same tenant (or platform)
    db_create_index("categories", ["tenantId" => 1, "name" => 1], ["unique" => true]);

    db_create_index("venues", ["tenantId" => 1, "name" => 1]);

    // events: tenant lists + public marketplace
    db_create_index("events", ["tenantId" => 1, "status" => 1]);
    db_create_index("events", ["status" => 1, "eventDate" => 1]);
    db_create_index("events", ["city" => 1]);

    // customers: one record per person per tenant
    db_create_index("customers", ["tenantId" => 1, "userId" => 1], ["unique" => true]);

    // bookings
    db_create_index("bookings", ["reference" => 1], ["unique" => true]);
    db_create_index("bookings", ["formToken" => 1], ["unique" => true, "sparse" => true]);
    db_create_index("bookings", ["tenantId" => 1, "status" => 1]);
    db_create_index("bookings", ["userId" => 1]);
    db_create_index("bookings", ["eventId" => 1]);

    db_create_index("payments", ["tenantId" => 1, "createdAt" => -1]);
    db_create_index("payments", ["bookingId" => 1]);

    db_create_index("notifications", ["userId" => 1, "isRead" => 1]);
    db_create_index("activity_logs", ["tenantId" => 1, "createdAt" => -1]);

    // reviews: one review per customer per event
    db_create_index("reviews", ["eventId" => 1]);
    db_create_index("reviews", ["userId" => 1, "eventId" => 1], ["unique" => true]);

    db_create_index("password_resets", ["tokenHash" => 1], ["unique" => true]);
    db_create_index("email_outbox", ["createdAt" => -1]);

    // Logins (sessions) and uploaded images
    db_create_index("sessions", ["updatedAt" => 1]);
    db_create_index("files", ["tenantId" => 1]);
}
