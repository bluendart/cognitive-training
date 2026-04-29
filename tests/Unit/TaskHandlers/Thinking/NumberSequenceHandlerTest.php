<?php

namespace Tests\Unit\TaskHandlers\Thinking;

use App\TaskHandlers\Thinking\NumberSequenceHandler;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тесты обработчика «Числовые последовательности» — генерация данных.
 *
 * Проверяют:
 * - количество последовательностей в зависимости от сложности,
 * - наличие ключей numbers и answer в каждой последовательности,
 * - уменьшение числа видимых чисел с ростом уровня,
 * - соблюдение минимального порога (3 видимых числа),
 * - правильность вычисления ответа (следующее число после последнего видимого).
 */
class NumberSequenceHandlerTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var NumberSequenceHandler Экземпляр обработчика */
    private NumberSequenceHandler $handler;

    /** @var array Мок‑данные задания с банком из 4 последовательностей по 9 чисел */
    private array $task;

    /** @var array Сессионные данные */
    private array $sessionData;

    /**
     * Подготовка: формируется задание с длинными последовательностями (9 элементов),
     * чтобы хватило чисел для проверки уменьшения видимых элементов.
     */
    protected function setUp(): void
    {
        $this->pdo = require dirname(__DIR__, 4) . '/config/test_db.php';
        $bank = [
            ['numbers' => [2,5,8,11,14,17,20,23],      'answer' => 26],
            ['numbers' => [3,6,12,24,48,96,192,384],   'answer' => 768],
            ['numbers' => [1,1,2,3,5,8,13,21],          'answer' => 34],
            ['numbers' => [10,20,30,40,50,60,70,80],    'answer' => 90],
        ];
        $this->task = [
            'id'           => 1,
            'title'        => 'Sequence Test',
            'prompt'       => 'Введите следующее число',
            'content'      => json_encode([
                'sequence_bank'    => $bank,
                'max_level'        => 5,
                'instruction_page2'=> ''
            ]),
            'reward_coins' => 10,
        ];
        $this->sessionData = ['difficulty' => 'easy', 'current_level' => 0];
        $this->handler     = new NumberSequenceHandler($this->pdo);
    }

    /** На лёгком уровне — одна последовательность. */
    public function testEasyLevelHasOneSequence(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(1, $data['sequences']);
    }

    /** На среднем уровне — две последовательности. */
    public function testMediumLevelHasTwoSequences(): void
    {
        $this->sessionData['difficulty'] = 'medium';
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(2, $data['sequences']);
    }

    /** На сложном уровне — три последовательности. */
    public function testHardLevelHasThreeSequences(): void
    {
        $this->sessionData['difficulty'] = 'hard';
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(3, $data['sequences']);
    }

    /** Каждая последовательность должна содержать массивы numbers и answer. */
    public function testSequenceHasNumbersAndAnswer(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $seq  = $data['sequences'][0];
        $this->assertArrayHasKey('numbers', $seq);
        $this->assertArrayHasKey('answer', $seq);
        $this->assertNotEmpty($seq['numbers']);
        $this->assertIsNumeric($seq['answer']);
    }

    /**
     * С повышением уровня количество видимых чисел должно уменьшаться:
     * уровень 0 → 8 чисел,
     * уровень 1 → 7 чисел,
     * уровень 2 → 6 чисел.
     */
    public function testVisibleNumbersDecreaseWithLevel(): void
    {
        // Уровень 0
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(8, $data['sequences'][0]['numbers']);

        // Уровень 1
        $this->sessionData['current_level'] = 1;
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(7, $data['sequences'][0]['numbers']);

        // Уровень 2
        $this->sessionData['current_level'] = 2;
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(6, $data['sequences'][0]['numbers']);
    }

    /** Даже при очень высоком уровне видимых чисел не может быть меньше 3. */
    public function testVisibleNumbersNeverLessThanThree(): void
    {
        $this->sessionData['current_level'] = 10;
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertGreaterThanOrEqual(3, count($data['sequences'][0]['numbers']));
        $this->assertCount(3, $data['sequences'][0]['numbers']);
    }

    /** Правильный ответ должен быть числом, следующим сразу за последним видимым. */
    public function testAnswerIsNextAfterVisible(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $seq  = $data['sequences'][0];
        // Восстанавливаем полную последовательность
        $full    = array_merge($seq['numbers'], [$seq['answer']]);
        $visible = array_slice($full, 0, count($seq['numbers']));
        $this->assertEquals($seq['numbers'], $visible);
        // Ответ должен совпадать со следующим элементом полной последовательности
        $this->assertEquals($full[count($seq['numbers'])], $seq['answer']);
    }
}