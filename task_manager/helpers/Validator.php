<?php

/**
 * Валидатор входных данных
 */

declare(strict_types=1);

class Validator
{
    private array $errors = [];

    /**
     * Проверка обязательного поля
     */
    public function required(mixed $value, string $field): static
    {
        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
            $this->errors[$field][] = "Поле «{$field}» обязательно";
        }
        return $this;
    }

    /**
     * Проверка строки
     */
    public function string(mixed $value, string $field): static
    {
        if ($value !== null && !is_string($value)) {
            $this->errors[$field][] = "Поле «{$field}» должно быть строкой";
        }
        return $this;
    }

    /**
     * Максимальная длина строки
     */
    public function maxLength(mixed $value, string $field, int $max): static
    {
        if (is_string($value) && mb_strlen($value) > $max) {
            $this->errors[$field][] = "Поле «{$field}» не должно превышать {$max} символов";
        }
        return $this;
    }

    /**
     * Проверка на допустимые значения (enum)
     */
    public function in(mixed $value, string $field, array $allowed): static
    {
        if ($value !== null && !in_array($value, $allowed, true)) {
            $list = implode(', ', $allowed);
            $this->errors[$field][] = "Поле «{$field}» должно быть одним из: {$list}";
        }
        return $this;
    }

    /**
     * Проверка формата даты (Y-m-d)
     */
    public function date(mixed $value, string $field): static
    {
        if ($value !== null) {
            $d = DateTime::createFromFormat('Y-m-d', (string)$value);
            if (!$d || $d->format('Y-m-d') !== $value) {
                $this->errors[$field][] = "Поле «{$field}» должно быть датой в формате YYYY-MM-DD";
            }
        }
        return $this;
    }

    /**
     * Проверить наличие ошибок
     */
    public function fails(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Получить ошибки
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Статический фабричный метод
     */
    public static function make(): static
    {
        return new static();
    }
}
