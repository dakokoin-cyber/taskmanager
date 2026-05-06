# 📋 Task Manager API

Backend REST API для управления задачами на чистом PHP без фреймворков.  
Хранение данных — JSON-файл. Идеально для изучения архитектуры REST API.

---

## 🚀 Запуск проекта

### Вариант 1: Встроенный PHP-сервер (для разработки)

```bash
cd task-manager
php -S localhost:8000 router.php
```

API доступно по адресу: `http://localhost:8000`

### Вариант 2: Apache / Nginx

Положите папку проекта в `htdocs` / `www`.  
`.htaccess` уже настроен для Apache.

Для Nginx добавьте в конфиг:
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

---

## 📁 Структура проекта

```
task-manager/
├── index.php              ← Точка входа, роутер
├── router.php             ← Роутер для php -S
├── .htaccess              ← Rewrite правила для Apache
│
├── config/
│   └── config.php         ← Константы и настройки
│
├── api/
│   └── TaskController.php ← Контроллер: вся бизнес-логика
│
├── helpers/
│   ├── Response.php       ← Формирование JSON-ответов
│   ├── Validator.php      ← Валидация входных данных
│   └── Storage.php        ← Чтение/запись JSON-файла
│
└── data/
    └── tasks.json         ← База данных (JSON-файл)
```

---

## 🗂️ Модель задачи (Task)

```json
{
  "id":          "a1b2c3d4-...",
  "title":       "Изучить REST API",
  "description": "Разобрать методы GET, POST, PUT, PATCH, DELETE",
  "status":      "in_progress",
  "priority":    "high",
  "due_date":    "2025-12-31",
  "tags":        ["учёба", "php"],
  "created_at":  "2025-01-15T10:00:00Z",
  "updated_at":  "2025-01-16T14:30:00Z"
}
```

### Допустимые значения

| Поле       | Значения                                     |
|------------|----------------------------------------------|
| `status`   | `pending`, `in_progress`, `done`, `cancelled`|
| `priority` | `low`, `medium`, `high`                      |
| `due_date` | Формат `YYYY-MM-DD` или `null`               |

---

## 📡 Эндпоинты API

| Метод    | URL            | Действие                    |
|----------|----------------|-----------------------------|
| `GET`    | `/tasks`       | Список задач (с фильтрами)  |
| `POST`   | `/tasks`       | Создать задачу              |
| `GET`    | `/tasks/{id}`  | Получить одну задачу        |
| `PUT`    | `/tasks/{id}`  | Полное обновление задачи    |
| `PATCH`  | `/tasks/{id}`  | Частичное обновление        |
| `DELETE` | `/tasks/{id}`  | Удалить задачу              |

---

## 🔍 Фильтры и параметры GET /tasks

```
GET /tasks?status=pending&priority=high&search=php&sort=created_at&order=desc&limit=10&offset=0
```

| Параметр    | Описание                                        | По умолчанию  |
|-------------|-------------------------------------------------|---------------|
| `status`    | Фильтр по статусу                               | —             |
| `priority`  | Фильтр по приоритету                            | —             |
| `search`    | Поиск в title и description                     | —             |
| `due_from`  | Дедлайн не раньше (YYYY-MM-DD)                  | —             |
| `due_to`    | Дедлайн не позже (YYYY-MM-DD)                   | —             |
| `sort`      | Поле сортировки                                 | `created_at`  |
| `order`     | `asc` или `desc`                                | `desc`        |
| `limit`     | Количество записей (макс. 100)                  | `20`          |
| `offset`    | Смещение (для пагинации)                        | `0`           |

---

## 📝 Примеры запросов

### Создать задачу
```bash
curl -X POST http://localhost:8000/tasks \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Изучить PHP",
    "description": "Пройти курс по backend-разработке",
    "priority": "high",
    "due_date": "2025-12-31",
    "tags": ["php", "учёба"]
  }'
```

### Получить все задачи
```bash
curl http://localhost:8000/tasks
```

### Фильтровать по статусу
```bash
curl "http://localhost:8000/tasks?status=pending&priority=high"
```

### Поиск по тексту
```bash
curl "http://localhost:8000/tasks?search=php"
```

### Получить одну задачу
```bash
curl http://localhost:8000/tasks/{id}
```

### Изменить только статус (PATCH)
```bash
curl -X PATCH http://localhost:8000/tasks/{id} \
  -H "Content-Type: application/json" \
  -d '{"status": "done"}'
```

### Полное обновление (PUT)
```bash
curl -X PUT http://localhost:8000/tasks/{id} \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Новый заголовок",
    "description": "Новое описание",
    "status": "in_progress",
    "priority": "medium",
    "due_date": null,
    "tags": []
  }'
```

### Удалить задачу
```bash
curl -X DELETE http://localhost:8000/tasks/{id}
```

---

## ✅ Формат ответов

### Успешный ответ
```json
{
  "success": true,
  "status": 200,
  "message": "OK",
  "data": { ... }
}
```

### Ответ со списком (GET /tasks)
```json
{
  "success": true,
  "status": 200,
  "message": "OK",
  "data": {
    "tasks": [ ... ],
    "pagination": {
      "total": 42,
      "limit": 20,
      "offset": 0,
      "count": 20
    }
  }
}
```

### Ошибка валидации
```json
{
  "success": false,
  "status": 422,
  "message": "Ошибка валидации",
  "errors": {
    "title": ["Поле «title» обязательно"]
  }
}
```

### Ошибка 404
```json
{
  "success": false,
  "status": 404,
  "message": "Задача с ID «...» не найдена"
}
```

---

## 🔒 Коды статусов HTTP

| Код | Ситуация                              |
|-----|---------------------------------------|
| 200 | Успешный запрос                       |
| 201 | Задача создана                        |
| 204 | Задача удалена (тело пустое)          |
| 400 | Некорректный JSON или пустое тело     |
| 404 | Задача не найдена                     |
| 405 | Метод не поддерживается               |
| 422 | Ошибка валидации данных               |
| 500 | Внутренняя ошибка сервера             |

---

## 🏗️ Архитектурные решения

| Решение              | Почему                                                  |
|----------------------|---------------------------------------------------------|
| JSON-файл как БД     | Нет зависимостей, легко читать, понять принцип хранения |
| Front Controller     | Один `index.php` — единая точка входа                   |
| Ручной роутер        | Понимание как работает роутинг изнутри                  |
| `match` expression   | Современный PHP 8+, читаемый код                        |
| Atomic write         | Запись через `.tmp` — защита от повреждения данных      |
| `declare(strict_types)` | Строгая типизация, меньше скрытых ошибок             |

---

## 💡 Идеи для расширения

- [ ] Аутентификация (JWT-токены или API-ключи)
- [ ] Вложенные подзадачи (subtasks)
- [ ] Комментарии к задачам
- [ ] Загрузка файлов/вложений
- [ ] Уведомления о дедлайне
- [ ] История изменений (changelog)
- [ ] Миграция с JSON на SQLite / MySQL
- [ ] Unit-тесты (PHPUnit)
