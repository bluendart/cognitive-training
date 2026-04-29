<?php

namespace Tests\Unit\Services;

use App\Services\ReviewService;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit-тесты сервиса ReviewService (отзывы о заданиях).
 *
 * Проверяют:
 * - возможность оставить первый отзыв (canUserReview),
 * - сохранение отзыва и построение дерева (saveReview + getReviewTree),
 * - ответы администратора на отзывы (parent_id).
 *
 * Эти тесты гарантируют, что ограничение «один корневой отзыв на пользователя»
 * и система вложенных ответов работают правильно.
 */
class ReviewServiceTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var ReviewService Тестируемый сервис */
    private ReviewService $service;

    /** @var int ID тестового пользователя */
    private int $userId = 1;

    /** @var int ID тестового задания */
    private int $taskId = 1;

    /**
     * Подготовка: очистка всех связанных таблиц, создание минимального
     * окружения (пользователь, категория, модуль, тип, задание).
     */
    protected function setUp(): void
    {
        $this->pdo = require __DIR__ . '/../../../config/test_db.php';

        // Очистка в правильном порядке (из-за внешних ключей)
        $this->pdo->exec("DELETE FROM task_reviews");
        $this->pdo->exec("DELETE FROM task_attempts");
        $this->pdo->exec("DELETE FROM tasks");
        $this->pdo->exec("DELETE FROM task_types");
        $this->pdo->exec("DELETE FROM modules");
        $this->pdo->exec("DELETE FROM skill_categories");
        $this->pdo->exec("DELETE FROM users");

        // Создаём необходимые записи
        $this->pdo->prepare(
            "INSERT INTO users (id, last_name, first_name, email, password_hash, role)
             VALUES (1, 'User', 'Test', 'u@t.com', 'h', 'user')"
        )->execute();
        $this->pdo->exec("INSERT INTO skill_categories (id, title, slug) VALUES (1, 'C1', 'c1')");
        $this->pdo->exec("INSERT INTO modules (id, category_id, title, slug) VALUES (1, 1, 'M1', 'm1')");
        $this->pdo->exec("INSERT INTO task_types (id, name, handler_class) VALUES (1, 't1', 'H1')");
        $this->pdo->exec(
            "INSERT INTO tasks (id, module_id, task_type_id, title, prompt, instruction, content, reward_coins)
             VALUES (1, 1, 1, 'Task', 'p', '', '{}', 10)"
        );

        $this->service = new ReviewService($this->pdo);
    }

    /**
     * Изначально пользователь может оставить отзыв.
     */
    public function testCanUserReviewInitiallyTrue(): void
    {
        $this->assertTrue($this->service->canUserReview($this->userId, $this->taskId));
    }

    /**
     * После сохранения отзыва повторный отзыв запрещён,
     * а дерево отзывов содержит одну запись.
     */
    public function testSaveReviewAndTree(): void
    {
        $this->service->saveReview($this->userId, $this->taskId, null, 5, 'Отличное задание!');
        $this->assertFalse($this->service->canUserReview($this->userId, $this->taskId));

        $tree = $this->service->getReviewTree($this->taskId);
        $this->assertCount(1, $tree);
    }

    /**
     * Администратор может оставить ответ на существующий отзыв,
     * и этот ответ появляется в дереве под родительской записью.
     */
    public function testAdminReply(): void
    {
        // Добавляем администратора
        $this->pdo->prepare(
            "INSERT INTO users (id, last_name, first_name, email, password_hash, role)
             VALUES (2, 'Admin', 'A', 'a@t.com', 'h', 'admin')"
        )->execute();

        $rootId = $this->service->saveReview(1, 1, null, 4, 'Нормально');
        $this->service->saveReview(2, 1, $rootId, null, 'Спасибо за отзыв!');

        $tree = $this->service->getReviewTree($this->taskId);
        $this->assertCount(1, $tree);                       // один корневой
        $this->assertNotEmpty($tree[$rootId]['replies']);   // есть ответ
    }

    /**
     * Очистка после каждого теста.
     */
    protected function tearDown(): void
    {
        $this->pdo->exec("DELETE FROM task_reviews");
        $this->pdo->exec("DELETE FROM task_attempts");
        $this->pdo->exec("DELETE FROM tasks");
        $this->pdo->exec("DELETE FROM task_types");
        $this->pdo->exec("DELETE FROM modules");
        $this->pdo->exec("DELETE FROM skill_categories");
        $this->pdo->exec("DELETE FROM users");
    }
}