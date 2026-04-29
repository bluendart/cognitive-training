<?php

namespace Tests\Unit\Services;

use App\Services\StatisticsService;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тесты сервиса StatisticsService (базовая статистика).
 *
 * Проверяют корректность получения:
 * - персональной сводки пользователя (getPersonalStats),
 * - ранга по числу попыток (getUserRankByAttempts),
 * - общего числа пользователей (getTotalUsers),
 * - попыток, сгруппированных по дням (getAttemptsOverTime).
 *
 * Тесты работают с реальной тестовой БД, куда предварительно
 * добавляется несколько попыток.
 */
class StatisticsServiceTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var StatisticsService Тестируемый сервис */
    private StatisticsService $service;

    /** @var int ID тестового пользователя */
    private int $userId = 1;

    /**
     * Подготовка: очистка, создание пользователя, задания и двух попыток.
     */
    protected function setUp(): void
    {
        $this->pdo = require __DIR__ . '/../../../config/test_db.php';

        $this->pdo->exec("DELETE FROM task_attempts");
        $this->pdo->exec("DELETE FROM task_effectiveness");
        $this->pdo->exec("DELETE FROM tasks");
        $this->pdo->exec("DELETE FROM task_types");
        $this->pdo->exec("DELETE FROM modules");
        $this->pdo->exec("DELETE FROM skill_categories");
        $this->pdo->exec("DELETE FROM users");

        // Пользователь
        $this->pdo->prepare("INSERT INTO users (id, last_name, first_name, email, password_hash, role) VALUES (1, 'Test', 'User', 'test@test.com', 'hash', 'user')")->execute();

        // Зависимые записи
        $this->pdo->exec("INSERT INTO skill_categories (id, title, slug) VALUES (1, 'Cat', 'cat')");
        $this->pdo->exec("INSERT INTO modules (id, category_id, title, slug) VALUES (1, 1, 'Mod', 'mod')");
        $this->pdo->exec("INSERT INTO task_types (id, name, handler_class) VALUES (1, 'type1', 'H1')");
        $this->pdo->exec("INSERT INTO tasks (id, module_id, task_type_id, title, prompt, instruction, content, reward_coins) VALUES (1, 1, 1, 'Task1', 'p', '', '{}', 10)");

        // Две попытки: одна успешная, одна нет
        $this->pdo->prepare("INSERT INTO task_attempts (id, user_id, task_id, is_correct, correct_count, total_count, earned_coins, difficulty, task_level, completed_at)
            VALUES (1, 1, 1, 1, 5, 5, 10, 'easy', 0, NOW())")->execute();
        $this->pdo->prepare("INSERT INTO task_attempts (id, user_id, task_id, is_correct, correct_count, total_count, earned_coins, difficulty, task_level, completed_at)
            VALUES (2, 1, 1, 0, 2, 5, 0, 'medium', 0, NOW())")->execute();

        $this->service = new StatisticsService($this->pdo);
    }

    /**
     * Проверяет персональную сводку: число попыток, успешных, монет и процент успеха.
     */
    public function testGetPersonalStats(): void
    {
        $stats = $this->service->getPersonalStats($this->userId);
        $this->assertEquals(2, $stats['total_attempts']);
        $this->assertEquals(1, $stats['successful']);
        $this->assertEquals(10, $stats['total_coins']);
        $this->assertEquals(50.0, $stats['success_rate']);
    }

    /**
     * Когда в системе только один пользователь, его ранг должен быть 1.
     */
    public function testGetUserRankByAttempts(): void
    {
        $rank = $this->service->getUserRankByAttempts($this->userId);
        $this->assertEquals(1, $rank);
    }

    /**
     * Проверяет, что getTotalUsers возвращает 1.
     */
    public function testGetTotalUsers(): void
    {
        $this->assertEquals(1, $this->service->getTotalUsers());
    }

    /**
     * Проверяет группировку попыток по дням.
     * Обе попытки созданы с completed_at = NOW(), поэтому они попадают в сегодняшний день.
     */
    public function testGetAttemptsOverTimeDaily(): void
    {
        $today = date('Y-m-d');
        $data = $this->service->getAttemptsOverTime($this->userId, 'daily', $today, $today . ' 23:59:59');
        $this->assertCount(1, $data);
        $this->assertEquals($today, $data[0]['period']);
        $this->assertEquals(2, $data[0]['count']);
    }

    /**
     * Очистка после тестов.
     */
    protected function tearDown(): void
    {
        $this->pdo->exec("DELETE FROM task_attempts");
        $this->pdo->exec("DELETE FROM task_effectiveness");
        $this->pdo->exec("DELETE FROM tasks");
        $this->pdo->exec("DELETE FROM task_types");
        $this->pdo->exec("DELETE FROM modules");
        $this->pdo->exec("DELETE FROM skill_categories");
        $this->pdo->exec("DELETE FROM users");
    }
}

