<?php
require_once __DIR__ . "/../includes/functions.php";

// The token stops other websites from logging people out with a hidden link
if (is_logged_in() && hash_equals(csrf_token(), get_str("token", 100))) {
    log_activity("logout", "Logged out");
    logout_user();
    flash("success", "You have been logged out.");
}
redirect("index.php");
