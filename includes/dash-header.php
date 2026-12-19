<?php
/*
 * Dashboard layout (sidebar + top bar) for every role.
 * Before including, set: $page_title and $active (menu key).
 */
$dashRole = current_role();
$dashTenant = in_array($dashRole, ["tenant_admin", "staff"]) ? current_tenant() : null;
$dashUnread = unread_count();

// Menu items per role: key => [link, label, icon, show?]
$dashMenus = [
    "super_admin" => [
        "Platform" => [
            "dashboard"  => ["admin/dashboard.php", "Overview", "home"],
            "tenants"    => ["admin/tenants.php", "Tenants", "building"],
            "users"      => ["admin/users.php", "Users", "users"],
            "events"     => ["admin/events.php", "All events", "calendar"],
            "bookings"   => ["admin/bookings.php", "All bookings", "ticket"],
            "categories" => ["admin/categories.php", "Categories", "tag"],
        ],
        "Monitoring" => [
            "activity"   => ["admin/activity.php", "Activity log", "activity"],
            "outbox"     => ["admin/outbox.php", "Email outbox", "mail"],
        ],
    ],
    "tenant_admin" => [
        "Workspace" => [
            "dashboard" => ["tenant/dashboard.php", "Dashboard", "home"],
            "events"    => ["tenant/events.php", "Events", "calendar"],
            "bookings"  => ["tenant/bookings.php", "Bookings", "ticket"],
            "customers" => ["tenant/customers.php", "Customers", "users"],
            "venues"    => ["tenant/venues.php", "Venues", "venue"],
            "payments"  => ["tenant/payments.php", "Payments", "money"],
            "analytics" => ["tenant/analytics.php", "Analytics", "chart"],
        ],
        "Business" => [
            "staff"     => ["tenant/staff.php", "Staff", "user"],
            "settings"  => ["tenant/settings.php", "Settings", "settings"],
        ],
    ],
    "staff" => [
        "Workspace" => array_filter([
            "dashboard" => ["tenant/dashboard.php", "Dashboard", "home"],
            "events"    => can("events") ? ["tenant/events.php", "My events", "calendar"] : null,
            "bookings"  => can("bookings") ? ["tenant/bookings.php", "Bookings", "ticket"] : null,
            "customers" => can("customers") ? ["tenant/customers.php", "Customers", "users"] : null,
        ]),
    ],
    "customer" => [
        "My account" => [
            "dashboard" => ["customer/dashboard.php", "Dashboard", "home"],
            "bookings"  => ["customer/bookings.php", "My bookings", "ticket"],
            "profile"   => ["customer/profile.php", "Profile", "user"],
            "browse"    => ["events.php", "Browse events", "search"],
        ],
    ],
];
$dashBrand = $dashTenant["brandColor"] ?? "#5b3fd6";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title ?? "Dashboard") ?> | EventEase</title>
    <link rel="icon" href="<?= url("assets/images/favicon.svg") ?>">
    <link rel="stylesheet" href="<?= url("assets/css/style.css") ?>">
    <link rel="stylesheet" href="<?= url("assets/css/dashboard.css") ?>">
</head>
<body style="--brand: <?= e($dashBrand) ?>">
<a class="skip-link" href="#content">Skip to content</a>
<div class="dash">
    <aside class="sidebar" id="sidebar" aria-label="Dashboard menu">
        <a class="brand" href="<?= url("index.php") ?>"><?= brand_mark() ?>EventEase</a>

        <?php if ($dashTenant): ?>
            <div class="side-tenant">
                <?php if (!empty($dashTenant["logo"])): ?>
                    <img src="<?= e(img_url($dashTenant["logo"])) ?>" alt="">
                <?php else: ?>
                    <span class="initial"><?= e(strtoupper(substr($dashTenant["name"], 0, 1))) ?></span>
                <?php endif; ?>
                <div><b><?= e($dashTenant["name"]) ?></b><small><?= $dashRole === "staff" ? "Staff" : "Admin" ?> &middot; <?= e(ucfirst($dashTenant["status"])) ?></small></div>
            </div>
        <?php elseif ($dashRole === "super_admin"): ?>
            <div class="side-tenant"><span class="initial"><?= icon("shield") ?></span><div><b>Super admin</b><small>Platform control</small></div></div>
        <?php endif; ?>

        <nav class="side-nav">
            <?php foreach ($dashMenus[$dashRole] ?? [] as $dashGroup => $dashItems): ?>
                <div class="side-label"><?= e($dashGroup) ?></div>
                <?php foreach ($dashItems as $dashKey => $dashItem): ?>
                    <a href="<?= url($dashItem[0]) ?>" class="<?= ($active ?? "") === $dashKey ? "active" : "" ?>"<?= ($active ?? "") === $dashKey ? ' aria-current="page"' : "" ?>><?= icon($dashItem[2]) ?><?= e($dashItem[1]) ?></a>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <div class="side-label">Account</div>
            <a href="<?= url("notifications.php") ?>" class="<?= ($active ?? "") === "notifications" ? "active" : "" ?>"><?= icon("bell") ?>Notifications<?php if ($dashUnread): ?><span class="pill"><?= $dashUnread ?></span><?php endif; ?></a>
            <?php if ($dashRole !== "customer"): ?>
                <a href="<?= url("account.php") ?>" class="<?= ($active ?? "") === "account" ? "active" : "" ?>"><?= icon("lock") ?>My account</a>
            <?php endif; ?>
        </nav>

        <div class="side-foot">
            <?php if ($dashTenant): ?><a href="<?= url("organizer.php?slug=" . urlencode($dashTenant["slug"])) ?>">View public page</a><?php endif; ?>
            <a href="<?= url("index.php") ?>">Go to website</a>
            <a href="<?= logout_url() ?>">Log out</a>
        </div>
    </aside>

    <div class="dash-main">
        <header class="topbar">
            <div style="display:flex;align-items:center;gap:12px">
                <button class="side-toggle" id="sideToggle" aria-label="Open menu" aria-expanded="false"><span></span><span></span><span></span></button>
                <h1><?= e($page_title ?? "Dashboard") ?></h1>
            </div>
            <div class="right">
                <a class="bell" href="<?= url("notifications.php") ?>" aria-label="Notifications, <?= $dashUnread ?> unread"><?= icon("bell") ?><?php if ($dashUnread): ?><span class="count" id="bellCount"><?= $dashUnread ?></span><?php endif; ?></a>
                <a class="user-chip" href="<?= url($dashRole === "customer" ? "customer/profile.php" : "account.php") ?>">
                    <span class="avatar"><?= e(strtoupper(substr($_SESSION["name"] ?? "U", 0, 1))) ?></span>
                    <span><?= e($_SESSION["name"] ?? "") ?></span>
                </a>
            </div>
        </header>
        <div class="dash-content" id="content">
            <?php show_flash(); ?>
