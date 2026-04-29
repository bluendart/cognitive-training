<?php

namespace App\Models;

use PDO;

/**
 * Модель для получения данных задания (публичная часть).
 *
 * Используется на странице выполнения задания и в AJAX‑контроллере подсказки.
 */
class Task
{
    /** @var PDO Активное соединение с базой данных */
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Получить задание вместе с именем типа и названием модуля.
     *
     * @param int $id ID задания
     * @return array|null Данные задания с ключами task_type_name и module_title, или null если не найдено
     */
    public function getTaskWithRelations(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*, tt.name as task_type_name, m.title as module_title
             FROM tasks t
             JOIN task_types tt ON t.task_type_id = tt.id
             JOIN modules m ON t.module_id = m.id
             WHERE t.id = ? AND t.is_active = 1'
        );
        $stmt->execute([$id]);
        $task = $stmt->fetch(PDO::FETCH_ASSOC);
        return $task ?: null;
    }
}