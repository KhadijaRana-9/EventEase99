<?php
/*
 * media.php?id=...  -  sends an uploaded image that is stored in MongoDB
 * (collection "files"). Only JPG, PNG and WebP were ever accepted on upload.
 */
require_once __DIR__ . "/config/database.php";

$id = oid((string)($_GET["id"] ?? ""));
$file = $id ? db_find_one("files", ["_id" => $id]) : null;
$types = ["image/jpeg", "image/png", "image/webp"];

if (!$file || !in_array($file["mime"] ?? "", $types, true)) {
    http_response_code(404);
    header("Content-Type: text/plain");
    exit("Image not found");
}
header("Content-Type: " . $file["mime"]);
header("X-Content-Type-Options: nosniff");
header("Cache-Control: public, max-age=31536000, immutable");
echo base64_decode($file["data"]);
