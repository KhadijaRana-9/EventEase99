<?php
/*
 * database/seed.php
 * SAMPLE DATA for demonstration. Every seeded document has
 * isSample = true, so it can be told apart from real data.
 *
 * Creates: 1 super admin, 4 tenants (3 active, 1 pending), tenant admins,
 * staff, 6 customers, venues, categories, 14 events (some past),
 * bookings over the last 6 months, payments, customers, reviews,
 * notifications and activity logs.
 * Dates are relative to today, so the sample events are always upcoming.
 */

require_once __DIR__ . "/indexes.php";

/** Free-licence photo from Unsplash. */
function photo($id, $width = 1200)
{
    return "https://images.unsplash.com/photo-$id?auto=format&fit=crop&w=$width&q=80";
}

function days($n, $time = null)
{
    $date = date("Y-m-d", strtotime(($n >= 0 ? "+" : "") . $n . " days"));
    return $time ? "$date $time" : $date;
}

function seed_database()
{
    mt_srand(2026);
    db_drop_database();
    create_all_indexes();
    db_buffer_start();   // send inserts in batches (fast on an online database)

    // ---------------- Super admin ----------------
    $adminId = db_insert("users", [
        "tenantId" => null, "name" => "Platform Admin", "email" => "admin@eventease.pk", "phone" => "03000000000",
        "passwordHash" => password_hash("Admin@123", PASSWORD_DEFAULT), "role" => "super_admin",
        "permissions" => [], "status" => "active", "isSample" => true, "createdAt" => days(-200, "09:00:00"),
    ]);

    // ---------------- Platform categories ----------------
    $categoryData = [
        "Weddings"            => "1583939003579-730e3918a45a",
        "Concerts"            => "1470229722913-7c0e2dbbafd3",
        "Conferences"         => "1540575467063-178a50c2df87",
        "Birthdays"           => "1530103862676-de8c9debad1d",
        "Galas & Parties"     => "1517263904808-5dc91e3e7044",
        "Workshops"           => "1676636810289-2ac22579d988",
        "Food & Festivals"    => "1555939594-58d7cb561ad1",
        "Business Networking" => "1587825140708-dfaf72ae4b04",
    ];
    $cat = [];
    foreach ($categoryData as $name => $img) {
        $cat[$name] = db_insert("categories", ["tenantId" => null, "name" => $name, "image" => photo($img, 800), "isSample" => true]);
    }

    // ---------------- Tenants ----------------
    $tenantRows = [
        "royal" => ["Royal Occasions", "royal-occasions", "Weddings & galas", "Hina Malik", "hello@royaloccasions.pk", "03211234567", "Lahore", "#7c3aed", "Weddings, galas and celebrations, planned to the last flower.", "active"],
        "tech"  => ["TechSummit Pakistan", "techsummit-pakistan", "Conferences & workshops", "Omar Siddiqui", "team@techsummit.pk", "03331234567", "Karachi", "#2563eb", "Conferences and hands-on workshops for Pakistan's tech community.", "active"],
        "sound" => ["SoundWave Live", "soundwave-live", "Concerts & festivals", "Zara Ahmed", "info@soundwave.pk", "03451234567", "Islamabad", "#db2777", "Live music nights and open-air festivals.", "active"],
        "bloom" => ["Bloom Birthday Studio", "bloom-birthday-studio", "Birthday parties", "Nadia Khan", "hi@bloombirthdays.pk", "03011234567", "Lahore", "#ea580c", "Themed birthday parties for every age.", "pending"],
    ];
    $tenant = [];
    $tenantAdmin = [];
    foreach ($tenantRows as $key => $t) {
        $tenant[$key] = db_insert("tenants", [
            "name" => $t[0], "slug" => $t[1], "category" => $t[2], "ownerName" => $t[3], "email" => $t[4], "phone" => $t[5],
            "city" => $t[6], "address" => "", "brandColor" => $t[7], "tagline" => $t[8], "logo" => "", "status" => $t[9],
            "isSample" => true, "createdAt" => days(-180 + count($tenant) * 15, "10:00:00"),
        ]);
        $tenantAdmin[$key] = db_insert("users", [
            "tenantId" => $tenant[$key], "name" => $t[3], "email" => "owner@" . explode("@", $t[4])[1], "phone" => $t[5],
            "passwordHash" => password_hash("Tenant@123", PASSWORD_DEFAULT), "role" => "tenant_admin",
            "permissions" => [], "status" => "active", "isSample" => true, "createdAt" => days(-180 + count($tenant) * 15, "10:05:00"),
        ]);
    }

    // Staff (event managers) with limited permissions
    $staffRoyal = db_insert("users", [
        "tenantId" => $tenant["royal"], "name" => "Ali Raza", "email" => "manager@royaloccasions.pk", "phone" => "03219876543",
        "passwordHash" => password_hash("Staff@123", PASSWORD_DEFAULT), "role" => "staff",
        "permissions" => ["events", "bookings"], "status" => "active", "isSample" => true, "createdAt" => days(-120, "11:00:00"),
    ]);
    $staffTech = db_insert("users", [
        "tenantId" => $tenant["tech"], "name" => "Sana Javed", "email" => "manager@techsummit.pk", "phone" => "03339876543",
        "passwordHash" => password_hash("Staff@123", PASSWORD_DEFAULT), "role" => "staff",
        "permissions" => ["events", "bookings", "customers"], "status" => "active", "isSample" => true, "createdAt" => days(-110, "11:00:00"),
    ]);

    // A tenant-specific category (only TechSummit sees it)
    $cat["Hackathons"] = db_insert("categories", ["tenantId" => $tenant["tech"], "name" => "Hackathons", "image" => "", "isSample" => true]);

    // ---------------- Customers (user accounts) ----------------
    $people = [
        ["Ayesha Khan", "ayesha@example.com", "03001112233"],
        ["Bilal Ahmed", "bilal@example.com", "03002223344"],
        ["Sara Iqbal", "sara@example.com", "03003334455"],
        ["Usman Tariq", "usman@example.com", "03004445566"],
        ["Fatima Noor", "fatima@example.com", "03005556677"],
        ["Hamza Ali", "hamza@example.com", "03006667788"],
    ];
    $customerUsers = [];
    foreach ($people as $i => $p) {
        $id = db_insert("users", [
            "tenantId" => null, "name" => $p[0], "email" => $p[1], "phone" => $p[2],
            "passwordHash" => password_hash("Customer@123", PASSWORD_DEFAULT), "role" => "customer",
            "permissions" => [], "status" => "active", "isSample" => true, "createdAt" => days(-170 + $i * 20, "12:00:00"),
        ]);
        $customerUsers[] = ["id" => $id, "name" => $p[0], "email" => $p[1], "phone" => $p[2]];
    }

    // ---------------- Venues ----------------
    $venueRows = [
        "royal" => [
            ["Pearl Banquet Hall", "12 Main Boulevard, Gulberg", "Lahore", 500, ["Parking", "Air conditioning", "In-house catering", "Bridal room"], "1763429338698-439aa108e7fb"],
            ["Garden Pavilion", "Canal Road, Near Thokar", "Lahore", 250, ["Open air", "Stage", "Parking"], "1523438885200-e635ba2c371e"],
        ],
        "tech" => [
            ["Expo Centre Hall 2", "University Road", "Karachi", 600, ["Projectors", "Wi-Fi", "Parking", "Food court"], "1540575467063-178a50c2df87"],
            ["Innovation Lab", "Shahrah-e-Faisal", "Karachi", 60, ["Wi-Fi", "Laptops on request", "Whiteboards"], "1604330496257-4d5a07210f5b"],
        ],
        "sound" => [
            ["F-9 Park Amphitheatre", "F-9 Park", "Islamabad", 1200, ["Open air", "Sound system", "Food stalls"], "1533174072545-7a4b6ad7a6c3"],
            ["Lakeview Lounge", "Lake View Park, Murree Road", "Islamabad", 200, ["Indoor", "Bar-free lounge", "Parking"], "1542665952-14513db15293"],
        ],
    ];
    $venue = [];
    foreach ($venueRows as $key => $rows) {
        foreach ($rows as $v) {
            $venue[$v[0]] = ["id" => db_insert("venues", [
                "tenantId" => $tenant[$key], "name" => $v[0], "address" => $v[1], "city" => $v[2], "capacity" => $v[3],
                "facilities" => $v[4], "image" => photo($v[5], 900), "status" => "available", "isSample" => true,
            ]), "name" => $v[0], "city" => $v[2], "tenant" => $key];
        }
    }

    // ---------------- Events ----------------
    // [tenant, title, category, venue, dayOffset, time, price, capacity, image, status, featured, staff]
    $eventRows = [
        ["royal", "Grand Wedding Showcase", "Weddings", "Pearl Banquet Hall", 20, "18:00", 3500, 300, "1773688200390-18be773e0898", "published", true, $staffRoyal,
            "Walk through five fully styled wedding sets, meet decorators and caterers, and taste menus from the best kitchens in Lahore. Ideal for couples planning a wedding this year."],
        ["royal", "Midnight Masquerade Gala", "Galas & Parties", "Pearl Banquet Hall", 35, "21:00", 6000, 180, "1536392706976-e486e2ba97af", "published", true, null,
            "A black-tie evening with a live string quartet, a five-course dinner and a masked ball until midnight. Dress code: formal with a mask."],
        ["royal", "Little Stars Birthday Carnival", "Birthdays", "Garden Pavilion", 18, "15:00", 900, 200, "1513151233558-d860c5398176", "published", false, $staffRoyal,
            "Games, a magic show, face painting and a giant cake for children aged 4 to 12, with seating for parents in the shade."],
        ["royal", "Spring Bridal Expo", "Weddings", "Garden Pavilion", 55, "12:00", 1000, 250, "1583939003579-730e3918a45a", "draft", false, null,
            "Draft: bridal designers, jewellers and photographers in one open-air garden."],
        ["royal", "New Year's Eve Gala", "Galas & Parties", "Pearl Banquet Hall", -40, "21:30", 5500, 160, "1562050344-f7ad946cee35", "published", false, null,
            "Countdown dinner with live music and fireworks over the lawn."],

        ["tech", "Pakistan Tech Leaders Summit", "Conferences", "Expo Centre Hall 2", 15, "09:30", 4500, 400, "1587825140708-dfaf72ae4b04", "published", true, $staffTech,
            "Two tracks of talks from engineering leaders on AI, cloud and building products for Pakistani users, plus a startup demo hall."],
        ["tech", "Hands-on Web Development Workshop", "Workshops", "Innovation Lab", 25, "10:00", 1500, 40, "1676636810289-2ac22579d988", "published", false, $staffTech,
            "Build and deploy a working website in one day with HTML, CSS, JavaScript and PHP. Bring a laptop; lunch is included."],
        ["tech", "Startup Founders Networking Night", "Business Networking", "Innovation Lab", 45, "19:00", 1200, 60, "1542744173-8e7e53415bb0", "published", false, null,
            "Short pitches, open networking and office hours with investors. Limited to 60 founders and operators."],
        ["tech", "Karachi Hackathon Weekend", "Hackathons", "Innovation Lab", 70, "09:00", 500, 50, "1604330496257-4d5a07210f5b", "published", false, null,
            "48 hours, teams of four, real problems from local businesses and prizes for the top three teams."],
        ["tech", "AI in Business Conference", "Conferences", "Expo Centre Hall 2", -60, "10:00", 4000, 350, "1540575467063-178a50c2df87", "published", false, null,
            "Case studies of AI in Pakistani banks, retailers and telecoms."],

        ["sound", "Live Under the Lights", "Concerts", "F-9 Park Amphitheatre", 10, "19:30", 3000, 800, "1459749411175-04bf5292ceea", "published", true, null,
            "Four bands, one open-air stage and a full light show. Gates open at 6:30 PM; food stalls on site."],
        ["sound", "Street Food & Music Festival", "Food & Festivals", "F-9 Park Amphitheatre", 30, "16:00", 800, 1000, "1767371772143-de36a95b9369", "published", false, null,
            "Forty food stalls, acoustic sets through the afternoon and a headline act after sunset."],
        ["sound", "Acoustic Sunset Sessions", "Concerts", "Lakeview Lounge", 50, "18:00", 2000, 150, "1563841930606-67e2bce48b78", "published", false, null,
            "An intimate unplugged evening by the lake with three singer-songwriters."],
        ["sound", "Winter Rock Night", "Concerts", "F-9 Park Amphitheatre", -25, "20:00", 2500, 700, "1470229722913-7c0e2dbbafd3", "published", false, null,
            "Rock bands from Islamabad and Lahore on the big stage."],
    ];

    $events = [];
    foreach ($eventRows as $r) {
        [$tk, $title, $category, $venueName, $offset, $time, $price, $capacity, $img, $status, $featured, $staff, $desc] = $r;
        $id = db_insert("events", [
            "tenantId" => $tenant[$tk], "title" => $title, "description" => $desc,
            "categoryId" => $cat[$category], "categoryName" => $category,
            "venueId" => $venue[$venueName]["id"], "venueName" => $venueName, "city" => $venue[$venueName]["city"],
            "eventDate" => days($offset), "startTime" => $time, "price" => $price, "capacity" => $capacity,
            "availableSeats" => $capacity, "image" => photo($img), "status" => $status, "isFeatured" => $featured,
            "assignedStaff" => $staff ? [$staff] : [], "createdBy" => $tenantAdmin[$tk], "isSample" => true,
            "createdAt" => days(min($offset, 0) - 70, "14:00:00"), "updatedAt" => days(min($offset, 0) - 70, "14:00:00"),
        ]);
        $events[] = ["id" => $id, "tenant" => $tk, "title" => $title, "price" => $price, "capacity" => $capacity,
                     "offset" => $offset, "status" => $status, "date" => days($offset), "time" => $time];
    }

    // ---------------- Bookings, payments, customers ----------------
    $sold = [];                // eventId => confirmed seats
    $customerRecord = [];      // "tenant|user" => customer document id
    $bookingCount = 0;
    foreach ($events as $ev) {
        if ($ev["status"] !== "published") continue;
        // Workshop is almost sold out to show the "seats left" warning
        $target = $ev["title"] === "Hands-on Web Development Workshop" ? 12 : mt_rand(5, 11);
        for ($b = 0; $b < $target; $b++) {
            $person = $customerUsers[mt_rand(0, count($customerUsers) - 1)];
            $qty = $ev["title"] === "Hands-on Web Development Workshop" ? 3 : mt_rand(1, 4);
            if (($sold[$ev["id"]] ?? 0) + $qty > $ev["capacity"]) continue;

            // booking date: within 150 days before the event (never in the future)
            $bookedDaysAgo = max(-$ev["offset"] + mt_rand(1, 20), mt_rand(1, 150));
            if ($ev["offset"] > 0) $bookedDaysAgo = mt_rand(1, 150);
            $createdAt = days(-$bookedDaysAgo, sprintf("%02d:%02d:00", mt_rand(9, 22), mt_rand(0, 59)));

            $roll = mt_rand(1, 100);
            $status = $ev["offset"] < 0 ? ($roll <= 90 ? "confirmed" : "cancelled") : ($roll <= 78 ? "confirmed" : ($roll <= 90 ? "pending" : "cancelled"));

            // tenant customer record
            $key = $ev["tenant"] . "|" . $person["id"];
            if (!isset($customerRecord[$key])) {
                $customerRecord[$key] = db_insert("customers", [
                    "tenantId" => $tenant[$ev["tenant"]], "userId" => $person["id"], "name" => $person["name"],
                    "email" => $person["email"], "phone" => $person["phone"], "status" => "active", "notes" => "",
                    "isSample" => true, "createdAt" => $createdAt,
                ]);
            }

            $total = $qty * $ev["price"];
            $reference = make_code("EE");
            $bookingId = db_insert("bookings", [
                "tenantId" => $tenant[$ev["tenant"]], "eventId" => $ev["id"], "eventTitle" => $ev["title"],
                "eventDate" => $ev["date"], "userId" => $person["id"], "customerId" => $customerRecord[$key],
                "customerName" => $person["name"], "customerEmail" => $person["email"],
                "attendeeName" => $person["name"], "attendeePhone" => $person["phone"],
                "reference" => $reference, "quantity" => $qty, "unitPrice" => $ev["price"], "totalAmount" => $total,
                "status" => $status, "isSample" => true, "createdAt" => $createdAt,
                "confirmedAt" => $status === "confirmed" ? $createdAt : null,
                "cancelledAt" => $status === "cancelled" ? $createdAt : null,
            ]);
            $bookingCount++;

            if ($status === "confirmed") {
                $sold[$ev["id"]] = ($sold[$ev["id"]] ?? 0) + $qty;
            }
            if ($status !== "pending") {
                $method = mt_rand(0, 1) ? "card" : "wallet";
                db_insert("payments", [
                    "tenantId" => $tenant[$ev["tenant"]], "bookingId" => $bookingId, "bookingReference" => $reference,
                    "userId" => $person["id"], "eventTitle" => $ev["title"], "amount" => $total, "method" => $method,
                    "walletProvider" => $method === "wallet" ? (mt_rand(0, 1) ? "JazzCash" : "Easypaisa") : null,
                    "cardLast4" => $method === "card" ? (string)mt_rand(1000, 9999) : null,
                    "status" => $status === "confirmed" ? "success" : "refund_pending",
                    "transactionRef" => "DEMO-" . strtoupper(bin2hex(random_bytes(5))), "isSimulated" => true,
                    "isSample" => true, "createdAt" => $createdAt,
                ]);
            }
        }
    }

    db_buffer_flush();   // bookings must be saved before the updates and reads below

    // seats left = capacity - confirmed tickets
    foreach ($events as $ev) {
        db_update("events", ["_id" => oid($ev["id"])], ['$set' => ["availableSeats" => $ev["capacity"] - ($sold[$ev["id"]] ?? 0)]]);
    }

    // ---------------- Reviews for past events (marked as sample) ----------------
    $reviewTexts = [
        5 => ["Everything ran on time and the venue looked stunning. We will book again.", "Brilliant night, great sound and easy entry with the e-ticket.", "Well organised from start to finish. The staff were helpful."],
        4 => ["Really enjoyed it. Parking was a bit slow but the event itself was excellent.", "Good speakers and useful sessions. Lunch could have been better."],
    ];
    foreach ($events as $ev) {
        if ($ev["offset"] >= 0) continue;
        $done = [];
        foreach (db_find("bookings", ["eventId" => $ev["id"], "status" => "confirmed"]) as $bk) {
            if (isset($done[$bk["userId"]]) || count($done) >= 3) continue;
            $rating = mt_rand(0, 3) ? 5 : 4;
            $texts = $reviewTexts[$rating];
            db_insert("reviews", [
                "tenantId" => $bk["tenantId"], "eventId" => $ev["id"], "eventTitle" => $ev["title"], "userId" => $bk["userId"],
                "userName" => $bk["customerName"], "rating" => $rating, "comment" => $texts[mt_rand(0, count($texts) - 1)],
                "isSample" => true, "createdAt" => days($ev["offset"] + 2, "12:00:00"),
            ]);
            $done[$bk["userId"]] = true;
        }
    }

    // ---------------- Notifications & activity ----------------
    notify($adminId, null, "tenant", "New business waiting for approval", "Bloom Birthday Studio registered and is waiting for activation.", "admin/tenants.php");
    foreach (["royal", "tech", "sound"] as $tk) {
        notify($tenantAdmin[$tk], $tenant[$tk], "welcome", "Welcome to EventEase", "Your workspace is active. Create an event to start selling tickets.", "tenant/events.php");
    }
    notify($customerUsers[0]["id"], null, "welcome", "Welcome to EventEase", "Browse events and book your first ticket.", "events.php");
    db_insert("activity_logs", ["tenantId" => null, "userId" => $adminId, "userName" => "Platform Admin", "role" => "super_admin",
        "action" => "seed", "details" => "Sample data created", "ip" => "", "isSample" => true]);

    db_buffer_flush(true);   // save the rest and stop batching

    return [
        "tenants" => count($tenant), "events" => count($events), "bookings" => $bookingCount,
        "customers" => count($customerUsers),
    ];
}
