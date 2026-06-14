<?php
require_once __DIR__ . '/../config/database.php';
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

class RideModel {
    public static function col() { return Database::collection('rides'); }

    public static function create(array $d): array {
        $doc = [
            'userId' => new ObjectId($d['userId']),
            'driverId' => null,
            'rideType' => $d['rideType'],
            'pickup' => $d['pickup'],
            'dropoff' => $d['dropoff'],
            'distanceKm' => (float) $d['distanceKm'],
            'durationMin' => (float) $d['durationMin'],
            'fare' => (float) $d['fare'],
            'status' => 'requested',
            'paymentMethod' => $d['paymentMethod'] ?? 'cash',
            'paymentStatus' => 'pending',
            'couponCode' => $d['couponCode'] ?? null,
            'createdAt' => new UTCDateTime(),
        ];
        $r = self::col()->insertOne($doc);
        $doc['_id'] = $r->getInsertedId();
        return $doc;
    }

    public static function findById(string $id) {
        return self::col()->findOne(['_id' => new ObjectId($id)]);
    }
    public static function byUser(string $userId, int $limit = 50) {
        return self::col()->find(
            ['userId' => new ObjectId($userId)],
            ['limit' => $limit, 'sort' => ['createdAt' => -1]]
        )->toArray();
    }
    public static function byDriver(string $driverId, int $limit = 50) {
        return self::col()->find(
            ['driverId' => new ObjectId($driverId)],
            ['limit' => $limit, 'sort' => ['createdAt' => -1]]
        )->toArray();
    }
    public static function pendingRequests(int $limit = 20) {
        return self::col()->find(
            ['status' => 'requested', 'driverId' => null],
            ['limit' => $limit, 'sort' => ['createdAt' => -1]]
        )->toArray();
    }
    public static function setStatus(string $id, string $status, array $extra = []) {
        $set = array_merge(['status' => $status], $extra);
        self::col()->updateOne(['_id' => new ObjectId($id)], ['$set' => $set]);
    }
    public static function assignDriver(string $id, string $driverId) {
        self::col()->updateOne(
            ['_id' => new ObjectId($id), 'status' => 'requested'],
            ['$set' => [
                'driverId' => new ObjectId($driverId),
                'status' => 'accepted',
                'acceptedAt' => new UTCDateTime()
            ]]
        );
    }
    public static function all(array $filter = [], int $limit = 100) {
        return self::col()->find($filter, ['limit' => $limit, 'sort' => ['createdAt' => -1]])->toArray();
    }
    public static function count(array $filter = []): int {
        return self::col()->countDocuments($filter);
    }
    public static function sumRevenue(array $filter = []): float {
        $cursor = self::col()->aggregate([
            ['$match' => array_merge(['status' => 'completed'], $filter)],
            ['$group' => ['_id' => null, 'total' => ['$sum' => '$fare']]]
        ]);
        foreach ($cursor as $row) return (float) $row['total'];
        return 0.0;
    }
}
