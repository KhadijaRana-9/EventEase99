<?php
/* Event marketplace: search, filter by category/city/date/price, sort, live search. */
require_once __DIR__ . "/includes/functions.php";
require_once __DIR__ . "/includes/event-search.php";

[$filter, $sort] = event_search_query($_GET);

$perPage = 12;
$page = page_number();
$total = db_count("events", $filter);
$events = db_find("events", $filter, ["sort" => $sort, "limit" => $perPage, "skip" => ($page - 1) * $perPage]);

$categories = db_find("categories", ["tenantId" => null], ["sort" => ["name" => 1]]);
$cities = array_unique(array_column(db_find("events", public_event_filter(), ["projection" => ["city" => 1]]), "city"));
sort($cities);

$page_title = "Events";
include __DIR__ . "/includes/header.php";
?>
<section class="page-banner">
    <div class="container">
        <h1>Find your next event</h1>
        <p>Everything on sale from verified event companies.</p>
    </div>
</section>

<div class="container">
    <form class="filter-bar" id="filterForm" method="get" role="search">
        <div>
            <label for="liveSearch">Search</label>
            <input id="liveSearch" name="q" value="<?= e(get_str("q")) ?>" placeholder="Title, venue or keyword" autocomplete="off">
        </div>
        <div>
            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">All</option>
                <?php foreach ($categories as $c): ?>
                    <option <?= get_str("category") === $c["name"] ? "selected" : "" ?>><?= e($c["name"]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="city">City</label>
            <select id="city" name="city">
                <option value="">Any</option>
                <?php foreach ($cities as $c): ?>
                    <option <?= get_str("city") === $c ? "selected" : "" ?>><?= e($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="from">From</label>
            <input type="date" id="from" name="from" value="<?= e(get_str("from")) ?>" min="<?= date("Y-m-d") ?>">
        </div>
        <div>
            <label for="sort">Sort by</label>
            <select id="sort" name="sort">
                <option value="date">Date (soonest)</option>
                <option value="price_low" <?= get_str("sort") === "price_low" ? "selected" : "" ?>>Price (low to high)</option>
                <option value="price_high" <?= get_str("sort") === "price_high" ? "selected" : "" ?>>Price (high to low)</option>
            </select>
        </div>
        <div style="display:flex;gap:8px">
            <button class="btn" type="submit">Apply</button>
            <a class="btn btn-ghost" href="<?= url("events.php") ?>">Clear</a>
        </div>
    </form>

    <div class="result-line">
        <span id="resultCount"><?= $total ?> event<?= $total === 1 ? "" : "s" ?> found</span>
    </div>

    <div id="eventResults">
        <?php if ($events): ?>
            <div class="event-grid"><?php foreach ($events as $ev) event_card($ev); ?></div>
            <?= pagination($page, $perPage, $total) ?>
        <?php else: ?>
            <div class="empty-state"><h3>No events match these filters</h3><p>Try another city or date, or clear the filters to see everything on sale.</p></div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . "/includes/footer.php"; ?>
