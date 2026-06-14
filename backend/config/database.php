<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/config.php';

use MongoDB\Client;

class Database {
    private static ?Client $client = null;
    private static $db = null;

    public static function db() {
        if (self::$db === null) {
            self::$client = new Client(MONGO_URI);
            self::$db = self::$client->selectDatabase(DB_NAME);
            self::ensureIndexes();
        }
        return self::$db;
    }

    public static function collection(string $name) {
        return self::db()->selectCollection($name);
    }

    private static function ensureIndexes(): void {
        try {
            self::$db->users->createIndex(['email' => 1], ['unique' => true]);
            self::$db->users->createIndex(['phone' => 1], ['unique' => true, 'sparse' => true]);
            self::$db->drivers->createIndex(['userId' => 1], ['unique' => true]);
            self::$db->rides->createIndex(['userId' => 1, 'createdAt' => -1]);
            self::$db->rides->createIndex(['driverId' => 1, 'createdAt' => -1]);
            self::$db->rides->createIndex(['status' => 1]);
            self::$db->wallets->createIndex(['userId' => 1], ['unique' => true]);
            self::$db->transactions->createIndex(['userId' => 1, 'createdAt' => -1]);
            self::$db->coupons->createIndex(['code' => 1], ['unique' => true]);
        } catch (\Throwable $e) { /* indexes may already exist */ }
    }
}
