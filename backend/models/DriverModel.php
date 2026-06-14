<?php
require_once __DIR__ . '/../config/database.php';
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

class DriverModel {
    public static function col() { return Database::collection('drivers'); }

    public static function createProfile(string $userId, array $d) {
        $doc = [
            'userId' => new ObjectId($userId),
            'cnic' => $d['cnic'] ?? '',
            'licenseNo' => $d['licenseNo'] ?? '',
            'documents' => [],
            'approval' => 'pending',
            'online' => false,
            'rating' => 5.0,
            'totalRides' => 0,
            'totalEarnings' => 0,
            'currentLocation' => null,
            'createdAt' => new UTCDateTime(),
        ];
        self::col()->insertOne($doc);
        return $doc;
    }
    public static function findByUserId(string $userId) {
        return self::col()->findOne(['userId' => new ObjectId($userId)]);
    }
    public static function setOnline(string $userId, bool $online) {
        self::col()->updateOne(
            ['userId' => new ObjectId($userId)],
            ['$set' => ['online' => $online]]
        );
    }
    public static function updateApproval(string $id, string $status) {
        self::col()->updateOne(['_id' => new ObjectId($id)], ['$set' => ['approval' => $status]]);
    }
    public static function addEarnings(string $userId, float $amount) {
        self::col()->updateOne(
            ['userId' => new ObjectId($userId)],
            ['$inc' => ['totalEarnings' => $amount, 'totalRides' => 1]]
        );
    }
    public static function all(array $filter = []) {
        return self::col()->find($filter)->toArray();
    }
}
