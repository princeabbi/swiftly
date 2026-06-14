<?php
require_once __DIR__ . '/../utils/JWT.php';
require_once __DIR__ . '/../utils/Response.php';

function authUser(): array {
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/Bearer\s+(.+)/i', $hdr, $m)) {
        Response::error('Missing token', 401);
    }
    $payload = JWT::decode($m[1]);
    if (!$payload) Response::error('Invalid token', 401);
    return $payload; // ['sub' => userId, 'role' => ..., 'email' => ...]
}

function requireRole(string $role): array {
    $u = authUser();
    if (($u['role'] ?? '') !== $role) Response::error('Forbidden', 403);
    return $u;
}
