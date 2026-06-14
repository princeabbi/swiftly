<?php
class Validator {
    public static function required(array $data, array $fields): ?string {
        foreach ($fields as $f) {
            if (!isset($data[$f]) || $data[$f] === '' || $data[$f] === null) {
                return "Missing field: $f";
            }
        }
        return null;
    }
    public static function email(string $e): bool {
        return (bool) filter_var($e, FILTER_VALIDATE_EMAIL);
    }
    public static function sanitize($v) {
        if (is_string($v)) return trim(strip_tags($v));
        if (is_array($v))  return array_map([self::class, 'sanitize'], $v);
        return $v;
    }
}
