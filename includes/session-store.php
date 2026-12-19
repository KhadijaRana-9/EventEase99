<?php
/*
 * includes/session-store.php
 * Keeps PHP sessions in MongoDB (collection "sessions") instead of files.
 * Why: on online hosting such as Vercel every request can run on a fresh
 * server, so session files would be lost and users would be logged out.
 * Each document: { _id: session id, data: base64 text, updatedAt: unix time }
 */
class MongoSessionStore implements SessionHandlerInterface
{
    private $lifetime;

    public function __construct($lifetime)
    {
        $this->lifetime = (int)$lifetime;
    }

    public function open($path, $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read($id): string|false
    {
        try {
            $row = db_find_one("sessions", ["_id" => (string)$id]);
        } catch (Throwable $e) {
            return "";   // database down: page still opens (setup.php shows why)
        }
        if (!$row || ($row["updatedAt"] ?? 0) < time() - $this->lifetime) {
            return "";
        }
        return base64_decode($row["data"] ?? "") ?: "";
    }

    public function write($id, $data): bool
    {
        $set = ["data" => base64_encode($data), "updatedAt" => time()];
        try {
            return $this->save((string)$id, $set);
        } catch (Throwable $e) {
            return true;
        }
    }

    private function save($id, $set)
    {
        if (db_update("sessions", ["_id" => (string)$id], ['$set' => $set]) > 0) {
            return true;
        }
        if (db_insert("sessions", ["_id" => (string)$id] + $set) === false) {
            // another request created it a moment ago
            db_update("sessions", ["_id" => (string)$id], ['$set' => $set]);
        }
        return true;
    }

    public function destroy($id): bool
    {
        try {
            db_delete("sessions", ["_id" => (string)$id]);
        } catch (Throwable $e) {
        }
        return true;
    }

    public function gc($max_lifetime): int|false
    {
        try {
            return db_delete("sessions", ["updatedAt" => ['$lt' => time() - $this->lifetime]], true);
        } catch (Throwable $e) {
            return 0;
        }
    }
}
