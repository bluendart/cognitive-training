<?php

namespace App\Services;

use App\Models\Review;
use PDO;

/**
 * Сервис для работы с отзывами о заданиях.
 *
 * Предоставляет методы для получения дерева отзывов,
 * проверки возможности оставить отзыв, сохранения нового отзыва
 * и получения родительского отзыва для ответа администратора.
 */
class ReviewService
{
    /** @var Review Модель для операций с таблицей task_reviews */
    private Review $review;

    /** @var PDO Активное соединение с БД */
    private PDO $pdo;

    /**
     * @param PDO $pdo Подключение к базе данных
     */
    public function __construct(PDO $pdo)
    {
        $this->pdo    = $pdo;
        $this->review = new Review($pdo);
    }

    /**
     * Получить дерево отзывов для отображения на странице задания.
     *
     * @param int $taskId ID задания
     * @return array Дерево отзывов (корневые элементы с ключом 'replies')
     */
    public function getReviewTree(int $taskId): array
    {
        $reviews = $this->review->getApprovedByTask($taskId);
        return $this->review->buildTree($reviews);
    }

    /**
     * Проверить, может ли пользователь оставить корневой отзыв.
     *
     * @param int $userId ID пользователя
     * @param int $taskId ID задания
     * @return bool true, если пользователь ещё не оставлял отзыв
     */
    public function canUserReview(int $userId, int $taskId): bool
    {
        return !$this->review->hasUserReviewed($userId, $taskId);
    }

    /**
     * Сохранить новый отзыв (или ответ администратора).
     *
     * @param int      $userId   ID автора
     * @param int      $taskId   ID задания
     * @param int|null $parentId ID родительского отзыва (null для корневого)
     * @param int|null $rating   Оценка от 1 до 5 (может отсутствовать)
     * @param string   $text     Текст отзыва
     * @return int ID созданного отзыва
     */
    public function saveReview(int $userId, int $taskId, ?int $parentId, ?int $rating, string $text): int
    {
        return $this->review->create([
            'user_id'     => $userId,
            'task_id'     => $taskId,
            'parent_id'   => $parentId,
            'rating'      => $rating,
            'review_text' => $text,
        ]);
    }

    /**
     * Получить информацию о родительском отзыве для отображения формы ответа.
     *
     * @param int $parentId ID родительского отзыва
     * @return array|null Данные отзыва с полями nickname и email, или null
     */
    public function getParentReview(int $parentId): ?array
    {
        return $this->review->findById($parentId);
    }
}