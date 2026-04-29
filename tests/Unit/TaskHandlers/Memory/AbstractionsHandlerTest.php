<?php

namespace Tests\Unit\TaskHandlers\Memory;

use App\TaskHandlers\Memory\AbstractionsHandler;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тесты обработчика «Метод абстракций».
 *
 * Проверяют корректность генерации данных для фазы study:
 * - количество цифр на лёгком и сложном уровне,
 * - наличие полной таблицы образов (10 элементов) в любых условиях,
 * - принадлежность сгенерированных цифр диапазону 0–9.
 *
 * Эти тесты покрывают чистую логику getStudyData, не затрагивая
 * рендеринг HTML и взаимодействие с сессией за пределами генерации.
 */
class AbstractionsHandlerTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД (не используется напрямую, но хранится для единообразия) */
    private PDO $pdo;

    /** @var AbstractionsHandler Экземпляр обработчика */
    private AbstractionsHandler $handler;

    /** @var array Мок‑данные задания с таблицей образов */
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
            'title'        => 'Test Abstractions',
            'prompt'       => 'Запомните число',
            'content'      => json_encode([
                'digit_images' => [
                    ['digit' => '0', 'image' => 'яйцо'],
                    ['digit' => '1', 'image' => 'свеча'],
                    ['digit' => '2', 'image' => 'лебедь'],
                    ['digit' => '3', 'image' => 'сердце'],
                    ['digit' => '4', 'image' => 'стул'],
                    ['digit' => '5', 'image' => 'рука'],
                    ['digit' => '6', 'image' => 'замок'],
                    ['digit' => '7', 'image' => 'топор'],
                    ['digit' => '8', 'image' => 'очки'],
                    ['digit' => '9', 'image' => 'шар'],
                ],
                'max_level'        => 2,
                'background_image' => '',
                'instruction_page2'=> ''
            ]),
            'reward_coins' => 10,
        ];

        $this->sessionData = ['difficulty' => 'easy', 'current_level' => 0];
        $this->handler     = new AbstractionsHandler($this->pdo);
    }

    /**
     * На лёгком уровне с нулевым уровнем должно генерироваться 5 цифр,
     * а таблица образов всегда содержит 10 элементов.
     */
    public function testGetStudyDataEasyLevel(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(5, $data['digits']);          // 5 цифр на лёгком с 0-м уровнем
        $this->assertArrayHasKey('images', $data);
        $this->assertCount(10, $data['images']);          // таблица образов всегда 10
        $this->assertEquals('easy', $data['difficulty']);
    }

    /**
     * На сложном уровне (hard, уровень 0) должно генерироваться 8 цифр.
     */
    public function testHardLevelHasMoreDigits(): void
    {
        $this->sessionData['difficulty']    = 'hard';
        $this->sessionData['current_level'] = 0;
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(8, $data['digits']);          // 8 + 2*0 = 8
    }

    /**
     * Все сгенерированные цифры должны принадлежать диапазону от 0 до 9.
     */
    public function testDigitsAreOnlyFrom0to9(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        foreach ($data['digits'] as $digit) {
            $this->assertContains((int)$digit, range(0, 9));
        }
    }
}