<?php

namespace Tests\Unit\TaskHandlers\Memory;

use App\TaskHandlers\Memory\MemoryPalaceHandler;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тесты обработчика «Дворец памяти» — генерация данных.
 *
 * Проверяют:
 * - количество слов для лёгкого уровня,
 * - принадлежность сгенерированных слов банку задания,
 * - возможность использования пользовательских слов (custom_words).
 *
 * Тесты покрывают getStudyData и изолированы от рендеринга.
 */
class MemoryPalaceHandlerTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД (создаёт необходимые записи для внешних ключей) */
    private PDO $pdo;

    /** @var MemoryPalaceHandler Экземпляр обработчика */
    private MemoryPalaceHandler $handler;

    /** @var array Мок‑данные задания с банком из 12 слов */
    private array $task;

    /** @var array Сессионные данные (сложность, уровень) */
    private array $sessionData;

    /**
     * Подготовка: создаются записи‑связки (категория, модуль, тип задания)
     * и задание с банком слов.
     */
    protected function setUp(): void
    {
        $this->pdo = require __DIR__ . '/../../../../config/test_db.php';
        $this->pdo->exec("DELETE FROM tasks");
        $this->pdo->exec("DELETE FROM task_types");
        $this->pdo->exec("DELETE FROM modules");
        $this->pdo->exec("DELETE FROM skill_categories");

        // Минимальные записи для соблюдения внешних ключей
        $this->pdo->exec("INSERT INTO skill_categories (id, title, slug) VALUES (1, 'test', 'test')");
        $this->pdo->exec("INSERT INTO modules (id, category_id, title, slug) VALUES (1, 1, 'mod', 'mod')");
        $this->pdo->exec("INSERT INTO task_types (id, name, handler_class) VALUES (1, 'memory_palace', 'MemoryPalaceHandler')");

        $this->task = [
            'id'           => 1,
            'title'        => 'Тестовое задание',
            'prompt'       => 'Запомните слова',
            'content'      => json_encode([
                'word_bank' => ['кот', 'пёс', 'мышь', 'дом', 'сон', 'лес', 'река', 'гора', 'ночь', 'день', 'вода', 'огонь'],
                'max_level' => 2,
                'background_image' => '',
                'instruction_page2' => ''
            ]),
            'reward_coins' => 10,
        ];

        $this->sessionData = ['difficulty' => 'easy', 'current_level' => 0];
        $this->handler     = new MemoryPalaceHandler($this->pdo);
    }

    /**
     * На лёгком уровне с уровнем 0 должно быть ровно 5 слов.
     */
    public function testGetStudyDataReturnsCorrectWordsCount(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(5, $data['words']);
        $this->assertEquals('Тестовое задание', $data['title']);
        $this->assertEquals('easy', $data['difficulty']);
    }

    /**
     * Все сгенерированные слова должны присутствовать в банке задания.
     */
    public function testGetStudyDataWordsAreFromBank(): void
    {
        $data     = $this->handler->getStudyData($this->task, $this->sessionData);
        $allWords = ['кот', 'пёс', 'мышь', 'дом', 'сон', 'лес', 'река', 'гора', 'ночь', 'день', 'вода', 'огонь'];
        foreach ($data['words'] as $word) {
            $this->assertContains($word, $allWords);
        }
    }

    /**
     * Если в сессии заданы custom_words, они должны вернуться без изменений.
     */
    public function testGetStudyDataWithCustomWords(): void
    {
        $this->sessionData['custom_words'] = ['яблоко', 'груша', 'слива', 'вишня', 'дыня'];
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertEquals(['яблоко', 'груша', 'слива', 'вишня', 'дыня'], $data['words']);
    }
}