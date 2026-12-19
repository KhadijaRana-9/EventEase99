<?php
/*
 * Public page header. Before including, a page may set:
 *   $page_title  - text for the browser tab
 *   $on_hero     - true when the page starts with a full photo (transparent menu)
 */
$current_page = basename($_SERVER["PHP_SELF"]);
function nav_item($file, $label)
{
    global $current_page;
    $active = $current_page === $file ? ' class="active" aria-current="page"' : "";
    echo '<a href="' . url($file) . '"' . $active . ">" . e($label) . "</a>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="EventEase - discover and book weddings, concerts, conferences and parties run by event companies across Pakistan.">
    <title><?= e($page_title ?? "EventEase") ?> | EventEase</title>
    <link rel="icon" href="<?= url("assets/images/favicon.svg") ?>">
    <link rel="stylesheet" href="<?= url("assets/css/style.css") ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header<?= !empty($on_hero) ? " on-hero" : "" ?>">
    <div class="container nav">
        <a class="brand" href="<?= url("index.php") ?>"><?= brand_mark() ?>EventEase</a>
        <button class="menu-toggle" id="menuToggle" aria-label="Open menu" aria-expanded="false"><span></span><span></span><span></span></button>
        <nav class="nav-links" id="navLinks" aria-label="Main">
            <?php nav_item("events.php", "Events"); ?>
            <?php nav_item("register-business.php", "For businesses"); ?>
            <?php nav_item("help.php", "Help"); ?>
            <?php if (is_logged_in()): ?>
                <?php $hdrUnread = unread_count(); ?>
                <a class="bell" href="<?= url("notifications.php") ?>" aria-label="Notifications, <?= $hdrUnread ?> unread">
                    <?= icon("bell") ?><?php if ($hdrUnread): ?><span class="count"><?= $hdrUnread ?></span><?php endif; ?>
                </a>
                <a class="btn btn-light btn-sm" href="<?= url(role_home(current_role())) ?>">My dashboard</a>
                <a href="<?= logout_url() ?>">Log out</a>
            <?php else: ?>
                <?php nav_item("login.php", "Log in"); ?>
                <a class="btn btn-sm" href="<?= url("register.php") ?>">Sign up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main id="main">
<?php if (empty($on_hero) && !empty($_SESSION["flash"])): ?>
    <div class="container" style="margin-top:20px"><?php show_flash(); ?></div>
<?php endif; ?>
