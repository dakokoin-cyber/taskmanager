<?php

/**
 * Конфигурация проекта
 */

declare(strict_types=1);

// Базовый путь, если API запускается в подпапке (например /api)
// Оставьте пустым '', если index.php в корне домена
define('BASE_PATH', '');

// Путь к файлу хранилища данных
define('DATA_FILE', __DIR__ . '/../data/tasks.json');

// Допустимые статусы задач
define('TASK_STATUSES', ['pending', 'in_progress', 'done', 'cancelled']);

// Допустимые приоритеты
define('TASK_PRIORITIES', ['low', 'medium', 'high']);

// Максимальная длина полей
define('MAX_TITLE_LENGTH', 200);
define('MAX_DESCRIPTION_LENGTH', 2000);

// Временная зона
date_default_timezone_set('UTC');
