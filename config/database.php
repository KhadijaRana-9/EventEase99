<?php
/*
 * ============================================================
 *  config/database.php
 *  MongoDB connection + small helper functions.
 *
 *  Every database call in the project goes through the db_*
 *  functions below, so all MongoDB code lives in ONE file.
 *  It uses the official "mongodb" PHP extension only
 *  (MongoDB\Driver\...), no Composer library is needed.
 * ============================================================
 */

// ---- Connection settings ----
// Online hosting (Vercel): set MONGO_URI and MONGO_DB as environment variables.
// The connection string holds a password, so it is never written in this file.
// On XAMPP nothing needs setting: the local MongoDB below is used.
// trim() removes spaces, new lines or quotes that slip in when pasting the value.
define("MONGO_URI", trim((string)getenv("MONGO_URI"), " \t\n\r\0\x0B\"'") ?: "mongodb://127.0.0.1:27017");
define("MONGO_DB", trim((string)getenv("MONGO_DB"), " \t\n\r\0\x0B\"'") ?: "eventease_platform");   // database name

use MongoDB\Driver\Manager;
use MongoDB\Driver\Query;
use MongoDB\Driver\BulkWrite;
use MongoDB\Driver\Command;
use MongoDB\BSON\ObjectId;

/** Returns the one shared connection (created on first use). */
function mongo()
{
    static $manager = null;
    if ($manager === null) {
        if (!extension_loaded("mongodb")) {
            throw new RuntimeException("The PHP mongodb extension is not enabled. Add extension=mongodb to php.ini.");
        }
        $manager = new Manager(MONGO_URI, ["serverSelectionTimeoutMS" => 5000]);
    }
    return $manager;
}

/** Full namespace, e.g. "eventease.events" */
function ns($collection)
{
    return MONGO_DB . "." . $collection;
}

/**
 * Turns a string id into a MongoDB ObjectId.
 * Returns null if the text is not a valid id (so bad ids from the URL
 * can never reach a query).
 */
function oid($id)
{
    if ($id instanceof ObjectId) {
        return $id;
    }
    if (is_string($id) && preg_match('/^[a-f0-9]{24}$/i', $id)) {
        return new ObjectId($id);
    }
    return null;
}

/** Converts a document's _id to a plain string (used in links and forms). */
function sid($doc)
{
    return isset($doc["_id"]) ? (string)$doc["_id"] : "";
}

/**
 * Find many documents.
 * $options can contain: sort, limit, skip, projection
 * Returns an array of associative arrays.
 */
function db_find($collection, $filter = [], $options = [])
{
    $query  = new Query($filter, $options);
    $cursor = mongo()->executeQuery(ns($collection), $query);
    $cursor->setTypeMap(["root" => "array", "document" => "array", "array" => "array"]);
    return $cursor->toArray();
}

/** Find one document or null. */
function db_find_one($collection, $filter = [], $options = [])
{
    $options["limit"] = 1;
    $rows = db_find($collection, $filter, $options);
    return $rows[0] ?? null;
}

/** Count documents that match a filter. */
function db_count($collection, $filter = [])
{
    $command = new Command(["count" => $collection, "query" => (object)$filter]);
    $result  = mongo()->executeCommand(MONGO_DB, $command)->toArray();
    return (int)($result[0]->n ?? 0);
}

/**
 * Insert one document. Adds createdAt if missing.
 * Returns the new id as a string, or false if a unique index refused it
 * (for example a duplicate email).
 */
function db_insert($collection, $document)
{
    global $DB_BUFFER;
    if (!isset($document["_id"])) {
        $document["_id"] = new ObjectId();
    }
    if (!isset($document["createdAt"])) {
        $document["createdAt"] = now();
    }
    // While loading sample data, inserts are collected and sent in batches
    // (one round trip per collection instead of one per document).
    if (is_array($DB_BUFFER)) {
        $DB_BUFFER[$collection][] = $document;
        return (string)$document["_id"];
    }
    $bulk = new BulkWrite();
    $bulk->insert($document);
    try {
        mongo()->executeBulkWrite(ns($collection), $bulk);
    } catch (MongoDB\Driver\Exception\BulkWriteException $e) {
        // Error 11000 = duplicate key (unique index)
        if (strpos($e->getMessage(), "E11000") !== false) {
            return false;
        }
        throw $e;
    }
    return (string)$document["_id"];
}

/** Start collecting inserts (used by the sample-data loader). */
function db_buffer_start()
{
    global $DB_BUFFER;
    $DB_BUFFER = [];
}

/** Send all collected inserts, one batch per collection. */
function db_buffer_flush($stop = false)
{
    global $DB_BUFFER;
    $pending = is_array($DB_BUFFER) ? $DB_BUFFER : [];
    $DB_BUFFER = $stop ? null : [];
    foreach ($pending as $collection => $docs) {
        $bulk = new BulkWrite(["ordered" => true]);
        foreach ($docs as $doc) {
            $bulk->insert($doc);
        }
        mongo()->executeBulkWrite(ns($collection), $bulk);
    }
}

/**
 * Update documents. $update uses MongoDB operators, e.g. ['$set' => [...]].
 * Returns how many documents matched.
 */
function db_update($collection, $filter, $update, $many = false)
{
    $bulk = new BulkWrite();
    $bulk->update($filter, $update, ["multi" => $many]);
    $result = mongo()->executeBulkWrite(ns($collection), $bulk);
    return $result->getMatchedCount();
}

/** Delete documents. Returns how many were deleted. */
function db_delete($collection, $filter, $many = false)
{
    $bulk = new BulkWrite();
    $bulk->delete($filter, ["limit" => $many ? 0 : 1]);
    $result = mongo()->executeBulkWrite(ns($collection), $bulk);
    return $result->getDeletedCount();
}

/**
 * ATOMIC "find and update" in a single step (MongoDB findAndModify).
 * Used for ticket seats: the filter says "only if enough seats are left",
 * and the update subtracts them. Two customers can never both get the
 * last seat, because MongoDB applies this to one document at a time.
 * Returns the updated document, or null if nothing matched.
 */
function db_find_and_update($collection, $filter, $update)
{
    $command = new Command([
        "findAndModify" => $collection,
        "query"         => (object)$filter,
        "update"        => $update,
        "new"           => true,
    ]);
    $cursor = mongo()->executeCommand(MONGO_DB, $command);
    $cursor->setTypeMap(["root" => "array", "document" => "array", "array" => "array"]);
    $result = $cursor->toArray();
    return $result[0]["value"] ?? null;
}

/** Create an index (used once by database/indexes.php). */
function db_create_index($collection, $keys, $options = [])
{
    $index = array_merge(["key" => $keys, "name" => implode("_", array_keys($keys))], $options);
    $command = new Command(["createIndexes" => $collection, "indexes" => [$index]]);
    mongo()->executeCommand(MONGO_DB, $command);
}

/** Drop the whole database (only used by the "reset sample data" button). */
function db_drop_database()
{
    try {
        mongo()->executeCommand(MONGO_DB, new Command(["dropDatabase" => 1]));
        return;
    } catch (MongoDB\Driver\Exception\Exception $e) {
        // Online (MongoDB Atlas) a normal "read and write" user may not drop a
        // whole database, so empty it collection by collection instead.
    }
    $cursor = mongo()->executeCommand(MONGO_DB, new Command(["listCollections" => 1, "nameOnly" => true]));
    foreach ($cursor->toArray() as $info) {
        $name = $info->name;
        if (strpos($name, "system.") === 0) {
            continue;
        }
        try {
            mongo()->executeCommand(MONGO_DB, new Command(["drop" => $name]));
        } catch (MongoDB\Driver\Exception\Exception $e) {
            db_delete($name, [], true);
        }
    }
}

/** Current date-time as text, e.g. 2026-12-19 18:30:00 (sorts correctly). */
function now()
{
    return date("Y-m-d H:i:s");
}
