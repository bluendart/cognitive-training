<?php

namespace App\Models;

use PDO;

/**
 * Модель для работы с заданиями (административная часть).
 *
 * Предоставляет методы для CRUD‑операций над заданиями:
 * получение списка, создание, обновление и удаление.
 * Все методы используют подготовленные запросы.
 */
class AdminTask
{
    /** @var PDO Активное соединение с базой данных */
    private PDO $pdo;

    /**
     * @param PDO $pdo Подключение к БД (внедряется через DI‑контейнер)
     */
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Получить список заданий с присоединением названий модуля и типа.
     *
     * При передаче $moduleId (не null и > 0) применяется фильтр по модулю.
     *
     * @param int|null $moduleId ID модуля для фильтрации (null – все)
     * @return array Массив заданий (ассоциативные массивы)
     */
    public function getAll(?int $moduleId = null): array
    {
        $sql = "SELECT t.id, t.title, m.title AS module_title, tt.name AS task_type,
                       t.content, t.reward_coins, t.is_active
                FROM tasks t
                JOIN modules m ON t.module_id = m.id
                JOIN task_types tt ON t.task_type_id = tt.id
                WHERE 1";
        $params = [];
        if ($moduleId !== null && $moduleId > 0) {
            $sql .= " AND t.module_id = ?";
            $params[] = $moduleId;
        }
        $sql .= " ORDER BY m.sort_order, t.sort_order";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Получить одно задание по ID вместе с именем типа.
     * Используется в форме редактирования.
     *
     * @param int $id ID задания
     * @return array|null Массив с данными задания или null, если не найдено
     */
    public function getByIdWithType(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT t.*, tt.name as task_type_name
             FROM tasks t
             JOIN task_types tt ON t.task_type_id = tt.id
             WHERE t.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Создать новое задание.
     *
     * @param array $data Ассоциативный массив с ключами:
     *                    module_id, task_type_id, title, prompt, content,
     *                    reward_coins, is_active.
     * @return int ID созданного задания
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO tasks (module_id, task_type_id, title, prompt, instruction, content, reward_coins, sort_order, is_active)
             VALUES (:module_id, :task_type_id, :title, :prompt, '', :content, :reward_coins, 0, :is_active)"
        );
        $stmt->execute([
            ':module_id'    => $data['module_id'],
            ':task_type_id' => $data['task_type_id'],
            ':title'        => $data['title'],
            ':prompt'       => $data['prompt'],
            ':content'      => $data['content'],
            ':reward_coins' => (int) $data['reward_coins'],
            ':is_active'    => $data['is_active'] ? 1 : 0,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Обновить существующее задание.
     *
     * @param int   $id   ID задания
     * @param array $data Ассоциативный массив с обновляемыми полями
     */
    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE tasks SET module_id=:module_id, task_type_id=:task_type_id,
             title=:title, prompt=:prompt, content=:content, reward_coins=:reward_coins, is_active=:is_active
             WHERE id=:id"
        );
        $stmt->execute([
            ':id'           => $id,
            ':module_id'    => $data['module_id'],
            ':task_type_id' => $data['task_type_id'],
            ':title'        => $data['title'],
            ':prompt'       => $data['prompt'],
            ':content'      => $data['content'],
            ':reward_coins' => (int) $data['reward_coins'],
            ':is_active'    => $data['is_active'] ? 1 : 0,
        ]);
    }

    /**
     * Удалить задание по ID.
     *
     * @param int $id ID задания
     */
    public function delete(int $id): void
    {
        $this->pdo->prepare("DELETE FROM tasks WHERE id = ?")->execute([$id]);
    }
}