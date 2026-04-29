<?php

namespace Tests\Unit\Services;

use App\Services\TaskService;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тесты сервиса TaskService.
 *
 * Проверяют ключевые сценарии выполнения задания:
 * - установку сложности (setDifficulty),
 * - сохранение пользовательских слов (setCustomWords) и выброс исключения при нехватке,
 * - логирование каждой попытки (processAnswer → запись в activity_log),
 * - однократное начисление монет даже при повторных успешных прохождениях,
 * - сохранение времени выполнения (completion_time_seconds) для таймерных заданий.
 *
 * Для тестов используются моки обработчиков (AbstractTaskHandler),
 * что позволяет изолировать TaskService от конкретных типов заданий.
 */
class TaskServiceTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /**
     * Подготовка: очистка таблиц и создание минимального окружения
     * (пользователь, категория, модуль, тип задания, само задание).
     */
    protected function setUp(): void
    {
        $this->pdo = require dirname(__DIR__, 3) . '/config/test_db.php';
        $this->pdo->exec("DELETE FROM task_attempts");
        $this->pdo->exec("DELETE FROM user_task_settings");
        $this->pdo->exec("DELETE FROM tasks");
        $this->pdo->exec("DELETE FROM task_types");
        $this->pdo->exec("DELETE FROM modules");
        $this->pdo->exec("DELETE FROM skill_categories");
        $this->pdo->exec("DELETE FROM users");

        $this->pdo->prepare("INSERT INTO users (id, last_name, first_name, email, password_hash, role) VALUES (1, 'Test', 'User', 'u@t', 'h', 'user')")->execute();
        $this->pdo->exec("INSERT INTO skill_categories (id, title, slug) VALUES (1, 'c', 'c')");
        $this->pdo->exec("INSERT INTO modules (id, category_id, title, slug) VALUES (1, 1, 'm', 'm')");
        $this->pdo->exec("INSERT INTO task_types (id, name, handler_class) VALUES (1, 'test', 'H')");
        $this->pdo->exec("INSERT INTO tasks (id, module_id, task_type_id, title, prompt, instruction, content, reward_coins) VALUES (42, 1, 1, 't', 'p', '', '{\"max_level\":2}', 10)");
    }

    /**
     * Создаёт TaskService с моком обработчика.
     *
     * @param array|null $processAnswerReturn Данные, которые вернёт processAnswer мока.
     */
    private function createServiceWithMock(?array $processAnswerReturn = null): TaskService
    {
        $mock = $this->createMock(\App\TaskHandlers\AbstractTaskHandler::class);
        $mock->method('processAnswer')->willReturn(
            $processAnswerReturn ?? ['results' => [], 'correctCount' => 2, 'total' => 2]
        );
        $mock->method('getRequiredWordsCount')->willReturn(2);
        $mock->method('parseCustomItems')->willReturn(['a', 'b']);
        return new TaskService($this->pdo, $mock);
    }

    /**
     * Создаёт TaskService с анонимным обработчиком, реализующим реальный парсинг пользовательских слов.
     *
     * @param int $requiredWordsCount Требуемое количество слов
     */
    private function createServiceWithRealParsing(int $requiredWordsCount = 2): TaskService
    {
        $handler = new class($this->pdo, $requiredWordsCount) extends \App\TaskHandlers\AbstractTaskHandler {
            private int $required;
            public function __construct(PDO $pdo, int $required) {
                parent::__construct($pdo);
                $this->required = $required;
            }
            public function getTypeName(): string { return 'test'; }
            public function getDisplayName(): string { return 'test'; }
            public function getDescription(): string { return ''; }
            public function getEditorSchema(): array { return []; }
            public function validateAndNormalizeContent(array $r): array { return []; }
            public function renderPhase(array $t, string $p, array &$s): string { return ''; }
            public function processAnswer(array $t, array $u, array &$s): array {
                return ['results' => [], 'correctCount' => 0, 'total' => 0];
            }
            public function parseCustomItems(string $raw): array {
                return array_map('trim', explode(',', $raw));
            }
            public function getRequiredWordsCount(array $task, array $sessionData): int {
                return $this->required;
            }
        };
        return new TaskService($this->pdo, $handler);
    }

    // --------------- Тесты ---------------

    /**
     * Установка сложности должна записывать значение в сессию.
     */
    public function testSetDifficulty(): void
    {
        $service = $this->createServiceWithMock();
        $session = [];
        $service->setDifficulty('hard', 1, 42, $session);
        $this->assertEquals('hard', $session['difficulty']);
    }

    /**
     * При корректном количестве слов custom_words сохраняются в сессии.
     */
    public function testSetCustomWordsWithCorrectCount(): void
    {
        $service = $this->createServiceWithRealParsing(2);
        $session = [];
        $service->setCustomWords('one,two', ['id' => 1, 'content' => '{}'], $session);
        $this->assertArrayHasKey('custom_words', $session);
        $this->assertCount(2, $session['custom_words']);
    }

    /**
     * При несовпадении количества слов выбрасывается исключение.
     */
    public function testSetCustomWordsThrowsOnWrongCount(): void
    {
        $service = $this->createServiceWithRealParsing(2);
        $session = [];
        $this->expectException(\InvalidArgumentException::class);
        $service->setCustomWords('one,two,three', ['id' => 1, 'content' => '{}'], $session);
    }

    /**
     * Каждый вызов processAnswer пишет запись в лог активности.
     * Проверяется и первое, и повторное прохождение.
     */
    public function testProcessAnswerAlwaysLogsActivity(): void
    {
        $service = $this->createServiceWithMock(['results' => [], 'correctCount' => 2, 'total' => 2]);
        $userInput = ['answers' => ['a', 'b']];
        $task = ['id' => 42, 'content' => '{"max_level":2}'];
        $session = ['difficulty' => 'easy', 'current_level' => 0, 'started_at' => '2026-01-01 10:00:00'];

        $result = $service->processAnswer($userInput, $task, $session, 1);
        $this->assertStringContainsString('Поздравляем', $result['message']);

        $log = $this->pdo->query("SELECT * FROM user_activity_log WHERE activity_type = 'complete_task'")->fetch();
        $this->assertNotEmpty($log);

        // Второй вызов – с другим количеством правильных
        $service2 = $this->createServiceWithMock(['results' => [], 'correctCount' => 1, 'total' => 2]);
        $result2 = $service2->processAnswer($userInput, $task, $session, 1);
        $this->assertStringContainsString('уже получали награду', $result2['message']);

        $count = $this->pdo->query("SELECT COUNT(*) FROM user_activity_log WHERE activity_type = 'complete_task'")->fetchColumn();
        $this->assertEquals(2, $count);
    }

    /**
     * Монеты начисляются только за первое успешное прохождение уровня.
     */
    public function testProcessAnswerSavesEarnedCoinsOnlyOnce(): void
    {
        $service = $this->createServiceWithMock(['results' => [], 'correctCount' => 2, 'total' => 2]);
        $userInput = ['answers' => ['a', 'b']];
        $task = ['id' => 42, 'content' => '{"max_level":2}'];
        $session = ['difficulty' => 'medium', 'current_level' => 0, 'started_at' => '2026-01-01 10:00:00'];

        $result = $service->processAnswer($userInput, $task, $session, 1);
        $this->assertEquals(10, $result['earned']);

        $service2 = $this->createServiceWithMock(['results' => [], 'correctCount' => 2, 'total' => 2]);
        $result2 = $service2->processAnswer($userInput, $task, $session, 1);
        $this->assertEquals(0, $result2['earned']);
        $this->assertStringContainsString('уже получали награду', $result2['message']);
    }

    /**
     * Если в $userInput есть elapsed_time, оно сохраняется в completion_time_seconds.
     */
    public function testProcessAnswerSavesCompletionTime(): void
    {
        $service = $this->createServiceWithMock();
        $userInput = ['answers' => ['a', 'b'], 'elapsed_time' => '7.2'];
        $task = ['id' => 42, 'content' => '{"max_level":2}'];
        $session = ['difficulty' => 'easy', 'current_level' => 0, 'started_at' => '2026-01-01 10:00:00'];

        $service->processAnswer($userInput, $task, $session, 1);

        $stmt = $this->pdo->prepare("SELECT completion_time_seconds FROM task_attempts WHERE task_id = 42 AND user_id = 1");
        $stmt->execute();
        $time = $stmt->fetchColumn();
        $this->assertEquals(7, $time);
    }

    /**
     * Очистка после каждого теста.
     */
    protected function tearDown(): void
    {
        $this->pdo->exec("DELETE FROM task_attempts");
        $this->pdo->exec("DELETE FROM user_task_settings");
        $this->pdo->exec("DELETE FROM tasks");
        $this->pdo->exec("DELETE FROM task_types");
        $this->pdo->exec("DELETE FROM modules");
        $this->pdo->exec("DELETE FROM skill_categories");
        $this->pdo->exec("DELETE FROM users");
    }
}