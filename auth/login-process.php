<?php
/* Checks email + password, starts the session and sends each role to its dashboard. */
require_once __DIR__ . "/../includes/functions.php";

if (!is_post()) redirect("login.php");
verify_csrf();

$email    = strtolower(post_str("email", 150));
$password = post_raw("password");
remember_input(["email"]);

// Simple brute-force brake: 5 wrong tries -> wait 1 minute
$_SESSION["login_fails"] = $_SESSION["login_fails"] ?? [];
$_SESSION["login_fails"] = array_filter($_SESSION["login_fails"], fn($t) => $t > time() - 60);
if (count($_SESSION["login_fails"]) >= 5) {
    flash("error", "Too many attempts. Wait one minute and try again.");
    redirect("login.php");
}

$user = valid_email($email) ? db_find_one("users", ["email" => $email]) : null;

if (!$user || !is_string($password) || !password_verify($password, $user["passwordHash"])) {
    $_SESSION["login_fails"][] = time();
    log_activity("login_failed", "Failed login for " . $email);
    flash("error", "That email and password do not match. Check them and try again.");
    redirect("login.php");
}

$block = account_block_reason($user);
if ($block) {
    flash("error", $block);
    redirect("login.php");
}

login_user($user);
forget_input();
unset($_SESSION["login_fails"]);
log_activity("login", "Logged in", $user["tenantId"] ?? null);
flash("success", "Welcome back, " . $user["name"] . ".");

// Go back to the page that asked for login, or to the role's home
$next = post_str("next", 200);
if ($user["role"] === "customer" && $next !== "" && preg_match('#^[a-z0-9\-/]+\.php(\?[a-z0-9=&_\-]*)?$#i', $next)) {
    redirect($next);
}
redirect(role_home($user["role"]));
