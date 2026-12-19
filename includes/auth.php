<?php
/*
 * ============================================================
 *  includes/auth.php
 *  Login session and role-based access control.
 *
 *  Roles:  super_admin | tenant_admin | staff | customer
 *  The role and tenant are ALWAYS read from the database at login
 *  and kept in the session. They are never taken from a form.
 * ============================================================
 */

/** Staff permissions a tenant admin can tick. */
const STAFF_PERMISSIONS = [
    "events"    => "Manage assigned events",
    "bookings"  => "Manage bookings of assigned events",
    "customers" => "View and edit customers",
];

/** Called after the password has been verified. */
function login_user($user)
{
    session_regenerate_id(true);           // new session id = no session fixation
    $_SESSION["user_id"]   = sid($user);
    $_SESSION["name"]      = $user["name"];
    $_SESSION["email"]     = $user["email"];
    $_SESSION["role"]      = $user["role"];
    $_SESSION["tenant_id"] = $user["tenantId"] ?? null;
    $_SESSION["last_activity"] = time();
    db_update("users", ["_id" => $user["_id"]], ['$set' => ["lastLoginAt" => now()]]);
}

function logout_user()
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function is_logged_in()
{
    return !empty($_SESSION["user_id"]);
}

function current_role()
{
    return $_SESSION["role"] ?? "guest";
}

function current_user_id()
{
    return $_SESSION["user_id"] ?? null;
}

/** The logged-in user's full record (read once per request). */
function current_user()
{
    static $user = false;
    if ($user === false) {
        $user = is_logged_in() ? db_find_one("users", ["_id" => oid($_SESSION["user_id"])]) : null;
    }
    return $user;
}

/** Where each role goes after login. */
function role_home($role)
{
    return [
        "super_admin"  => "admin/dashboard.php",
        "tenant_admin" => "tenant/dashboard.php",
        "staff"        => "tenant/dashboard.php",
        "customer"     => "customer/dashboard.php",
    ][$role] ?? "index.php";
}

/** Checks whether this account may log in right now. Returns an error text or null. */
function account_block_reason($user)
{
    if (($user["status"] ?? "active") !== "active") {
        return "This account has been deactivated. Contact the business or the EventEase admin.";
    }
    if (in_array($user["role"], ["tenant_admin", "staff"])) {
        $tenant = db_find_one("tenants", ["_id" => oid($user["tenantId"] ?? "")]);
        if (!$tenant) {
            return "This business workspace no longer exists.";
        }
        if ($tenant["status"] === "suspended") {
            return "This business has been suspended by the EventEase admin.";
        }
        if ($tenant["status"] === "deactivated") {
            return "This business workspace has been deactivated.";
        }
    }
    return null;
}

/** Page needs any logged-in user. */
function require_login()
{
    if (!is_logged_in()) {
        flash("error", "Please log in to continue.");
        $_SESSION["after_login"] = $_SERVER["REQUEST_URI"] ?? "";
        redirect("login.php");
    }
    // Re-check on every request: an admin may have blocked the account meanwhile
    $user = current_user();
    $reason = $user ? account_block_reason($user) : "Your account could not be found.";
    if ($reason) {
        logout_user();
        flash("error", $reason);
        redirect("login.php");
    }
}

/** Page is only for the listed roles, e.g. require_role("tenant_admin", "staff"). */
function require_role(...$roles)
{
    require_login();
    if (!in_array(current_role(), $roles, true)) {
        log_activity("access_denied", "Tried to open " . ($_SERVER["REQUEST_URI"] ?? ""));
        flash("error", "Your account does not have access to that page.");
        redirect(role_home(current_role()));
    }
}

/**
 * Can the current user do this? Tenant admins can do everything in their
 * own tenant; staff only what was ticked for them.
 */
function can($permission)
{
    $role = current_role();
    if ($role === "tenant_admin") {
        return true;
    }
    if ($role === "staff") {
        $user = current_user();
        return in_array($permission, $user["permissions"] ?? [], true);
    }
    return false;
}

/** Stops the page if the user lacks a permission. */
function require_permission($permission)
{
    if (!can($permission)) {
        flash("error", "You do not have permission for that. Ask your business admin.");
        redirect("tenant/dashboard.php");
    }
}

/** Password rule used on every form that sets a password. */
function password_problem($password, $confirm = null)
{
    if (strlen($password) < 8) {
        return "Password must be at least 8 characters.";
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return "Password must contain at least one letter and one number.";
    }
    if ($confirm !== null && $password !== $confirm) {
        return "The two passwords do not match.";
    }
    return null;
}
