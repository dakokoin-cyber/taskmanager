<?php

/**
 * Хранилище данных на основе JSON-файла
 */

declare(strict_types=1);

class Storage
{
    private string $filePath;

    public function __construct()
    {
        $this->filePath = DATA_FILE;
        $this->ensureFileExists();
    }

    /**
     * Прочитать все задачи из файла
     */
    public function readAll(): array
    {
        $content = file_get_contents($this->filePath);

        if ($content === false || trim($content) === '') {
            return [];
        }

        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            // Повреждённый файл — возвращаем пустой массив
            return [];
        }

        return is_array($data) ? $data : [];
    }

    /**
     * Сохранить все задачи в файл
     */
    public function writeAll(array $tasks): bool
    {
        $json = json_encode(
            array_values($tasks),      // переиндексируем массив
            JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
        );

        if ($json === false) {
            return false;
        }

        // Атомарная запись через временный файл
        $tmpFile = $this->filePath . '.tmp';
        if (file_put_contents($tmpFile, $json, LOCK_EX) === false) {
            return false;
        }

        return rename($tmpFile, $this->filePath);
    }

    /**
     * Найти задачу по ID
     */
    public function findById(string $id): ?array
    {
        $tasks = $this->readAll();

        foreach ($tasks as $task) {
            if ($task['id'] === $id) {
                return $task;
            }
        }

        return null;
    }

    /**
     * Добавить новую задачу
     */
    public function insert(array $task): bool
    {
        $tasks   = $this->readAll();
        $tasks[] = $task;
        return $this->writeAll($tasks);
    }

    /**
     * Обновить задачу по ID
     */
    public function update(string $id, array $updated): bool
    {
        $tasks = $this->readAll();
        $found = false;

        foreach ($tasks as &$task) {
            if ($task['id'] === $id) {
                $task  = $updated;
                $found = true;
                break;
            }
        }
        unset($task);

        if (!$found) {
            return false;
        }

        return $this->writeAll($tasks);
    }

    /**
     * Удалить задачу по ID
     */
    public function delete(string $id): bool
    {
        $tasks    = $this->readAll();
        $filtered = array_filter($tasks, fn($t) => $t['id'] !== $id);

        if (count($filtered) === count($tasks)) {
            // Ничего не удалено
            return false;
        }

        return $this->writeAll($filtered);
    }

    /**
     * Генерация уникального ID (UUID v4-like)
     */
    public static function generateId(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }

    /**
     * Создать файл данных если не существует
     */
    private function ensureFileExists(): void
    {
        $dir = dirname($this->filePath);

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if (!file_exists($this->filePath)) {
            file_put_contents($this->filePath, '[]');
        }
    }
}
