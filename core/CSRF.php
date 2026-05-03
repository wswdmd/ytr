<?php

class CSRF
{
    public static function generateToken(): string
    {
        return Session::setCsrfToken();
    }

    public static function getToken(): string
    {
        return Session::getCsrfToken();
    }

    public static function validateToken(?string $token): bool
    {
        return Session::validateCsrfToken($token);
    }

    public static function regeneratToken(): string
    {
        return Session::regenerateCsrfToken();
    }

    public static function getFieldName(): string
    {
        return CSRF_TOKEN_NAME;
    }

    public static function getField(): string
    {
        return '<input type="hidden" name="' . self::getFieldName() . '" value="' . self::getToken() . '">';
    }

    public static function validateRequest(): bool
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return true;
        }

        $token = $_POST[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        return self::validateToken($token);
    }

    public static function requireValid(): void
    {
        if (!self::validateRequest()) {
            http_response_code(403);
            if (Session::isLoggedIn()) {
                Session::setFlash('error', 'CSRF 验证失败，请重试');
                header('Location: ' . $_SERVER['HTTP_REFERER'] ?? 'index.php');
            } else {
                header('Location: login.php');
            }
            exit;
        }

        self::regeneratToken();
    }
}
