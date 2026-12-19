<?php
/*
 * ============================================================
 *  includes/tenant.php
 *  TENANT ISOLATION - the most important file of the project.
 *
 *  Every tenant page reads and writes data through these helpers.
 *  They ALWAYS add the logged-in user's tenantId (from the session)
 *  to the query, so one business can never see, change or delete
 *  another business's records - even if someone edits an id in the
 *  URL or in a form.
 * ============================================================
 */

/** The tenant of the logged-in user (never taken from the request). */
function current_tenant_id()
{
    return $_SESSION["tenant_id"] ?? null;
}

/** The tenant document of the logged-in user. */
function current_tenant()
{
    static $tenant = false;
    if ($tenant === false) {
        $tid = current_tenant_id();
        $tenant = $tid ? db_find_one("tenants", ["_id" => oid($tid)]) : null;
    }
    return $tenant;
}

/** Adds the tenant condition to any filter. */
function tenant_filter($filter = [])
{
    $tid = current_tenant_id();
    if (!$tid) {
        // No tenant in the session: match nothing at all.
        throw new RuntimeException("Tenant query without a tenant session.");
    }
    $filter["tenantId"] = $tid;
    return $filter;
}

function tenant_find($collection, $filter = [], $options = [])
{
    return db_find($collection, tenant_filter($filter), $options);
}

function tenant_find_one($collection, $filter = [], $options = [])
{
    return db_find_one($collection, tenant_filter($filter), $options);
}

function tenant_count($collection, $filter = [])
{
    return db_count($collection, tenant_filter($filter));
}

/** Insert: any tenantId in $document is overwritten with the session's. */
function tenant_insert($collection, $document)
{
    $document = tenant_filter($document);   // sets tenantId from the session
    return db_insert($collection, $document);
}

/** Update only inside this tenant. */
function tenant_update($collection, $filter, $update, $many = false)
{
    unset($update['$set']["tenantId"]);   // the tenant of a record can never be changed
    return db_update($collection, tenant_filter($filter), $update, $many);
}

/** Delete only inside this tenant. */
function tenant_delete($collection, $filter, $many = false)
{
    return db_delete($collection, tenant_filter($filter), $many);
}

/**
 * Loads ONE record by its id, but only if it belongs to this tenant.
 * Otherwise the attempt is written to the activity log and the user
 * is sent back with "not found" (we do not even reveal it exists).
 */
function tenant_find_or_deny($collection, $id, $backTo)
{
    $objectId = oid($id);
    $record = $objectId ? tenant_find_one($collection, ["_id" => $objectId]) : null;
    if (!$record) {
        $exists = $objectId ? db_find_one($collection, ["_id" => $objectId]) : null;
        if ($exists) {
            log_activity("cross_tenant_blocked", "Blocked access to $collection/$id belonging to another tenant");
        }
        flash("error", "That record was not found in your workspace.");
        redirect($backTo);
    }
    return $record;
}

/**
 * Staff who are event managers only see events they are assigned to.
 * Returns the extra filter for the events collection.
 */
function staff_event_filter()
{
    if (current_role() === "staff") {
        return ["assignedStaff" => current_user_id()];
    }
    return [];
}

/** Ids of the events the current staff member may work with (null = all). */
function staff_event_ids()
{
    if (current_role() !== "staff") {
        return null;
    }
    $ids = [];
    foreach (tenant_find("events", staff_event_filter(), ["projection" => ["_id" => 1]]) as $event) {
        $ids[] = sid($event);
    }
    return $ids;
}

/** True when the tenant is allowed to show events publicly. */
function tenant_is_active()
{
    $tenant = current_tenant();
    return $tenant && $tenant["status"] === "active";
}
