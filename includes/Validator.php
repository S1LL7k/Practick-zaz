<?php
class Validator {
    public static function login(string $v): bool {
        return (bool)preg_match('/^[A-Za-z0-9]{6,}$/', $v);
    }
    public static function password(string $v): bool {
        return strlen($v) >= 8;
    }
    public static function fullName(string $v): bool {
        return (bool)preg_match('/^[А-Яа-яЁё\s\-]+$/u', $v) && mb_strlen(trim($v)) >= 3;
    }
    public static function phone(string $v): bool {
        return (bool)preg_match('/^\+7\(\d{3}\)\d{3}-\d{2}-\d{2}$/', $v);
    }
    public static function email(string $v): bool {
        return filter_var($v, FILTER_VALIDATE_EMAIL) !== false;
    }
}