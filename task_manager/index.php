<?php

/**
 * Task Manager API
 * Entry Point / Front Controller
 */

declare(strict_types=1);

// Заголовки CORS и JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Preflight OPTIONS запрос
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Подключение зависимостей
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers/Response.php';
require_once __DIR__ . '/helpers/Validator.php';
require_once __DIR__ . '/helpers/Storage.php';
require_once __DIR__ . '/api/TaskController.php';

// Парсинг URI и метода
$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri    = rtrim($uri, '/');

// Убираем базовый путь, если проект в подпапке
$basePath = defined('BASE_PATH') ? BASE_PATH : '';
if ($basePath && str_starts_with($uri, $basePath)) {
    $uri = substr($uri, strlen($basePath));
}

// Роутер
$controller = new TaskController();

// Паттерн: /tasks или /tasks/{id}
if (preg_match('#^/tasks(/([a-zA-Z0-9_-]+))?$#', $uri, $matches)) {
    $id = $matches[2] ?? null;

    match (true) {
        // GET /tasks            — список задач (с фильтрами)
        $method === 'GET' && $id === null    => $controller->index(),

        // POST /tasks           — создание задачи
        $method === 'POST' && $id === null   => $controller->store(),

        // GET /tasks/{id}       — одна задача
        $method === 'GET' && $id !== null    => $controller->show($id),

        // PUT /tasks/{id}       — полное редактирование
        $method === 'PUT' && $id !== null    => $controller->update($id),

        // PATCH /tasks/{id}     — частичное обновление (статус и т.д.)
        $method === 'PATCH' && $id !== null  => $controller->patch($id),

        // DELETE /tasks/{id}    — удаление
        $method === 'DELETE' && $id !== null => $controller->destroy($id),

        default => Response::error('Method Not Allowed', 405),
    };
} else {
    Response::error('Endpoint not found. Use /tasks', 404);
}
