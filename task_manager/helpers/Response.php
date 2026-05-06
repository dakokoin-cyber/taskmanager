<?php

/**
 * Хелпер для формирования JSON-ответов
 */

declare(strict_types=1);

class Response
{
    /**
     * Успешный ответ с данными
     */
    public static function success(mixed $data, int $status = 200, string $message = 'OK'): never
    {
        http_response_code($status);

        echo json_encode([
            'success' => true,
            'status'  => $status,
            'message' => $message,
            'data'    => $data,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        exit;
    }

    /**
     * Ответ с ошибкой
     */
    public static function error(string $message, int $status = 400, array $errors = []): never
    {
        http_response_code($status);

        $body = [
            'success' => false,
            'status'  => $status,
            'message' => $message,
        ];

        if (!empty($errors)) {
            $body['errors'] = $errors;
        }

        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        exit;
    }

    /**
     * Ответ 201 Created
     */
    public static function created(mixed $data, string $message = 'Resource created'): never
    {
        self::success($data, 201, $message);
    }

    /**
     * Ответ 204 No Content (для DELETE)
     */
    public static function noContent(): never
    {
        http_response_code(204);
        exit;
    }
}
