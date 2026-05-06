<?php

/**
 * TaskController — обработка всех операций с задачами
 */

declare(strict_types=1);

class TaskController
{
    private Storage $storage;

    public function __construct()
    {
        $this->storage = new Storage();
    }

    // =========================================================
    // GET /tasks
    // Параметры: ?status=pending&priority=high&search=текст
    //            &sort=created_at&order=desc&limit=10&offset=0
    // =========================================================
    public function index(): never
    {
        $tasks = $this->storage->readAll();

        // --- Фильтрация ---

        // По статусу
        if (!empty($_GET['status'])) {
            $status = $_GET['status'];
            $tasks  = array_filter($tasks, fn($t) => $t['status'] === $status);
        }

        // По приоритету
        if (!empty($_GET['priority'])) {
            $priority = $_GET['priority'];
            $tasks    = array_filter($tasks, fn($t) => $t['priority'] === $priority);
        }

        // Поиск по заголовку и описанию
        if (!empty($_GET['search'])) {
            $query = mb_strtolower(trim($_GET['search']));
            $tasks = array_filter($tasks, function ($t) use ($query) {
                return str_contains(mb_strtolower($t['title']), $query)
                    || str_contains(mb_strtolower($t['description'] ?? ''), $query);
            });
        }

        // По дате дедлайна (от / до)
        if (!empty($_GET['due_from'])) {
            $from  = $_GET['due_from'];
            $tasks = array_filter($tasks, fn($t) => !empty($t['due_date']) && $t['due_date'] >= $from);
        }

        if (!empty($_GET['due_to'])) {
            $to    = $_GET['due_to'];
            $tasks = array_filter($tasks, fn($t) => !empty($t['due_date']) && $t['due_date'] <= $to);
        }

        // --- Сортировка ---
        $sortField = $_GET['sort']  ?? 'created_at';
        $order     = $_GET['order'] ?? 'desc';

        $allowedSort = ['created_at', 'updated_at', 'title', 'priority', 'due_date', 'status'];
        if (!in_array($sortField, $allowedSort, true)) {
            $sortField = 'created_at';
        }

        $tasks = array_values($tasks);

        usort($tasks, function ($a, $b) use ($sortField, $order) {
            $valA = $a[$sortField] ?? '';
            $valB = $b[$sortField] ?? '';

            $cmp = strcmp((string)$valA, (string)$valB);
            return $order === 'asc' ? $cmp : -$cmp;
        });

        // --- Пагинация ---
        $total  = count($tasks);
        $limit  = max(1, min(100, (int)($_GET['limit']  ?? 20)));
        $offset = max(0, (int)($_GET['offset'] ?? 0));
        $paged  = array_slice($tasks, $offset, $limit);

        Response::success([
            'tasks'      => $paged,
            'pagination' => [
                'total'  => $total,
                'limit'  => $limit,
                'offset' => $offset,
                'count'  => count($paged),
            ],
        ]);
    }

    // =========================================================
    // POST /tasks
    // =========================================================
    public function store(): never
    {
        $body = $this->parseBody();

        // Валидация
        $v = Validator::make()
            ->required($body['title'] ?? null, 'title')
            ->string($body['title'] ?? null, 'title')
            ->maxLength($body['title'] ?? null, 'title', MAX_TITLE_LENGTH)
            ->string($body['description'] ?? null, 'description')
            ->maxLength($body['description'] ?? null, 'description', MAX_DESCRIPTION_LENGTH)
            ->in($body['priority'] ?? 'medium', 'priority', TASK_PRIORITIES)
            ->in($body['status'] ?? 'pending', 'status', TASK_STATUSES)
            ->date($body['due_date'] ?? null, 'due_date');

        if ($v->fails()) {
            Response::error('Ошибка валидации', 422, $v->errors());
        }

        $now  = (new DateTime())->format('Y-m-d\TH:i:s\Z');
        $task = [
            'id'          => Storage::generateId(),
            'title'       => trim($body['title']),
            'description' => isset($body['description']) ? trim($body['description']) : '',
            'status'      => $body['status']   ?? 'pending',
            'priority'    => $body['priority'] ?? 'medium',
            'due_date'    => $body['due_date'] ?? null,
            'tags'        => $this->sanitizeTags($body['tags'] ?? []),
            'created_at'  => $now,
            'updated_at'  => $now,
        ];

        if (!$this->storage->insert($task)) {
            Response::error('Не удалось сохранить задачу', 500);
        }

        Response::created($task, 'Задача создана');
    }

    // =========================================================
    // GET /tasks/{id}
    // =========================================================
    public function show(string $id): never
    {
        $task = $this->findOrFail($id);
        Response::success($task);
    }

    // =========================================================
    // PUT /tasks/{id} — полное обновление
    // =========================================================
    public function update(string $id): never
    {
        $task = $this->findOrFail($id);
        $body = $this->parseBody();

        $v = Validator::make()
            ->required($body['title'] ?? null, 'title')
            ->string($body['title'] ?? null, 'title')
            ->maxLength($body['title'] ?? null, 'title', MAX_TITLE_LENGTH)
            ->string($body['description'] ?? null, 'description')
            ->maxLength($body['description'] ?? null, 'description', MAX_DESCRIPTION_LENGTH)
            ->in($body['priority'] ?? null, 'priority', TASK_PRIORITIES)
            ->in($body['status'] ?? null, 'status', TASK_STATUSES)
            ->date($body['due_date'] ?? null, 'due_date');

        if ($v->fails()) {
            Response::error('Ошибка валидации', 422, $v->errors());
        }

        $updated = [
            'id'          => $task['id'],
            'title'       => trim($body['title']),
            'description' => isset($body['description']) ? trim($body['description']) : '',
            'status'      => $body['status']   ?? $task['status'],
            'priority'    => $body['priority'] ?? $task['priority'],
            'due_date'    => $body['due_date'] ?? null,
            'tags'        => $this->sanitizeTags($body['tags'] ?? []),
            'created_at'  => $task['created_at'],
            'updated_at'  => (new DateTime())->format('Y-m-d\TH:i:s\Z'),
        ];

        if (!$this->storage->update($id, $updated)) {
            Response::error('Не удалось обновить задачу', 500);
        }

        Response::success($updated, 200, 'Задача обновлена');
    }

    // =========================================================
    // PATCH /tasks/{id} — частичное обновление
    // =========================================================
    public function patch(string $id): never
    {
        $task = $this->findOrFail($id);
        $body = $this->parseBody();

        if (empty($body)) {
            Response::error('Тело запроса не может быть пустым', 400);
        }

        // Валидируем только переданные поля
        $v = Validator::make();

        if (array_key_exists('title', $body)) {
            $v->required($body['title'], 'title')
              ->string($body['title'], 'title')
              ->maxLength($body['title'], 'title', MAX_TITLE_LENGTH);
        }
        if (array_key_exists('description', $body)) {
            $v->string($body['description'], 'description')
              ->maxLength($body['description'], 'description', MAX_DESCRIPTION_LENGTH);
        }
        if (array_key_exists('status', $body)) {
            $v->in($body['status'], 'status', TASK_STATUSES);
        }
        if (array_key_exists('priority', $body)) {
            $v->in($body['priority'], 'priority', TASK_PRIORITIES);
        }
        if (array_key_exists('due_date', $body)) {
            $v->date($body['due_date'], 'due_date');
        }

        if ($v->fails()) {
            Response::error('Ошибка валидации', 422, $v->errors());
        }

        // Применяем только переданные поля
        $updated = $task;

        if (array_key_exists('title', $body))       $updated['title']       = trim($body['title']);
        if (array_key_exists('description', $body)) $updated['description'] = trim($body['description']);
        if (array_key_exists('status', $body))      $updated['status']      = $body['status'];
        if (array_key_exists('priority', $body))    $updated['priority']    = $body['priority'];
        if (array_key_exists('due_date', $body))    $updated['due_date']    = $body['due_date'];
        if (array_key_exists('tags', $body))        $updated['tags']        = $this->sanitizeTags($body['tags']);

        $updated['updated_at'] = (new DateTime())->format('Y-m-d\TH:i:s\Z');

        if (!$this->storage->update($id, $updated)) {
            Response::error('Не удалось обновить задачу', 500);
        }

        Response::success($updated, 200, 'Задача обновлена');
    }

    // =========================================================
    // DELETE /tasks/{id}
    // =========================================================
    public function destroy(string $id): never
    {
        $this->findOrFail($id);

        if (!$this->storage->delete($id)) {
            Response::error('Не удалось удалить задачу', 500);
        }

        Response::noContent();
    }

    // =========================================================
    // Вспомогательные методы
    // =========================================================

    /**
     * Найти задачу или вернуть 404
     */
    private function findOrFail(string $id): array
    {
        $task = $this->storage->findById($id);
        if ($task === null) {
            Response::error("Задача с ID «{$id}» не найдена", 404);
        }
        return $task;
    }

    /**
     * Разобрать тело запроса (JSON)
     */
    private function parseBody(): array
    {
        $raw = file_get_contents('php://input');

        if (empty($raw)) {
            return [];
        }

        $data = json_decode($raw, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Response::error('Некорректный JSON в теле запроса', 400);
        }

        return is_array($data) ? $data : [];
    }

    /**
     * Очистить массив тегов
     */
    private function sanitizeTags(mixed $tags): array
    {
        if (!is_array($tags)) {
            return [];
        }

        return array_values(
            array_unique(
                array_map(
                    fn($t) => mb_strtolower(trim((string)$t)),
                    $tags
                )
            )
        );
    }
}
