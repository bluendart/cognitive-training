<?php

namespace Tests\Unit\TaskHandlers\Thinking;

use App\TaskHandlers\Thinking\AnalogiesHandler;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тесты обработчика «Аналогии» — генерация данных.
 *
 * Проверяют:
 * - количество заданий-аналогий в зависимости от сложности,
 * - наличие правильного ответа среди опций и присутствие ключей A, B, C,
 * - корректное число опций (правильный + дистракторы) при разных уровнях.
 *
 * Все тесты используют getStudyData и не затрагивают HTML-рендеринг.
 */
class AnalogiesHandlerTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var AnalogiesHandler Экземпляр обработчика */
    private AnalogiesHandler $handler;

    /** @var array Мок‑данные задания с банком аналогий */
    private array $task;

    /** @var array Сессионные данные (сложность, уровень) */
    private array $sessionData;

    /**
     * Подготовка: формируется задание с банком из 4 аналогий,
     * каждая из которых содержит достаточно дистракторов.
     */
    protected function setUp(): void
    {
        $this->pdo = require __DIR__ . '/../../../../config/test_db.php';
        $bank = [
            [
                'A' => 'птица', 'B' => 'летать', 'C' => 'рыба',
                'correct' => 'плавать', 'distractors' => ['дышать', 'есть', 'спать', 'прыгать', 'копать', 'бежать']
            ],
            [
                'A' => 'книга', 'B' => 'читать', 'C' => 'кино',
                'correct' => 'смотреть', 'distractors' => ['слушать', 'думать', 'бежать', 'ехать', 'звонить']
            ],
            [
                'A' => 'дождь', 'B' => 'зонт', 'C' => 'солнце',
                'correct' => 'очки', 'distractors' => ['крем', 'тень', 'вода', 'ветер', 'снег', 'ночь']
            ],
            [
                'A' => 'машина', 'B' => 'дорога', 'C' => 'корабль',
                'correct' => 'море', 'distractors' => ['небо', 'рельсы', 'поле', 'гора', 'лес', 'город']
            ],
        ];
        $this->task = [
            'id'           => 1,
            'title'        => 'Analogies Test',
            'prompt'       => 'Найдите аналогию',
            'content'      => json_encode([
                'analogy_bank'     => $bank,
                'max_level'        => 2,
                'instruction_page2'=> ''
            ]),
            'reward_coins' => 10,
        ];
        $this->sessionData = ['difficulty' => 'easy', 'current_level' => 0];
        $this->handler     = new AnalogiesHandler($this->pdo);
    }

    /**
     * На лёгком уровне выводится ровно одна аналогия.
     */
    public function testEasyLevelHasOneAnalogy(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(1, $data['analogies']);
    }

    /**
     * На среднем уровне — две аналогии.
     */
    public function testMediumLevelHasTwoAnalogies(): void
    {
        $this->sessionData['difficulty'] = 'medium';
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(2, $data['analogies']);
    }

    /**
     * На сложном уровне — три аналогии.
     */
    public function testHardLevelHasThreeAnalogies(): void
    {
        $this->sessionData['difficulty'] = 'hard';
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(3, $data['analogies']);
    }

    /**
     * Каждая аналогия должна содержать правильный ответ в массиве options
     * и иметь ключи A, B, C.
     */
    public function testAnalogyHasCorrectOptionAndDistractors(): void
    {
        $data    = $this->handler->getStudyData($this->task, $this->sessionData);
        $analogy = $data['analogies'][0];
        $this->assertContains($analogy['correct'], $analogy['options']);
        $this->assertGreaterThan(1, count($analogy['options']));
        $this->assertArrayHasKey('A', $analogy);
        $this->assertArrayHasKey('B', $analogy);
        $this->assertArrayHasKey('C', $analogy);
    }

    /**
     * Проверяет количество опций при различных уровнях сложности.
     * easy + level 0 → 3 опции,
     * hard + level 1 → 6 опций.
     */
    public function testOptionsHaveCorrectNumberOfItems(): void
    {
        // easy + level 0: 2 дистрактора + 1 правильный = 3
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(3, $data['analogies'][0]['options']);
        
        // hard + level 1: 4 базовых + 1 за уровень = 5 дистракторов + 1 правильный = 6
        $this->sessionData['difficulty']    = 'hard';
        $this->sessionData['current_level'] = 1;
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(6, $data['analogies'][0]['options']);
    }
}