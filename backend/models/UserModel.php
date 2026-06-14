<?php
require_once __DIR__ . '/../config/database.php';
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

class UserModel {
    public static function col() { return Database::collection('users'); }

    public static function create(array $d) {
        $doc = [
            'name' => $d['name'],
            'email' => strtolower($d['email']),
            'phone' => $d['phone'] ?? null,
            'passwordHash' => password_hash($d['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            'role' => $d['role'] ?? 'user',
            'avatar' => null,
            'emergencyContacts' => [],
            'savedAddresses' => [],
            'status' => 'active',
            'createdAt' => new UTCDateTime(),
            'updatedAt' => new UTCDateTime(),
        ];
        $r = self::col()->insertOne($doc);
        $doc['_id'] = $r->getInsertedId();
        return $doc;
    }

    public static function findByEmail(string $email) {
        return self::col()->findOne(['email' => strtolower($email)]);
    }
    public static function findById(string $id) {
        return self::col()->findOne(['_id' => new ObjectId($id)]);
    }
    public static function update(string $id, array $set) {
        $set['updatedAt'] = new UTCDateTime();
        self::col()->updateOne(['_id' => new ObjectId($id)], ['$set' => $set]);
    }
    public static function all(array $filter = [], int $limit = 100) {
        return self::col()->find($filter, ['limit' => $limit, 'sort' => ['createdAt' => -1]])->toArray();
    }
    public static function delete(string $id) {
        self::col()->deleteOne(['_id' => new ObjectId($id)]);
    }
}
