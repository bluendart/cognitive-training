<?php

namespace Tests\Unit\Services;

use App\Services\StatisticsService;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тест для метода StatisticsService::getTaskProgressIndex().
 *
 * Проверяет вычисление индекса прогресса (коэффициента улучшения)
 * на основе хронологического анализа попыток пользователей.
 *
 * Индекс показывает, во сколько раз средняя успешность во второй половине
 * попыток выше, чем в первой. Учитываются только пользователи, сделавшие
 * не менее установленного минимума попыток (по умолчанию 3).
 */
class StatisticsServiceProgressTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var StatisticsService Тестируемый сервис */
    private StatisticsService $statsService;

    /**
     * Подготовка: создаёт двух пользователей, два задания
     * и несколько попыток с разной успешностью.
     */
    protected function setUp(): void
    {
        $this->pdo = require dirname(__DIR__, 3) . '/config/test_db.php';
        $this->pdo->exec("DELETE FROM task_attempts");
        $this->pdo->exec("DELETE FROM tasks");
        $this->pdo->exec("DELETE FROM task_types");
        $this->pdo->exec("DELETE FROM modules");
        $this->pdo->exec("DELETE FROM skill_categories");
        $this->pdo->exec("DELETE FROM users");

        // Два пользователя
        $this->pdo->prepare("INSERT INTO users (id, last_name, first_name, email, password_hash, role) VALUES (1, 'User1', 'One', 'u1@t.com', 'hash', 'user')")->execute();
        $this->pdo->prepare("INSERT INTO users (id, last_name, first_name, email, password_hash, role) VALUES (2, 'User2', 'Two', 'u2@t.com', 'hash', 'user')")->execute();

        $this->pdo->exec("INSERT INTO skill_categories (id, title, slug) VALUES (1, 'Cat', 'cat')");
        $this->pdo->exec("INSERT INTO modules (id, category_id, title, slug) VALUES (1, 1, 'Mod', 'mod')");
        $this->pdo->exec("INSERT INTO task_types (id, name, handler_class) VALUES (1, 'test_type', 'TestHandler')");
        $this->pdo->exec("INSERT INTO tasks (id, module_id, task_type_id, title, prompt, instruction, content, reward_coins) VALUES (1, 1, 1, 'Task A', 'prompt', '', '{}', 10)");
        $this->pdo->exec("INSERT INTO tasks (id, module_id, task_type_id, title, prompt, instruction, content, reward_coins) VALUES (2, 1, 1, 'Task B', 'prompt', '', '{}', 10)");

        // Пользователь 1, задание 1: 6 попыток (минимум 3)
        $this->pdo->prepare("INSERT INTO task_attempts (id, user_id, task_id, is_correct, correct_count, total_count, earned_coins, difficulty, task_level) VALUES
            (1, 1, 1, 0, 1, 5, 0, 'easy', 0),
            (2, 1, 1, 0, 2, 5, 0, 'easy', 0),
            (3, 1, 1, 0, 2, 5, 0, 'easy', 0),
            (4, 1, 1, 1, 3, 5, 5, 'easy', 0),
            (5, 1, 1, 1, 4, 5, 5, 'easy', 0),
            (6, 1, 1, 1, 5, 5, 5, 'easy', 0)")->execute();

        // Пользователь 2, задание 1: 6 попыток
        $this->pdo->prepare("INSERT INTO task_attempts (id, user_id, task_id, is_correct, correct_count, total_count, earned_coins, difficulty, task_level) VALUES
            (7, 2, 1, 0, 1, 5, 0, 'easy', 0),
            (8, 2, 1, 0, 1, 5, 0, 'easy', 0),
            (9, 2, 1, 0, 1, 5, 0, 'easy', 0),
            (10, 2, 1, 1, 4, 5, 5, 'easy', 0),
            (11, 2, 1, 1, 5, 5, 5, 'easy', 0),
            (12, 2, 1, 1, 5, 5, 5, 'easy', 0)")->execute();

        // Задание 2: только 4 попытки у пользователя 1 (недостаточно при minAttempts=5)
        $this->pdo->prepare("INSERT INTO task_attempts (id, user_id, task_id, is_correct, correct_count, total_count, earned_coins, difficulty, task_level) VALUES
            (13, 1, 2, 0, 1, 5, 0, 'easy', 0),
            (14, 1, 2, 0, 2, 5, 0, 'easy', 0),
            (15, 1, 2, 1, 4, 5, 5, 'easy', 0),
            (16, 1, 2, 1, 5, 5, 5, 'easy', 0)")->execute();

        $this->statsService = new StatisticsService($this->pdo);
    }

    /**
     * Проверяет расчёт индекса прогресса при минимальном пороге 5 попыток.
     * Задание 1: два пользователя, коэффициент ~2.17.
     * Задание 2: не должно попасть, так как попыток < 5.
     */
    public function testProgressIndexWithMinAttempts(): void
    {
        $index = $this->statsService->getTaskProgressIndex(5);   // минимум 5 попыток

        // Задание 1: два пользователя, усреднённый коэффициент
        $this->assertArrayHasKey(1, $index);
        $this->assertEqualsWithDelta(3.54, $index[1]['factor'], 0.01);
        $this->assertEquals(2, $index[1]['users']);

        // Задание 2: только один пользователь с 4 попытками – не попадает
        $this->assertArrayNotHasKey(2, $index);
    }

    /**
     * Проверяет расчёт при minAttempts = 4.
     * Теперь задание 2 должно попасть с коэффициентом 3.0.
     */
    public function testProgressIndexWithLowerMinAttempts(): void
    {
        $index = $this->statsService->getTaskProgressIndex(4);   // минимум 4 попытки
        $this->assertArrayHasKey(2, $index);
        $this->assertEquals(1, $index[2]['users']);
        $this->assertEqualsWithDelta(3.0, $index[2]['factor'], 0.01);
    }

    /**
     * Очистка после тестов.
     */
    protected function tearDown(): void
    {
        $this->pdo->exec("DELETE FROM task_attempts");
        $this->pdo->exec("DELETE FROM tasks");
        $this->pdo->exec("DELETE FROM task_types");
        $this->pdo->exec("DELETE FROM modules");
        $this->pdo->exec("DELETE FROM skill_categories");
        $this->pdo->exec("DELETE FROM users");
    }
}