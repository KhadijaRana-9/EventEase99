<?php
/*
 * ============================================================
 *  includes/functions.php
 *  Loaded first by every page. Starts the session and provides
 *  small helpers: escaping, flash messages, CSRF, input reading,
 *  uploads, email outbox, notifications and the activity log.
 * ============================================================
 */

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/session-store.php";

date_default_timezone_set("Asia/Karachi");

define("APP_NAME", "EventEase");
define("SESSION_TIMEOUT", 30 * 60);          // 30 minutes of inactivity
define("MAX_UPLOAD_BYTES", 2 * 1024 * 1024); // 2 MB

// ---- Base URL of the project, worked out from the folder name ----
// e.g. C:\xampp\htdocs\EventEase  ->  /EventEase/
(function () {
    $docRoot = str_replace("\\", "/", realpath($_SERVER["DOCUMENT_ROOT"] ?? "") ?: "");
    $appRoot = str_replace("\\", "/", realpath(__DIR__ . "/..") ?: "");
    $base = ($docRoot !== "" && stripos($appRoot, $docRoot) === 0) ? substr($appRoot, strlen($docRoot)) : "/EventEase";
    define("BASE_URL", rtrim($base, "/") . "/");
})();

// ---- Friendly error page instead of PHP warnings on screen ----
ini_set("display_errors", "0");
set_exception_handler(function ($e) {
    error_log("[EventEase] " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    http_response_code(500);
    $isDb = $e instanceof MongoDB\Driver\Exception\Exception || stripos($e->getMessage(), "mongodb") !== false;
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Something went wrong</title>"
       . "<style>body{font-family:Segoe UI,Arial,sans-serif;background:#f4f3fb;color:#1b1f3b;display:grid;place-items:center;min-height:100vh;margin:0}"
       . "div{background:#fff;padding:32px 40px;border-radius:16px;max-width:520px;box-shadow:0 10px 30px rgba(27,31,59,.1)}</style></head><body><div>";
    if ($isDb) {
        echo "<h2>Cannot reach the database</h2><p>The database is not responding right now. Wait a moment, then refresh the page.</p>";
    } else {
        echo "<h2>Something went wrong</h2><p>The error has been logged. Go back and try again.</p>";
    }
    echo "<p><a href='" . BASE_URL . "index.php'>Back to the home page</a></p></div></body></html>";
});

// ---- Session: secure cookie + inactivity timeout ----
// Own cookie name + path, so other PHP projects on localhost never share this session
if (session_status() === PHP_SESSION_NONE) {
    // Sessions are kept in MongoDB (includes/session-store.php), so a login keeps
    // working on hosting where each request may run on a different server.
    session_set_save_handler(new MongoSessionStore(SESSION_TIMEOUT), true);
    session_name("EVENTEASE_SID");
    $https = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") || (($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https");
    session_set_cookie_params(["httponly" => true, "samesite" => "Lax", "path" => BASE_URL, "secure" => $https]);
    session_start();
}
if (isset($_SESSION["last_activity"]) && time() - $_SESSION["last_activity"] > SESSION_TIMEOUT) {
    $wasLoggedIn = !empty($_SESSION["user_id"]);
    session_unset();
    if ($wasLoggedIn) {
        $_SESSION["flash"]["error"] = "Your session expired after 30 minutes of inactivity. Please log in again.";
    }
}
$_SESSION["last_activity"] = time();

// =================== Output and navigation ===================

/** Escape text before printing it in HTML (prevents XSS). */
function e($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}

/** Full link to a page inside the project, e.g. url("events.php"). */
function url($path = "")
{
    return BASE_URL . ltrim($path, "/");
}

function redirect($path)
{
    header("Location: " . url($path));
    exit;
}

/** Store a one-time message shown on the next page. $type = success | error | info */
function flash($type, $message)
{
    $_SESSION["flash"][$type] = $message;
}

function show_flash()
{
    foreach (["success", "error", "info"] as $type) {
        if (!empty($_SESSION["flash"][$type])) {
            $role = $type === "error" ? "alert" : "status";
            echo '<div class="alert alert-' . $type . '" role="' . $role . '">' . e($_SESSION["flash"][$type]) . "</div>";
            unset($_SESSION["flash"][$type]);
        }
    }
}

// =================== CSRF protection ===================

function csrf_token()
{
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

/** Hidden input to put inside every POST form. */
function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Stops the request if the form did not come from our own page. */
function verify_csrf()
{
    $sent = post_raw("csrf");
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        flash("error", "The form expired or was sent from another site. Please try again.");
        $back = $_SERVER["HTTP_REFERER"] ?? "";
        header("Location: " . ($back && str_contains($back, $_SERVER["HTTP_HOST"] ?? "") ? $back : url("index.php")));
        exit;
    }
}

// =================== Reading input safely ===================
// Values are always cast to string/number, so an attacker cannot send
// an array like field[$ne]=1 and turn it into a MongoDB operator.

function post_str($key, $max = 500)
{
    $value = $_POST[$key] ?? "";
    return is_string($value) ? mb_substr(trim($value), 0, $max) : "";
}

function get_str($key, $max = 200)
{
    $value = $_GET[$key] ?? "";
    return is_string($value) ? mb_substr(trim($value), 0, $max) : "";
}

function post_int($key)
{
    $value = $_POST[$key] ?? "";
    return is_string($value) && preg_match('/^-?\d+$/', trim($value)) ? (int)$value : null;
}

function post_float($key)
{
    $value = $_POST[$key] ?? "";
    return is_string($value) && is_numeric(trim($value)) ? (float)$value : null;
}

function is_post()
{
    return ($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST";
}

/** Safe text for a "contains" search (special regex characters escaped). */
function search_regex($text)
{
    return new MongoDB\BSON\Regex(preg_quote($text, "/"), "i");
}

function valid_email($email)
{
    return (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
}

function valid_phone($phone)
{
    return (bool)preg_match('/^03\d{9}$/', $phone);
}

function valid_date($date)
{
    $d = DateTime::createFromFormat("Y-m-d", $date);
    return $d && $d->format("Y-m-d") === $date;
}

function valid_time($time)
{
    return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time);
}

// =================== Formatting ===================

function money($amount)
{
    return "PKR " . number_format((float)$amount, 0);
}

function nice_date($date)
{
    return $date ? date("d M Y", strtotime($date)) : "";
}

function nice_time($time)
{
    return $time ? date("g:i A", strtotime($time)) : "";
}

function time_ago($datetime)
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return "just now";
    if ($diff < 3600) return floor($diff / 60) . " min ago";
    if ($diff < 86400) return floor($diff / 3600) . " h ago";
    if ($diff < 604800) return floor($diff / 86400) . " d ago";
    return nice_date($datetime);
}

/** Coloured status label. */
function badge($status)
{
    $colors = [
        "confirmed" => "green", "active" => "green", "published" => "green", "success" => "green", "available" => "green",
        "pending" => "amber", "draft" => "grey", "refund_pending" => "amber", "inactive" => "grey", "unavailable" => "grey",
        "cancelled" => "red", "failed" => "red", "suspended" => "red", "deactivated" => "red", "blocked" => "red", "refunded" => "grey",
    ];
    $color = $colors[$status] ?? "grey";
    $label = ucfirst(str_replace("_", " ", $status));
    return '<span class="badge badge-' . $color . '">' . e($label) . "</span>";
}

/** URL for an image value: either a full web link or a file in uploads/. */
function img_url($value, $fallback = "assets/images/placeholder-event.svg")
{
    if (!$value) {
        return url($fallback);
    }
    if (preg_match('#^https?://#', $value)) {
        return $value;
    }
    if (strpos($value, "file:") === 0) {          // image stored in the database
        return url("media.php?id=" . rawurlencode(substr($value, 5)));
    }
    return url("uploads/" . $value);
}

/** A short, readable unique code, e.g. EE-7K3P9Q2A */
function make_code($prefix)
{
    $chars = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
    $code = "";
    for ($i = 0; $i < 8; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $prefix . "-" . $code;
}

function slugify($text)
{
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', "-", $text), "-"));
    return $slug !== "" ? $slug : "item";
}

// =================== Secure image upload ===================

/**
 * Checks an uploaded image and saves it in the database (collection "files").
 * Returns [filename, null] on success, [null, error] on failure,
 * or [null, null] when no file was chosen.
 */
function upload_image($field, $folder)
{
    if (empty($_FILES[$field]) || $_FILES[$field]["error"] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    $file = $_FILES[$field];
    if ($file["error"] !== UPLOAD_ERR_OK) {
        return [null, "The image could not be uploaded. Try a smaller file."];
    }
    if ($file["size"] > MAX_UPLOAD_BYTES) {
        return [null, "Images must be 2 MB or smaller."];
    }
    // Check the real file type from its content, not from the name
    $allowed = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
    if (!isset($allowed[$mime]) || !@getimagesize($file["tmp_name"])) {
        return [null, "Only JPG, PNG or WebP images are allowed."];
    }
    // The image is stored in MongoDB (collection "files"), not on disk, so it
    // survives on hosting where the disk is wiped between requests.
    $data = file_get_contents($file["tmp_name"]);
    if ($data === false) {
        return [null, "The image could not be saved."];
    }
    $id = new MongoDB\BSON\ObjectId();
    db_insert("files", [
        "_id"      => $id,
        "folder"   => $folder,
        "mime"     => $mime,
        "size"     => strlen($data),
        "data"     => base64_encode($data),
        "tenantId" => current_tenant_id(),
    ]);
    return ["file:" . (string)$id, null];
}

// =================== Email, notifications, activity log ===================

/**
 * Sends an email. A copy is ALWAYS saved in the email_outbox collection
 * (so it can be shown in a demo without an email server). PHP mail() is
 * tried as well; on XAMPP without SMTP it simply returns false.
 */
function send_email($to, $subject, $body, $tenantId = null)
{
    $headers = "From: EventEase <no-reply@eventease.local>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    $delivered = @mail($to, $subject, $body, $headers);
    db_insert("email_outbox", [
        "tenantId"  => $tenantId,
        "to"        => $to,
        "subject"   => $subject,
        "body"      => $body,
        "delivered" => (bool)$delivered,
    ]);
    return $delivered;
}

/** In-app notification for one user (shown under the bell icon). */
function notify($userId, $tenantId, $type, $title, $message, $link = "")
{
    db_insert("notifications", [
        "tenantId" => $tenantId,
        "userId"   => (string)$userId,
        "type"     => $type,
        "title"    => $title,
        "message"  => $message,
        "link"     => $link,
        "isRead"   => false,
    ]);
}

/** Notify every active admin of a tenant (e.g. about a new booking). */
function notify_tenant_admins($tenantId, $type, $title, $message, $link = "")
{
    $admins = db_find("users", ["tenantId" => (string)$tenantId, "role" => "tenant_admin", "status" => "active"]);
    foreach ($admins as $admin) {
        notify(sid($admin), $tenantId, $type, $title, $message, $link);
    }
}

/** Notify every super admin. */
function notify_super_admins($type, $title, $message, $link = "")
{
    foreach (db_find("users", ["role" => "super_admin"]) as $admin) {
        notify(sid($admin), null, $type, $title, $message, $link);
    }
}

/** Audit trail: who did what. */
function log_activity($action, $details = "", $tenantId = null)
{
    db_insert("activity_logs", [
        "tenantId" => $tenantId ?? ($_SESSION["tenant_id"] ?? null),
        "userId"   => $_SESSION["user_id"] ?? null,
        "userName" => $_SESSION["name"] ?? "Guest",
        "role"     => $_SESSION["role"] ?? "guest",
        "action"   => $action,
        "details"  => $details,
        "ip"       => $_SERVER["REMOTE_ADDR"] ?? "",
    ]);
}

/** Simple pagination numbers for lists. */
function page_number()
{
    $page = (int)($_GET["page"] ?? 1);
    return max(1, $page);
}

/** Renders "Previous / Next" links, keeping the current filters. */
function pagination($page, $perPage, $total)
{
    $pages = (int)ceil($total / $perPage);
    if ($pages <= 1) return "";
    $query = $_GET;
    $html = '<nav class="pagination" aria-label="Pages">';
    if ($page > 1) {
        $query["page"] = $page - 1;
        $html .= '<a class="btn btn-ghost btn-sm" href="?' . e(http_build_query($query)) . '">Previous</a>';
    }
    $html .= '<span>Page ' . $page . " of " . $pages . "</span>";
    if ($page < $pages) {
        $query["page"] = $page + 1;
        $html .= '<a class="btn btn-ghost btn-sm" href="?' . e(http_build_query($query)) . '">Next</a>';
    }
    return $html . "</nav>";
}

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/tenant.php";
require_once __DIR__ . "/icons.php";

/** Number of unread notifications for the logged-in user. */
function unread_count()
{
    return is_logged_in() ? db_count("notifications", ["userId" => current_user_id(), "isRead" => false]) : 0;
}

/** Logout link (carries the CSRF token so other sites cannot log you out). */
function logout_url()
{
    return url("auth/logout.php?token=" . urlencode(csrf_token()));
}

// =================== Public event helpers ===================

/** Ids of tenants whose events may be shown publicly. */
function active_tenant_ids()
{
    static $ids = null;
    if ($ids === null) {
        $ids = array_map("sid", db_find("tenants", ["status" => "active"], ["projection" => ["_id" => 1]]));
    }
    return $ids;
}

/** Filter for events the public may see: published, upcoming, active tenant. */
function public_event_filter($extra = [])
{
    return array_merge([
        "status"    => "published",
        "eventDate" => ['$gte' => date("Y-m-d")],
        "tenantId"  => ['$in' => active_tenant_ids()],
    ], $extra);
}

/** Tenant name/slug lookup for showing "by <organizer>" on cards. */
function tenant_names()
{
    static $map = null;
    if ($map === null) {
        $map = [];
        foreach (db_find("tenants", [], ["projection" => ["name" => 1, "slug" => 1, "logo" => 1, "brandColor" => 1]]) as $t) {
            $map[sid($t)] = $t;
        }
    }
    return $map;
}

/** Prints one event card (used on home, events, organizer pages). */
function event_card($ev)
{
    $org = tenant_names()[$ev["tenantId"]] ?? null;
    $seats = (int)$ev["availableSeats"];
    ?>
    <article class="event-card">
        <div class="thumb">
            <img src="<?= e(img_url($ev["image"])) ?>" alt="<?= e($ev["title"]) ?>" loading="lazy" onerror="this.src='<?= url("assets/images/placeholder-event.svg") ?>'">
            <span class="cat"><?= e($ev["categoryName"]) ?></span>
            <span class="date"><b><?= date("d", strtotime($ev["eventDate"])) ?></b><small><?= date("M", strtotime($ev["eventDate"])) ?></small></span>
        </div>
        <div class="body">
            <h3><a href="<?= url("event-details.php?id=" . sid($ev)) ?>"><?= e($ev["title"]) ?></a></h3>
            <p class="meta"><?= icon("pin") ?><?= e($ev["venueName"]) ?>, <?= e($ev["city"]) ?></p>
            <p class="meta"><?= icon("clock") ?><?= date("D, d M", strtotime($ev["eventDate"])) ?> &middot; <?= nice_time($ev["startTime"]) ?></p>
            <?php if ($org): ?><p class="meta"><?= icon("building") ?>by <?= e($org["name"]) ?></p><?php endif; ?>
            <div class="foot">
                <span class="price"><?= $ev["price"] > 0 ? money($ev["price"]) : "Free" ?></span>
                <?php if ($seats <= 0): ?>
                    <span class="sold-out">Sold out</span>
                <?php elseif ($seats <= 20): ?>
                    <span class="seats-left">Only <?= $seats ?> left</span>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php
}

// =================== Keeping form values after an error ===================

/** Remember what the user typed (never passwords) so the form can be refilled. */
function remember_input($fields)
{
    $_SESSION["old"] = [];
    foreach ($fields as $f) {
        $_SESSION["old"][$f] = post_str($f, 2000);
    }
}

/** Value typed earlier, used once. */
function old($field, $default = "")
{
    return $_SESSION["old"][$field] ?? $default;
}

function forget_input()
{
    unset($_SESSION["old"]);
}

/** Raw text from the form, not trimmed (used for passwords). Arrays become "". */
function post_raw($key)
{
    $value = $_POST[$key] ?? "";
    return is_string($value) ? $value : "";
}
