<?php

namespace Tests\Unit\TaskHandlers\Attention;

use App\TaskHandlers\Attention\StroopTestHandler;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тесты обработчика «Тест Струпа».
 *
 * Проверяют генерацию проб:
 * - количество проб в зависимости от сложности,
 * - наличие как конгруэнтных, так и неконгруэнтных проб,
 * - использование только допустимых цветов и названий.
 *
 * Тесты покрывают чистую логику getStudyData, не затрагивая
 * JavaScript‑код и таймер.
 */
class StroopTestHandlerTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var StroopTestHandler Экземпляр обработчика */
    private StroopTestHandler $handler;

    /** @var array Мок‑данные задания */
    private array $task;

    /** @var array Сессионные данные */
    private array $sessionData;

    /**
     * Подготовка окружения перед каждым тестом.
     */
    protected function setUp(): void
    {
        $this->pdo = require __DIR__ . '/../../../../config/test_db.php';
        $this->task = [
            'id'           => 1,
            'title'        => 'Stroop Test',
            'prompt'       => 'Называйте цвет',
            'content'      => json_encode([
                'max_level'        => 2,
                'instruction_page2'=> ''
            ]),
            'reward_coins' => 10,
        ];
        $this->sessionData = ['difficulty' => 'easy', 'current_level' => 0];
        $this->handler = new StroopTestHandler($this->pdo);
    }

    /**
     * На лёгком уровне должно быть сгенерировано 6 проб.
     */
    public function testEasyLevelGeneratesCorrectNumberOfTrials(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(6, $data['trials']);
        $this->assertEquals(6, $data['total']);
    }

    /**
     * На сложном уровне с уровнем 1 проб должно быть 17.
     */
    public function testHardLevelGeneratesMoreTrials(): void
    {
        $this->sessionData['difficulty']    = 'hard';
        $this->sessionData['current_level'] = 1;
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertEquals(17, count($data['trials']));
    }

    /**
     * В наборе проб должны присутствовать как конгруэнтные, так и неконгруэнтные пробы.
     */
    public function testTrialsContainBothCongruentAndIncongruent(): void
    {
        $this->sessionData['difficulty'] = 'medium';
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $congruent   = array_filter($data['trials'], fn($t) => $t['congruent']);
        $incongruent = array_filter($data['trials'], fn($t) => !$t['congruent']);
        $this->assertNotEmpty($congruent);
        $this->assertNotEmpty($incongruent);
    }

    /**
     * Все пробы должны использовать только допустимые цвета и русские названия цветов.
     */
    public function testTrialsUseValidColors(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $validColors = ['red', 'green', 'blue', 'yellow', 'purple'];
        foreach ($data['trials'] as $trial) {
            $this->assertContains($trial['color'], $validColors);
            $this->assertContains($trial['word'], ['Красный', 'Зелёный', 'Синий', 'Жёлтый', 'Фиолетовый']);
        }
    }
}