<?php
/* Home page: hero search, featured, categories, upcoming, why, how it works, reviews, CTA. */
require_once __DIR__ . "/includes/functions.php";

// First run: no database yet -> go to setup
if (db_count("users") === 0) {
    redirect("setup.php");
}

$featured   = db_find("events", public_event_filter(["isFeatured" => true]), ["sort" => ["eventDate" => 1], "limit" => 3]);
$upcoming   = db_find("events", public_event_filter(), ["sort" => ["eventDate" => 1], "limit" => 8]);
$categories = db_find("categories", ["tenantId" => null], ["sort" => ["name" => 1]]);
$reviews    = db_find("reviews", ["rating" => ['$gte' => 4]], ["sort" => ["createdAt" => -1], "limit" => 3]);

// Count upcoming events per category (real numbers)
$catCounts = [];
foreach (db_find("events", public_event_filter(), ["projection" => ["categoryName" => 1]]) as $ev) {
    $catCounts[$ev["categoryName"]] = ($catCounts[$ev["categoryName"]] ?? 0) + 1;
}
$cities = [];
foreach ($upcoming as $ev) $cities[$ev["city"]] = true;

// Platform facts for the business section
$facts = [
    "businesses" => db_count("tenants", ["status" => "active"]),
    "events"     => db_count("events", public_event_filter()),
    "tickets"    => array_sum(array_column(db_find("bookings", ["status" => "confirmed"], ["projection" => ["quantity" => 1]]), "quantity")),
    "cities"     => count(array_unique(array_column(db_find("events", public_event_filter(), ["projection" => ["city" => 1]]), "city"))),
];

$page_title = "Book weddings, concerts, conferences and parties";
$on_hero = true;
include __DIR__ . "/includes/header.php";
?>

<section class="hero" style="background-image:url('https://images.unsplash.com/photo-1768508950719-4d76978fdf44?auto=format&fit=crop&w=1900&q=80')">
    <div class="container">
        <?php show_flash(); ?>
        <h1>Every celebration, one ticket away.</h1>
        <p class="hero-lead">Weddings, concerts, conferences and parties from trusted event companies across Pakistan. Check live availability and book in minutes.</p>

        <form class="search-panel" action="<?= url("events.php") ?>" method="get" role="search">
            <div class="sp-field">
                <label for="q">Event</label>
                <input id="q" name="q" placeholder="Search by title or venue">
            </div>
            <div class="sp-field">
                <label for="city">City</label>
                <select id="city" name="city">
                    <option value="">Any city</option>
                    <?php foreach (array_keys($cities) as $c): ?><option><?= e($c) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="sp-field">
                <label for="category">Category</label>
                <select id="category" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $c): ?><option><?= e($c["name"]) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="sp-field">
                <label for="from">From date</label>
                <input type="date" id="from" name="from" min="<?= date("Y-m-d") ?>">
            </div>
            <button class="btn" type="submit"><?= icon("search") ?>Find events</button>
        </form>

        <div class="hero-stats">
            <div><b><?= $facts["events"] ?></b><span>upcoming events</span></div>
            <div><b><?= $facts["businesses"] ?></b><span>event companies</span></div>
            <div><b><?= number_format($facts["tickets"]) ?></b><span>tickets booked</span></div>
        </div>
    </div>
</section>

<?php if ($featured): ?>
<section class="section">
    <div class="container">
        <div class="section-head">
            <div><h2 class="section-title">Featured this season</h2><p>Hand-picked by the organizers themselves.</p></div>
            <a class="btn btn-ghost" href="<?= url("events.php") ?>">All events</a>
        </div>
        <div class="featured">
            <?php $main = $featured[0]; ?>
            <a class="featured-main" href="<?= url("event-details.php?id=" . sid($main)) ?>">
                <img src="<?= e(img_url($main["image"])) ?>" alt="" onerror="this.src='<?= url("assets/images/placeholder-event.svg") ?>'">
                <div class="caption">
                    <span class="badge badge-purple"><?= e($main["categoryName"]) ?></span>
                    <h3><?= e($main["title"]) ?></h3>
                    <p><?= nice_date($main["eventDate"]) ?> &middot; <?= e($main["venueName"]) ?>, <?= e($main["city"]) ?> &middot; from <?= money($main["price"]) ?></p>
                </div>
            </a>
            <div class="featured-side">
                <?php foreach (array_slice($featured, 1) as $f): ?>
                    <a href="<?= url("event-details.php?id=" . sid($f)) ?>">
                        <img src="<?= e(img_url($f["image"])) ?>" alt="" onerror="this.src='<?= url("assets/images/placeholder-event.svg") ?>'">
                        <div class="caption">
                            <span class="badge badge-purple"><?= e($f["categoryName"]) ?></span>
                            <h3><?= e($f["title"]) ?></h3>
                            <p><?= nice_date($f["eventDate"]) ?> &middot; <?= e($f["city"]) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <div><h2 class="section-title">Browse by occasion</h2><p>From intimate birthdays to thousand-seat concerts.</p></div>
        </div>
        <div class="cat-grid">
            <?php foreach ($categories as $c): ?>
                <a class="cat-tile" href="<?= url("events.php?category=" . urlencode($c["name"])) ?>">
                    <img src="<?= e(img_url($c["image"] ?? "")) ?>" alt="" loading="lazy" onerror="this.src='<?= url("assets/images/placeholder-event.svg") ?>'">
                    <span><?= e($c["name"]) ?><small><?= $catCounts[$c["name"]] ?? 0 ?> upcoming</small></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div><h2 class="section-title">Coming up</h2><p>The next events on sale, soonest first.</p></div>
            <a class="btn btn-ghost" href="<?= url("events.php") ?>">See all</a>
        </div>
        <?php if ($upcoming): ?>
            <div class="event-grid"><?php foreach ($upcoming as $ev) event_card($ev); ?></div>
        <?php else: ?>
            <div class="empty-state"><h3>No events on sale yet</h3><p>Event companies are setting up. Check back soon.</p></div>
        <?php endif; ?>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-head"><div><h2 class="section-title">Why book with EventEase</h2></div></div>
        <div class="why-grid">
            <div class="why-item"><div class="icon"><?= icon("shield") ?></div><h3>Verified organizers</h3><p>Every business is reviewed and activated by our team before its events go live.</p></div>
            <div class="why-item"><div class="icon"><?= icon("ticket") ?></div><h3>Live seat counts</h3><p>Availability updates as people book, and a seat is never sold twice.</p></div>
            <div class="why-item"><div class="icon"><?= icon("bolt") ?></div><h3>Instant e-tickets</h3><p>A unique booking reference arrives on screen and in your email.</p></div>
            <div class="why-item"><div class="icon"><?= icon("clock") ?></div><h3>Free cancellation</h3><p>Cancel up to 24 hours before the event and your seats go back on sale.</p></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head"><div><h2 class="section-title">How it works</h2></div></div>
        <div class="steps">
            <div class="step"><h3>Find your event</h3><p>Search by title, filter by city, date or occasion, and sort by price.</p></div>
            <div class="step"><h3>Choose your tickets</h3><p>Pick up to 10 tickets. The total updates as you choose.</p></div>
            <div class="step"><h3>Pay and go</h3><p>Pay by card or mobile wallet and show your e-ticket at the door.</p></div>
        </div>
    </div>
</section>

<?php if ($reviews): ?>
<section class="section section-alt">
    <div class="container">
        <div class="section-head"><div><h2 class="section-title">What guests say</h2><p>Reviews from customers who attended.</p></div></div>
        <div class="review-grid">
            <?php foreach ($reviews as $r): ?>
                <figure class="review">
                    <div><?= stars($r["rating"]) ?> <?php if (!empty($r["isSample"])): ?><span class="badge badge-sample">Sample review</span><?php endif; ?></div>
                    <blockquote><?= e($r["comment"]) ?></blockquote>
                    <figcaption class="who">
                        <span class="avatar"><?= e(strtoupper(substr($r["userName"], 0, 1))) ?></span>
                        <span><b><?= e($r["userName"]) ?></b><br><span class="muted small"><?= e($r["eventTitle"]) ?></span></span>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <div class="cta-band">
            <div>
                <h2>Run events? Get your own workspace.</h2>
                <p>Register your company and get a private dashboard for events, venues, bookings, customers, staff and revenue. Your data is never visible to other businesses.</p>
                <a class="btn" href="<?= url("register-business.php") ?>" style="margin-top:10px">Register your business</a>
            </div>
            <div class="cta-facts">
                <div><b><?= $facts["businesses"] ?></b><span>active businesses</span></div>
                <div><b><?= $facts["events"] ?></b><span>events on sale</span></div>
                <div><b><?= $facts["cities"] ?></b><span>cities</span></div>
                <div><b><?= number_format($facts["tickets"]) ?></b><span>tickets booked</span></div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>
