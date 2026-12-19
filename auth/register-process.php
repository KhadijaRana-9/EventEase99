<?php
/* Creates a CUSTOMER account. The role is fixed here, never read from the form. */
require_once __DIR__ . "/../includes/functions.php";

if (!is_post()) redirect("register.php");
verify_csrf();

$name  = post_str("name", 80);
$email = strtolower(post_str("email", 150));
$phone = post_str("phone", 11);
$password = post_raw("password");
$confirm  = post_raw("confirm");
remember_input(["name", "email", "phone"]);

$error = null;
if (mb_strlen($name) < 3)        $error = "Enter your full name (at least 3 characters).";
elseif (!valid_email($email))    $error = "Enter a valid email address.";
elseif (!valid_phone($phone))    $error = "Mobile number must be 11 digits starting with 03.";
else                             $error = password_problem($password, $confirm);

if ($error) {
    flash("error", $error);
    redirect("register.php");
}

$id = db_insert("users", [
    "tenantId" => null,
    "name" => $name,
    "email" => $email,
    "phone" => $phone,
    "passwordHash" => password_hash($password, PASSWORD_DEFAULT),
    "role" => "customer",
    "permissions" => [],
    "status" => "active",
]);
if ($id === false) {   // unique index on email refused it
    flash("error", "An account with this email already exists. Log in instead.");
    redirect("register.php");
}

$user = db_find_one("users", ["_id" => oid($id)]);
login_user($user);
forget_input();
log_activity("register", "Customer account created");
notify($id, null, "welcome", "Welcome to EventEase", "Your account is ready. Browse events and book your first ticket.", "events.php");
flash("success", "Your account is ready. Welcome, " . $name . "!");
redirect("customer/dashboard.php");
