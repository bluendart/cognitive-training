<?php

namespace App\Core;

use PDO;
use Closure;
use RuntimeException;

/**
 * Простой DI-контейнер (Dependency Injection).
 *
 * Позволяет централизованно регистрировать фабрики объектов
 * (замыкания, создающие экземпляры) и получать готовые экземпляры
 * по строковым идентификаторам.
 *
 * Все зарегистрированные объекты по умолчанию являются "одиночками" (singleton) —
 * создаются один раз и затем возвращаются при повторных вызовах get().
 *
 * Используется для внедрения зависимостей в контроллерах и сервисах
 * без жёсткой привязки к конкретным классам.
 */
class Container
{
    /**
     * Зарегистрированные фабрики.
     *
     * Ключ – строковый идентификатор (например, 'pdo', 'userModel').
     * Значение – замыкание, которое принимает этот же контейнер и возвращает объект.
     *
     * @var array<string, Closure>
     */
    private array $factories = [];

    /**
     * Уже созданные экземпляры (кэш одиночек).
     *
     * @var array<string, object>
     */
    private array $instances = [];

    /**
     * Зарегистрировать фабрику объекта.
     *
     * @param string  $id      Уникальный идентификатор (например, 'pdo', 'authService').
     * @param Closure $factory Функция, принимающая этот контейнер и возвращающая объект.
     */
    public function set(string $id, Closure $factory): void
    {
        $this->factories[$id] = $factory;
    }

    /**
     * Получить экземпляр по идентификатору.
     *
     * Если объект ещё не создан, вызывает фабрику и кэширует результат.
     * При повторном вызове возвращает тот же экземпляр (singleton).
     *
     * @param string $id Идентификатор объекта.
     * @return mixed Готовый экземпляр.
     * @throws RuntimeException Если фабрика для указанного id не зарегистрирована.
     */
    public function get(string $id): mixed
    {
        // Если объект уже создан, сразу возвращаем кэшированный экземпляр
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        // Фабрика не найдена — ошибка конфигурации
        if (!isset($this->factories[$id])) {
            throw new RuntimeException("Не найдена фабрика для '$id'");
        }

        // Создаём объект, передавая контейнер как аргумент фабрике
        $instance = ($this->factories[$id])($this);

        // Сохраняем в кэш и возвращаем
        $this->instances[$id] = $instance;

        return $instance;
    }

    /**
     * Проверить, зарегистрирована ли фабрика для указанного идентификатора.
     *
     * @param string $id Идентификатор.
     * @return bool true, если фабрика существует.
     */
    public function has(string $id): bool
    {
        return isset($this->factories[$id]);
    }
}