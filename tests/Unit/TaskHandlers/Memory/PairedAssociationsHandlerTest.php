<?php

namespace Tests\Unit\TaskHandlers\Memory;

use App\TaskHandlers\Memory\PairedAssociationsHandler;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тесты обработчика «Метод ассоциаций» — генерация данных.
 *
 * Проверяют:
 * - количество троек (слово‑значение‑ассоциация) на лёгком и сложном уровнях,
 * - наличие всех обязательных ключей в каждой тройке.
 *
 * Тесты покрывают getStudyData и не зависят от рендеринга HTML.
 */
class PairedAssociationsHandlerTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var PairedAssociationsHandler Экземпляр обработчика */
    private PairedAssociationsHandler $handler;

    /** @var array Мок‑данные задания с банком троек */
    private array $task;

    /** @var array Сессионные данные */
    private array $sessionData;

    /**
     * Подготовка: формируется задание с банком из 12 троек.
     */
    protected function setUp(): void
    {
        $this->pdo = require dirname(__DIR__, 4) . '/config/test_db.php';
        $bank = [
            ['word' => 'кот', 'meaning' => 'пушистый', 'association' => 'мяукает'],
            ['word' => 'пёс', 'meaning' => 'верный', 'association' => 'лает'],
            ['word' => 'мышь', 'meaning' => 'маленькая', 'association' => 'пищит'],
            ['word' => 'дом', 'meaning' => 'жилище', 'association' => 'крыша'],
            ['word' => 'сон', 'meaning' => 'отдых', 'association' => 'подушка'],
            ['word' => 'лес', 'meaning' => 'деревья', 'association' => 'зелёный'],
            ['word' => 'река', 'meaning' => 'вода', 'association' => 'течёт'],
            ['word' => 'гора', 'meaning' => 'высота', 'association' => 'снег'],
            ['word' => 'ночь', 'meaning' => 'тьма', 'association' => 'звёзды'],
            ['word' => 'день', 'meaning' => 'свет', 'association' => 'солнце'],
            ['word' => 'вода', 'meaning' => 'жидкость', 'association' => 'пить'],
            ['word' => 'огонь', 'meaning' => 'жар', 'association' => 'греет'],
        ];
        $this->task = [
            'id'           => 1,
            'title'        => 'Paired Test',
            'prompt'       => 'Запомните пары',
            'content'      => json_encode([
                'word_bank'        => $bank,
                'max_level'        => 2,
                'background_image' => '',
                'instruction_page2'=> ''
            ]),
            'reward_coins' => 10,
        ];
        $this->sessionData = ['difficulty' => 'easy', 'current_level' => 0];
        $this->handler     = new PairedAssociationsHandler($this->pdo);
    }

    /**
     * На лёгком уровне должно генерироваться 5 троек.
     */
    public function testEasyLevelGeneratesFivePairs(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(5, $data['items']);
    }

    /**
     * На сложном уровне — 8 троек.
     */
    public function testHardLevelGeneratesEightPairs(): void
    {
        $this->sessionData['difficulty'] = 'hard';
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(8, $data['items']);
    }

    /**
     * Каждая тройка содержит ключи word, meaning и association.
     */
    public function testEachItemHasWordMeaningAssociation(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        foreach ($data['items'] as $item) {
            $this->assertArrayHasKey('word', $item);
            $this->assertArrayHasKey('meaning', $item);
            $this->assertArrayHasKey('association', $item);
        }
    }
}