<?php

namespace Tests\Unit\TaskHandlers\Attention;

use App\TaskHandlers\Attention\SchulteTableHandler;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тесты обработчика «Таблица Шульте».
 *
 * Проверяют корректность генерации данных для фазы study:
 * - размер таблицы в зависимости от сложности,
 * - количество и диапазон чисел,
 * - соответствие набора чисел диапазону от 1 до N.
 *
 * Эти тесты гарантируют, что игровая механика задания работает правильно,
 * а пользовательский интерфейс получит ожидаемые данные.
 */
class SchulteTableHandlerTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД (не требуется, но сохранено для единообразия) */
    private PDO $pdo;

    /** @var SchulteTableHandler Экземпляр обработчика */
    private SchulteTableHandler $handler;

    /** @var array Мок‑данные задания */
    private array $task;

    /** @var array Сессионные данные (сложность, уровень) */
    private array $sessionData;

    /**
     * Подготовка окружения перед каждым тестом.
     */
    protected function setUp(): void
    {
        $this->pdo = require __DIR__ . '/../../../../config/test_db.php';
        $this->task = [
            'id'           => 1,
            'title'        => 'Schulte Test',
            'prompt'       => 'Найдите числа',
            'content'      => json_encode([
                'background_image' => '',
                'max_level'        => 2,
                'instruction_page2'=> ''
            ]),
            'reward_coins' => 10,
        ];
        $this->sessionData = ['difficulty' => 'easy', 'current_level' => 0];
        $this->handler = new SchulteTableHandler($this->pdo);
    }

    /**
     * На лёгком уровне с нулевым уровнем таблица должна быть 3×3 (9 чисел).
     */
    public function testEasyLevelSize(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertEquals(3, $data['size']);          // 3×3
        $this->assertCount(9, $data['numbers']);
        $this->assertEquals(9, $data['max_number']);
    }

    /**
     * На среднем уровне таблица — 4×4 (16 чисел).
     */
    public function testMediumLevelSize(): void
    {
        $this->sessionData['difficulty'] = 'medium';
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertEquals(4, $data['size']);
        $this->assertCount(16, $data['numbers']);
    }

    /**
     * Сгенерированные числа (после сортировки) должны образовывать
     * последовательность от 1 до max_number.
     */
    public function testNumbersAreOneToMax(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        sort($data['numbers']);
        $this->assertEquals(range(1, $data['max_number']), $data['numbers']);
    }
}