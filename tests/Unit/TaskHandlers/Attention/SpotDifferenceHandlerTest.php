<?php

namespace Tests\Unit\TaskHandlers\Attention;

use App\TaskHandlers\Attention\SpotDifferenceHandler;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тесты обработчика «Сравнение последовательностей».
 *
 * Проверяют:
 * - длину строк в зависимости от сложности и уровня,
 * - количество вносимых различий,
 * - попадание индексов различий в допустимый диапазон,
 * - реальное различие символов по этим индексам,
 * - параметры при высокой сложности.
 *
 * Тесты покрывают только чистую логику генерации данных (getStudyData),
 * без проверки HTML или JavaScript.
 */
class SpotDifferenceHandlerTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var SpotDifferenceHandler Экземпляр обработчика */
    private SpotDifferenceHandler $handler;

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
            'title'        => 'Spot Diff Test',
            'prompt'       => 'Найдите различия',
            'content'      => json_encode([
                'background_image' => '',
                'max_level'        => 2,
                'instruction_page2'=> ''
            ]),
            'reward_coins' => 10,
        ];
        $this->sessionData = ['difficulty' => 'easy', 'current_level' => 0];
        $this->handler = new SpotDifferenceHandler($this->pdo);
    }

    /**
     * На лёгком уровне (уровень 0) длина строк должна быть 5.
     */
    public function testEasyLevelLength(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertEquals(5, $data['length']);
    }

    /**
     * На лёгком уровне должно быть 2 различия.
     */
    public function testDiffIndicesCountForEasy(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(2, $data['diff_indices']);
    }

    /**
     * Все индексы различий должны находиться в пределах длины строк.
     */
    public function testDiffIndicesAreWithinLength(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        foreach ($data['diff_indices'] as $idx) {
            $this->assertTrue($idx >= 0 && $idx < $data['length']);
        }
    }

    /**
     * По каждому индексу различия символы в seq1 и seq2 должны реально различаться.
     */
    public function testDiffIndicesMatchDifferences(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $seq1 = $data['seq1'];
        $seq2 = $data['seq2'];
        foreach ($data['diff_indices'] as $idx) {
            $this->assertNotEquals($seq1[$idx], $seq2[$idx], "Symbol at index $idx should differ");
        }
    }

    /**
     * На высокой сложности (hard, уровень 2) длина строк должна быть 14,
     * а количество различий — 5.
     */
    public function testHardDifficulty(): void
    {
        $this->sessionData['difficulty']    = 'hard';
        $this->sessionData['current_level'] = 2;
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertEquals(14, $data['length']);
        $this->assertCount(5, $data['diff_indices']);
    }
}