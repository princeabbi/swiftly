<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/config.php';

use Firebase\JWT\JWT as FbJWT;
use Firebase\JWT\Key;

class JWT {
    public static function encode(array $payload): string {
        $payload['iat'] = time();
        $payload['exp'] = time() + JWT_TTL;
        return FbJWT::encode($payload, JWT_SECRET, 'HS256');
    }
    public static function decode(string $token): ?array {
        try {
            $decoded = FbJWT::decode($token, new Key(JWT_SECRET, 'HS256'));
            return (array) $decoded;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
