<?php

namespace Tests\Unit\TaskHandlers\Thinking;

use App\TaskHandlers\Thinking\LogicTaskHandler;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тесты обработчика «Логические задачи» — генерация данных.
 *
 * Проверяют:
 * - количество задач в зависимости от сложности (1, 2, 3),
 * - наличие у каждой задачи ключей statement и answer,
 * - булевый тип поля answer.
 *
 * Тесты покрывают getStudyData и изолированы от рендеринга HTML.
 */
class LogicTaskHandlerTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var LogicTaskHandler Экземпляр обработчика */
    private LogicTaskHandler $handler;

    /** @var array Мок‑данные задания с банком из 4 задач */
    private array $task;

    /** @var array Сессионные данные */
    private array $sessionData;

    /**
     * Подготовка: создаётся задание с банком логических задач.
     */
    protected function setUp(): void
    {
        $this->pdo = require __DIR__ . '/../../../../config/test_db.php';
        $bank = [
            ['statement' => 'Все кошки — животные. Некоторые животные — собаки. Значит, некоторые кошки — собаки.', 'answer' => false],
            ['statement' => 'Если идёт дождь, то тротуар мокрый. Тротуар мокрый. Значит, идёт дождь.', 'answer' => false],
            ['statement' => 'Все люди смертны. Сократ — человек. Следовательно, Сократ смертен.', 'answer' => true],
            ['statement' => 'Если вода нагревается, она испаряется. Вода испарилась. Значит, её нагревали.', 'answer' => false],
        ];
        $this->task = [
            'id'           => 1,
            'title'        => 'Logic Test',
            'prompt'       => 'Определите истинность',
            'content'      => json_encode([
                'task_bank'        => $bank,
                'max_level'        => 2,
                'instruction_page2'=> ''
            ]),
            'reward_coins' => 10,
        ];
        $this->sessionData = ['difficulty' => 'easy', 'current_level' => 0];
        $this->handler     = new LogicTaskHandler($this->pdo);
    }

    /**
     * На лёгком уровне — ровно одна задача.
     */
    public function testEasyLevelHasOneTask(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(1, $data['tasks']);
    }

    /**
     * На среднем уровне — две задачи.
     */
    public function testMediumLevelHasTwoTasks(): void
    {
        $this->sessionData['difficulty'] = 'medium';
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(2, $data['tasks']);
    }

    /**
     * На сложном уровне — три задачи.
     */
    public function testHardLevelHasThreeTasks(): void
    {
        $this->sessionData['difficulty'] = 'hard';
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(3, $data['tasks']);
    }

    /**
     * Каждая задача должна содержать ключи `statement` (строка) и `answer` (булево).
     */
    public function testTasksHaveStatementAndAnswer(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $task = $data['tasks'][0];
        $this->assertArrayHasKey('statement', $task);
        $this->assertArrayHasKey('answer', $task);
        $this->assertIsBool($task['answer']);
    }
}