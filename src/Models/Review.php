<?php

namespace App\Models;

use PDO;

/**
 * Модель для работы с отзывами о заданиях.
 *
 * Предоставляет методы для получения, создания, модерации
 * и построения дерева отзывов с ответами администратора.
 */
class Review
{
    /** @var PDO Активное соединение с базой данных */
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Получить все утверждённые отзывы по заданию вместе с данными пользователя.
     *
     * Записи сортируются так, чтобы корневые отзывы шли первыми,
     * а ответы на них — сразу после родительского отзыва.
     *
     * @param int $taskId ID задания
     * @return array Массив отзывов с полями nickname и email
     */
    public function getApprovedByTask(int $taskId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT tr.*, u.nickname, u.email
             FROM task_reviews tr
             JOIN users u ON tr.user_id = u.id
             WHERE tr.task_id = ? AND tr.is_approved = 1
             ORDER BY tr.parent_id IS NULL DESC, tr.parent_id ASC, tr.created_at ASC"
        );
        $stmt->execute([$taskId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Проверить, оставлял ли пользователь корневой отзыв к заданию.
     *
     * @param int $userId ID пользователя
     * @param int $taskId ID задания
     * @return bool true, если корневой отзыв уже существует
     */
    public function hasUserReviewed(int $userId, int $taskId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT id FROM task_reviews WHERE user_id = ? AND task_id = ? AND parent_id IS NULL"
        );
        $stmt->execute([$userId, $taskId]);
        return (bool) $stmt->fetch();
    }

    /**
     * Создать новый отзыв (или ответ, если указан parent_id).
     *
     * @param array $data Ассоциативный массив с ключами:
     *                    user_id, task_id, parent_id (опционально),
     *                    rating (опционально), review_text.
     * @return int ID созданного отзыва
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO task_reviews (user_id, task_id, parent_id, rating, review_text, is_approved)
             VALUES (:user_id, :task_id, :parent_id, :rating, :review_text, 1)"
        );
        $stmt->execute([
            ':user_id'     => $data['user_id'],
            ':task_id'     => $data['task_id'],
            ':parent_id'   => $data['parent_id'] ?? null,
            ':rating'      => $data['rating'] ?? null,
            ':review_text' => $data['review_text'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Найти один отзыв по ID вместе с данными автора.
     *
     * @param int $id ID отзыва
     * @return array|null Данные отзыва или null, если не найден
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT tr.*, u.nickname, u.email
             FROM task_reviews tr
             JOIN users u ON tr.user_id = u.id
             WHERE tr.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Построить дерево отзывов: корневые записи получают ключ 'replies',
     * в который помещаются дочерние отзывы (ответы администратора).
     *
     * @param array $reviews Плоский массив отзывов (из getApprovedByTask)
     * @return array Ассоциативный массив, где ключи — ID корневых отзывов
     */
    public function buildTree(array $reviews): array
    {
        $tree = [];
        foreach ($reviews as $r) {
            if ($r['parent_id'] === null) {
                // Корневой отзыв
                $tree[$r['id']] = $r;
            } else {
                // Ответ — добавляем в массив replies родительского отзыва
                $tree[$r['parent_id']]['replies'][] = $r;
            }
        }
        return $tree;
    }

    /**
     * Получить все отзывы с именами пользователей и названиями заданий.
     * Используется в админке для модерации.
     *
     * @return array Массив отзывов
     */
    public function getAllWithUsersAndTasks(): array
    {
        return $this->pdo->query(
            "SELECT tr.*, u.nickname, u.email, t.title as task_title
             FROM task_reviews tr
             JOIN users u ON tr.user_id = u.id
             JOIN tasks t ON tr.task_id = t.id
             ORDER BY tr.created_at DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Переключить статус утверждения отзыва (показать/скрыть).
     *
     * @param int $id ID отзыва
     */
    public function toggleApproval(int $id): void
    {
        $this->pdo->prepare("UPDATE task_reviews SET is_approved = 1 - is_approved WHERE id = ?")->execute([$id]);
    }

    /**
     * Удалить отзыв по ID.
     *
     * @param int $id ID отзыва
     */
    public function delete(int $id): void
    {
        $this->pdo->prepare("DELETE FROM task_reviews WHERE id = ?")->execute([$id]);
    }
}