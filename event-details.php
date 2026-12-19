<?php
/* One event: photo, details, live seats, booking box, organizer and reviews. */
require_once __DIR__ . "/includes/functions.php";

$id = oid(get_str("id"));
$event = $id ? db_find_one("events", ["_id" => $id]) : null;

// Who may see it: everyone if it is public; the owning tenant's team and
// the super admin can also preview drafts or past events.
$isPublic = $event && db_count("events", public_event_filter(["_id" => $id])) === 1;
$isOwnerTeam = $event && in_array(current_role(), ["tenant_admin", "staff"]) && $event["tenantId"] === current_tenant_id();
$isPast = $event && $event["eventDate"] < date("Y-m-d");
$visible = $isPublic || $isOwnerTeam || current_role() === "super_admin"
    || ($event && $isPast && $event["status"] === "published" && in_array($event["tenantId"], active_tenant_ids()));
if (!$visible) {
    http_response_code(404);
    flash("error", "That event is not available.");
    redirect("events.php");
}

$organizer = db_find_one("tenants", ["_id" => oid($event["tenantId"])]);
$venue = db_find_one("venues", ["_id" => oid($event["venueId"] ?? "")]);
$reviews = db_find("reviews", ["eventId" => sid($event)], ["sort" => ["createdAt" => -1], "limit" => 10]);
$avg = $reviews ? round(array_sum(array_column($reviews, "rating")) / count($reviews), 1) : null;

// Can this customer book / review?
$seats = (int)$event["availableSeats"];
$canBook = $isPublic && $seats > 0;
$reason = "";
if ($event["status"] === "cancelled") $reason = "This event was cancelled by the organizer.";
elseif ($isPast) $reason = "This event has already taken place.";
elseif ($event["status"] !== "published") $reason = "This event is not on sale yet (" . $event["status"] . ").";
elseif ($seats <= 0) $reason = "Sold out. Every seat has been booked.";

$canReview = false;
if (current_role() === "customer" && $isPast) {
    $attended = db_count("bookings", ["eventId" => sid($event), "userId" => current_user_id(), "status" => "confirmed"]);
    $already = db_count("reviews", ["eventId" => sid($event), "userId" => current_user_id()]);
    $canReview = $attended > 0 && $already === 0;
}

// One-time token so a double click cannot create two bookings
$formToken = bin2hex(random_bytes(16));
$_SESSION["booking_tokens"][$formToken] = time();

$soldPct = $event["capacity"] > 0 ? round(100 * ($event["capacity"] - $seats) / $event["capacity"]) : 0;
$maxQty = min(10, $seats);

$page_title = $event["title"];
include __DIR__ . "/includes/header.php";
?>
<section class="detail-hero" style="background-image:url('<?= e(img_url($event["image"])) ?>')">
    <div class="container">
        <div><span class="badge badge-purple"><?= e($event["categoryName"]) ?></span>
            <?php if ($event["status"] !== "published"): ?> <?= badge($event["status"]) ?><?php endif; ?></div>
        <h1><?= e($event["title"]) ?></h1>
        <p style="color:#e3e0f3;margin:0"><?= date("l, d F Y", strtotime($event["eventDate"])) ?> &middot; <?= e($event["venueName"]) ?>, <?= e($event["city"]) ?></p>
    </div>
</section>

<div class="container">
    <div class="detail-layout">
        <div>
            <div class="facts">
                <div class="fact"><?= icon("calendar") ?><div><small>Date</small><b><?= date("D, d M Y", strtotime($event["eventDate"])) ?></b></div></div>
                <div class="fact"><?= icon("clock") ?><div><small>Starts at</small><b><?= nice_time($event["startTime"]) ?></b></div></div>
                <div class="fact"><?= icon("venue") ?><div><small>Venue</small><b><?= e($event["venueName"]) ?></b><?php if ($venue): ?><br><span class="muted small"><?= e($venue["address"]) ?></span><?php endif; ?></div></div>
                <div class="fact"><?= icon("pin") ?><div><small>City</small><b><?= e($event["city"]) ?></b></div></div>
            </div>

            <div class="card">
                <h2>About this event</h2>
                <p style="margin-top:10px"><?= nl2br(e($event["description"])) ?></p>
                <?php if ($venue && !empty($venue["facilities"])): ?>
                    <h3 style="margin-top:18px">Venue facilities</h3>
                    <p class="muted"><?= e(implode(" · ", $venue["facilities"])) ?></p>
                <?php endif; ?>
            </div>

            <?php if ($organizer): ?>
            <div class="card">
                <h3>Organized by</h3>
                <a class="organizer-chip" style="margin-top:12px" href="<?= url("organizer.php?slug=" . urlencode($organizer["slug"])) ?>">
                    <?php if ($organizer["logo"]): ?><img src="<?= e(img_url($organizer["logo"])) ?>" alt=""><?php else: ?><span class="org-logo" style="display:grid;place-items:center;background:<?= e($organizer["brandColor"]) ?>;color:#fff;font-weight:800"><?= e(substr($organizer["name"], 0, 1)) ?></span><?php endif; ?>
                    <span><b><?= e($organizer["name"]) ?></b><br><span class="muted small"><?= e($organizer["tagline"]) ?></span></span>
                </a>
            </div>
            <?php endif; ?>

            <div class="card" id="reviews">
                <div class="card-head">
                    <h3>Reviews</h3>
                    <?php if ($avg): ?><span><?= stars(round($avg)) ?> <b><?= $avg ?></b> <span class="muted">(<?= count($reviews) ?>)</span></span><?php endif; ?>
                </div>
                <?php if ($canReview): ?>
                    <form method="post" action="<?= url("customer/review.php") ?>" class="validate-form" style="margin-bottom:18px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="event_id" value="<?= sid($event) ?>">
                        <div class="field-row">
                            <div class="field"><label for="rating">Your rating</label>
                                <select id="rating" name="rating"><option value="5">5 - Excellent</option><option value="4">4 - Good</option><option value="3">3 - Average</option><option value="2">2 - Poor</option><option value="1">1 - Bad</option></select></div>
                        </div>
                        <div class="field"><label for="comment">Your review</label><textarea id="comment" name="comment" maxlength="600" data-rule="required" placeholder="What was it like?"></textarea></div>
                        <button class="btn">Post review</button>
                    </form>
                <?php endif; ?>
                <?php if (!$reviews): ?><p class="muted">No reviews yet. Guests can review an event after attending it.</p><?php endif; ?>
                <?php foreach ($reviews as $r): ?>
                    <div class="list-row" style="align-items:flex-start">
                        <div><b><?= e($r["userName"]) ?></b> <?= stars($r["rating"]) ?>
                            <?php if (!empty($r["isSample"])): ?><span class="badge badge-sample">Sample</span><?php endif; ?>
                            <p style="margin:4px 0 0"><?= e($r["comment"]) ?></p></div>
                        <span class="muted small"><?= nice_date($r["createdAt"]) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <aside class="card booking-box" aria-label="Book tickets">
            <div class="big-price"><?= $event["price"] > 0 ? money($event["price"]) : "Free" ?> <span class="muted small">per ticket</span></div>
            <p class="small muted" style="margin:6px 0 0"><b id="seatsLeft" data-event="<?= sid($event) ?>"><?= $seats ?></b> of <?= (int)$event["capacity"] ?> seats left</p>
            <div class="meter" aria-hidden="true"><span style="width:<?= $soldPct ?>%"></span></div>

            <?php if (!$canBook): ?>
                <div class="alert alert-error"><?= e($reason ?: "Booking is not available.") ?></div>
                <button class="btn btn-block" disabled>Book now</button>
            <?php elseif (current_role() !== "customer"): ?>
                <p class="muted small"><?= is_logged_in() ? "Bookings are made from a customer account." : "Log in or create a free account to book." ?></p>
                <?php if (!is_logged_in()): ?>
                    <a class="btn btn-block" href="<?= url("login.php?next=" . urlencode("event-details.php?id=" . sid($event))) ?>">Log in to book</a>
                    <a class="btn btn-ghost btn-block" style="margin-top:8px" href="<?= url("register.php") ?>">Create an account</a>
                <?php endif; ?>
            <?php else: ?>
                <form method="post" action="<?= url("customer/book.php") ?>" id="bookForm" class="validate-form" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="event_id" value="<?= sid($event) ?>">
                    <input type="hidden" name="form_token" value="<?= e($formToken) ?>">
                    <div class="field">
                        <label for="quantity">Tickets (1 to <?= $maxQty ?>)</label>
                        <input type="number" id="quantity" name="quantity" min="1" max="<?= $maxQty ?>" value="1" data-price="<?= (float)$event["price"] ?>" data-rule="qty">
                    </div>
                    <div class="field">
                        <label for="attendee_name">Name on tickets</label>
                        <input id="attendee_name" name="attendee_name" value="<?= e($_SESSION["name"]) ?>" data-rule="name">
                    </div>
                    <div class="field">
                        <label for="attendee_phone">Mobile number</label>
                        <input id="attendee_phone" name="attendee_phone" value="<?= e(current_user()["phone"] ?? "") ?>" data-rule="phone" inputmode="numeric" maxlength="11">
                    </div>
                    <div class="total-row"><span>Total</span><span id="totalAmount"><?= money($event["price"]) ?></span></div>
                    <button class="btn btn-block" id="bookBtn" type="submit">Continue to payment</button>
                    <p class="hint" style="text-align:center">Free cancellation up to 24 hours before the event.</p>
                </form>
            <?php endif; ?>
        </aside>
    </div>
</div>
<?php include __DIR__ . "/includes/footer.php"; ?>
