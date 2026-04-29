<?php

namespace App\TaskHandlers;

use PDO;

/**
 * Реестр обработчиков заданий.
 *
 * Хранит все доступные типы заданий (по одному экземпляру обработчика на тип)
 * и позволяет получать нужный обработчик по его строковому имени.
 *
 * Используется контроллерами выполнения заданий и административной панелью.
 */
class TaskHandlerRegistry
{
    /**
     * Зарегистрированные обработчики.
     *
     * Ключ — строковый идентификатор типа (например, 'memory_palace'),
     * значение — экземпляр конкретного обработчика.
     *
     * @var array<string, AbstractTaskHandler>
     */
    private array $handlers = [];

    /**
     * Зарегистрировать один обработчик.
     *
     * @param AbstractTaskHandler $handler Экземпляр обработчика
     */
    public function register(AbstractTaskHandler $handler): void
    {
        $this->handlers[$handler->getTypeName()] = $handler;
    }

    /**
     * Получить обработчик по имени типа задания.
     *
     * @param string $typeName Строковый идентификатор типа (из таблицы task_types)
     * @return AbstractTaskHandler|null Обработчик или null, если тип не найден
     */
    public function getHandler(string $typeName): ?AbstractTaskHandler
    {
        return $this->handlers[$typeName] ?? null;
    }

    /**
     * Вернуть все зарегистрированные обработчики.
     *
     * Используется в админке для построения выпадающего списка типов заданий.
     *
     * @return array<string, AbstractTaskHandler>
     */
    public function getAllHandlers(): array
    {
        return $this->handlers;
    }

    /**
     * Зарегистрировать сразу все обработчики, известные в системе.
     *
     * Вызывается при старте контроллера (tasks, hint_ajax, admin).
     * Создаёт экземпляры всех конкретных классов и помещает их в реестр.
     *
     * @param PDO $pdo Подключение к БД (передаётся каждому обработчику)
     */
    public function registerAllHandlers(PDO $pdo): void
    {
        $this->register(new \App\TaskHandlers\Memory\MemoryPalaceHandler($pdo));
        $this->register(new \App\TaskHandlers\Memory\PairedAssociationsHandler($pdo));
        $this->register(new \App\TaskHandlers\Memory\StoryMethodHandler($pdo));
        $this->register(new \App\TaskHandlers\Memory\AbstractionsHandler($pdo));
        $this->register(new \App\TaskHandlers\Memory\PoemMemorizationHandler($pdo));
        $this->register(new \App\TaskHandlers\Attention\SchulteTableHandler($pdo));
        $this->register(new \App\TaskHandlers\Attention\SpotDifferenceHandler($pdo));
        $this->register(new \App\TaskHandlers\Attention\StroopTestHandler($pdo));
        $this->register(new \App\TaskHandlers\Thinking\NumberSequenceHandler($pdo));
        $this->register(new \App\TaskHandlers\Thinking\AnalogiesHandler($pdo));
        $this->register(new \App\TaskHandlers\Thinking\LogicTaskHandler($pdo));
    }
}