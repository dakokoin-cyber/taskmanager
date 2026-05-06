<?php

/**
 * Роутер для встроенного PHP-сервера
 * Запуск: php -S localhost:8000 router.php
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Если запрошен реальный файл — отдаём его
if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false;
}

// Всё остальное — в index.php
require_once __DIR__ . '/index.php';
