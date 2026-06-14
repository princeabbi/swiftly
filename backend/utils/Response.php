<?php
class Response {
    public static function json($data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_SLASHES);
        exit;
    }
    public static function ok($data = [], string $msg = 'ok'): void {
        self::json(['success' => true, 'message' => $msg, 'data' => $data]);
    }
    public static function error(string $msg, int $status = 400, $details = null): void {
        self::json(['success' => false, 'message' => $msg, 'details' => $details], $status);
    }
}
