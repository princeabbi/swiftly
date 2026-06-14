<?php
require_once __DIR__ . '/../config/database.php';
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

class ReviewModel {
    public static function col() { return Database::collection('reviews'); }

    public static function create(array $d) {
        $doc = [
            'rideId' => new ObjectId($d['rideId']),
            'userId' => new ObjectId($d['userId']),
            'driverId' => isset($d['driverId']) ? new ObjectId($d['driverId']) : null,
            'rating' => (int) $d['rating'],
            'comment' => $d['comment'] ?? '',
            'createdAt' => new UTCDateTime(),
        ];
        self::col()->insertOne($doc);
        return $doc;
    }
    public static function forDriver(string $driverId) {
        return self::col()->find(['driverId' => new ObjectId($driverId)])->toArray();
    }
}

class CouponModel {
    public static function col() { return Database::collection('coupons'); }
    public static function create(array $d) {
        $doc = [
            'code' => strtoupper($d['code']),
            'type' => $d['type'], // percent | flat
            'value' => (float) $d['value'],
            'maxDiscount' => (float) ($d['maxDiscount'] ?? 0),
            'expiresAt' => new UTCDateTime((time() + 86400 * ($d['days'] ?? 30)) * 1000),
            'active' => true,
        ];
        self::col()->insertOne($doc);
        return $doc;
    }
    public static function findActive(string $code) {
        return self::col()->findOne([
            'code' => strtoupper($code),
            'active' => true,
            'expiresAt' => ['$gt' => new UTCDateTime()],
        ]);
    }
    public static function all() {
        return self::col()->find([], ['sort' => ['_id' => -1]])->toArray();
    }
}
