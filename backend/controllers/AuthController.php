<?php
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/DriverModel.php';
require_once __DIR__ . '/../models/WalletModel.php';
require_once __DIR__ . '/../utils/JWT.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';

class AuthController {
    public static function register(array $body): void {
        $body = Validator::sanitize($body);
        if ($err = Validator::required($body, ['name','email','password'])) Response::error($err, 422);
        if (!Validator::email($body['email'])) Response::error('Invalid email', 422);
        if (strlen($body['password']) < 6) Response::error('Password too short (min 6)', 422);
        if (UserModel::findByEmail($body['email'])) Response::error('Email already registered', 409);

        $user = UserModel::create($body);
        WalletModel::ensure((string)$user['_id']);
        if (($user['role'] ?? 'user') === 'driver') {
            DriverModel::createProfile((string)$user['_id'], $body);
        }
        $token = JWT::encode(['sub' => (string)$user['_id'], 'role' => $user['role'], 'email' => $user['email']]);
        Response::ok([
            'token' => $token,
            'user' => self::publicUser($user),
        ], 'Registered');
    }

    public static function login(array $body): void {
        $body = Validator::sanitize($body);
        if ($err = Validator::required($body, ['email','password'])) Response::error($err, 422);
        $user = UserModel::findByEmail($body['email']);
        if (!$user || !password_verify($body['password'], $user['passwordHash'])) {
            Response::error('Invalid credentials', 401);
        }
        if (($user['status'] ?? 'active') === 'blocked') Response::error('Account blocked', 403);

        $token = JWT::encode(['sub' => (string)$user['_id'], 'role' => $user['role'], 'email' => $user['email']]);
        Response::ok([
            'token' => $token,
            'user' => self::publicUser((array)$user),
        ], 'Welcome back');
    }

    public static function me(array $auth): void {
        $user = UserModel::findById($auth['sub']);
        if (!$user) Response::error('User not found', 404);
        Response::ok(['user' => self::publicUser((array)$user)]);
    }

    public static function forgot(array $body): void {
        // STUB: integrate Mailgun/SES here. We return a generic OK to avoid email enumeration.
        Response::ok([], 'If the email exists, a reset link was sent.');
    }

    public static function publicUser(array $u): array {
        return [
            'id' => (string)$u['_id'],
            'name' => $u['name'],
            'email' => $u['email'],
            'phone' => $u['phone'] ?? null,
            'role' => $u['role'],
            'avatar' => $u['avatar'] ?? null,
            'status' => $u['status'] ?? 'active',
        ];
    }
}
