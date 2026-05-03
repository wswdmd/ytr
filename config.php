<?php

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';

require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Session.php';
require_once __DIR__ . '/core/CSRF.php';
require_once __DIR__ . '/core/Validator.php';

Session::init();

function h(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function back(): void
{
    redirect($_SERVER['HTTP_REFERER'] ?? 'index.php');
}

function is_logged_in(): bool
{
    return Session::isLoggedIn();
}

function is_admin(): bool
{
    return Session::isAdmin();
}

function get_flash(): ?array
{
    return Session::getFlash();
}

function set_flash(string $type, string $message): void
{
    Session::setFlash($type, $message);
}

function flash(string $message, string $type = 'success'): void
{
    set_flash($type, $message);
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('请先登录', 'error');
        redirect('login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        flash('无权限访问', 'error');
        redirect('index.php');
    }
}

function get_pdo(): PDO
{
    return Database::getInstance();
}
