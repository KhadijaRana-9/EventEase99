<?php
/*
 * Tenant onboarding:
 * 1. validate the form
 * 2. create the tenant document  -> MongoDB gives it a unique _id = tenantId
 * 3. create the first user with role tenant_admin and that tenantId
 * 4. tell the super admins, log the owner in
 */
require_once __DIR__ . "/../includes/functions.php";

if (!is_post()) redirect("register-business.php");
verify_csrf();

$fields = ["business_name", "category", "city", "business_email", "business_phone", "owner_name", "owner_email"];
remember_input($fields);
$businessName  = post_str("business_name", 80);
$category      = post_str("category", 60);
$city          = post_str("city", 60);
$businessEmail = strtolower(post_str("business_email", 150));
$businessPhone = post_str("business_phone", 11);
$ownerName     = post_str("owner_name", 80);
$ownerEmail    = strtolower(post_str("owner_email", 150));
$password      = post_raw("password");
$confirm       = post_raw("confirm");

$error = null;
if (mb_strlen($businessName) < 3)        $error = "Enter your business name (at least 3 characters).";
elseif ($category === "")                $error = "Choose a business category.";
elseif ($city === "")                    $error = "Enter your city.";
elseif (!valid_email($businessEmail))    $error = "Enter a valid business email.";
elseif (!valid_phone($businessPhone))    $error = "Business phone must be 11 digits starting with 03.";
elseif (mb_strlen($ownerName) < 3)       $error = "Enter the owner's full name.";
elseif (!valid_email($ownerEmail))       $error = "Enter a valid login email.";
elseif (db_count("users", ["email" => $ownerEmail]) > 0) $error = "An account with this login email already exists.";
else                                     $error = password_problem($password, $confirm);

[$logo, $uploadError] = $error ? [null, null] : upload_image("logo", "logos");
if (!$error && $uploadError) $error = $uploadError;

if ($error) {
    flash("error", $error);
    redirect("register-business.php");
}

// Unique slug for the public page, e.g. royal-occasions, royal-occasions-2
$slug = slugify($businessName);
$base = $slug;
for ($n = 2; db_count("tenants", ["slug" => $slug]) > 0; $n++) {
    $slug = $base . "-" . $n;
}

$tenantId = db_insert("tenants", [
    "name" => $businessName, "slug" => $slug, "category" => $category, "ownerName" => $ownerName,
    "email" => $businessEmail, "phone" => $businessPhone, "city" => $city, "address" => "",
    "brandColor" => "#5b3fd6", "tagline" => "", "logo" => $logo ?: "", "status" => "pending",
]);

$userId = db_insert("users", [
    "tenantId" => $tenantId, "name" => $ownerName, "email" => $ownerEmail, "phone" => $businessPhone,
    "passwordHash" => password_hash($password, PASSWORD_DEFAULT), "role" => "tenant_admin",
    "permissions" => [], "status" => "active",
]);
if ($userId === false) {
    db_delete("tenants", ["_id" => oid($tenantId)]);   // undo, the email was taken meanwhile
    flash("error", "An account with this login email already exists.");
    redirect("register-business.php");
}

login_user(db_find_one("users", ["_id" => oid($userId)]));
forget_input();
log_activity("tenant_registered", "Workspace created for " . $businessName, $tenantId);
notify_super_admins("tenant", "New business registered", $businessName . " (" . $city . ") is waiting for activation.", "admin/tenant-view.php?id=" . $tenantId);
notify($userId, $tenantId, "welcome", "Your workspace is ready", "Add venues and events now. They go public once EventEase activates your workspace.", "tenant/settings.php");
send_email($ownerEmail, "Your EventEase workspace", "Hi $ownerName,\n\nYour workspace for $businessName has been created (tenant ID: $tenantId).\nIt will be reviewed by the EventEase team. Meanwhile you can add venues, staff and draft events.\n\nEventEase", $tenantId);

flash("success", "Workspace created. Your tenant ID is " . $tenantId . ". Set up your business while we review it.");
redirect("tenant/dashboard.php");
