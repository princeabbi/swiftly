<?php
require_once __DIR__ . '/../config/database.php';
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

class WalletModel {
    public static function col() { return Database::collection('wallets'); }
    public static function tx()  { return Database::collection('transactions'); }

    public static function ensure(string $userId): array {
        $existing = self::col()->findOne(['userId' => new ObjectId($userId)]);
        if ($existing) return (array)$existing;
        $doc = [
            'userId' => new ObjectId($userId),
            'balance' => 0.0,
            'currency' => 'USD',
            'updatedAt' => new UTCDateTime(),
        ];
        $r = self::col()->insertOne($doc);
        $doc['_id'] = $r->getInsertedId();
        return $doc;
    }
    public static function get(string $userId) {
        return self::col()->findOne(['userId' => new ObjectId($userId)]);
    }
    public static function adjust(string $userId, float $delta, string $type, array $meta = []): void {
        self::ensure($userId);
        self::col()->updateOne(
            ['userId' => new ObjectId($userId)],
            ['$inc' => ['balance' => $delta], '$set' => ['updatedAt' => new UTCDateTime()]]
        );
        self::tx()->insertOne([
            'userId' => new ObjectId($userId),
            'type' => $type,
            'amount' => $delta,
            'status' => 'completed',
            'meta' => $meta,
            'createdAt' => new UTCDateTime(),
        ]);
    }
    public static function history(string $userId, int $limit = 50) {
        return self::tx()->find(
            ['userId' => new ObjectId($userId)],
            ['limit' => $limit, 'sort' => ['createdAt' => -1]]
        )->toArray();
    }
}
