<?php

namespace Tests\Unit\TaskHandlers\Memory;

use App\TaskHandlers\Memory\StoryMethodHandler;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тесты обработчика «Метод историй» — генерация данных.
 *
 * Проверяют:
 * - количество слов на лёгком и сложном уровнях,
 * - наличие примера истории для лёгкого уровня,
 * - возможность использования пользовательских слов,
 * - корректное отражение флага hasCustomWords.
 *
 * Тесты покрывают getStudyData и не зависят от рендеринга HTML.
 */
class StoryMethodHandlerTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД (создаёт необходимые записи‑связки) */
    private PDO $pdo;

    /** @var StoryMethodHandler Экземпляр обработчика */
    private StoryMethodHandler $handler;

    /** @var array Мок‑данные задания с банком слов и примером истории */
    private array $task;

    /** @var array Сессионные данные */
    private array $sessionData;

    /**
     * Подготовка: очистка и создание окружения (категория, модуль, тип, задание).
     */
    protected function setUp(): void
    {
        $this->pdo = require __DIR__ . '/../../../../config/test_db.php';
        // Очистка для порядка
        $this->pdo->exec("DELETE FROM task_attempts");
        $this->pdo->exec("DELETE FROM tasks");
        $this->pdo->exec("DELETE FROM task_types");
        $this->pdo->exec("DELETE FROM modules");
        $this->pdo->exec("DELETE FROM skill_categories");

        // Минимальные записи для внешних ключей
        $this->pdo->exec("INSERT INTO skill_categories (id, title, slug) VALUES (1, 'cat', 'cat')");
        $this->pdo->exec("INSERT INTO modules (id, category_id, title, slug) VALUES (1, 1, 'mod', 'mod')");
        $this->pdo->exec("INSERT INTO task_types (id, name, handler_class) VALUES (1, 'story_method', 'StoryMethodHandler')");
        $this->pdo->exec("INSERT INTO tasks (id, module_id, task_type_id, title, prompt, instruction, content, reward_coins) VALUES (1, 1, 1, 'Story Test', 'prompt', '', '".json_encode([
            'word_bank'      => ['трава', 'здание', 'кипяток', 'река', 'гора', 'солнце', 'ветер', 'дождь', 'снег', 'лёд', 'огонь', 'вода'],
            'max_level'      => 2,
            'example_story'  => 'Трава выросла возле здания...',
            'background_image'=> '',
            'instruction_page2'=> ''
        ])."', 10)");

        // Дублируем массив $task для чистоты (используется обработчиком)
        $this->task = [
            'id'           => 1,
            'title'        => 'Story Test',
            'prompt'       => 'Запомните слова',
            'content'      => json_encode([
                'word_bank'      => ['трава', 'здание', 'кипяток', 'река', 'гора', 'солнце', 'ветер', 'дождь', 'снег', 'лёд', 'огонь', 'вода'],
                'max_level'      => 2,
                'example_story'  => 'Трава выросла возле здания...',
                'background_image'=> '',
                'instruction_page2'=> ''
            ]),
            'reward_coins' => 10,
        ];

        $this->sessionData = ['difficulty' => 'easy', 'current_level' => 0];
        $this->handler     = new StoryMethodHandler($this->pdo);
    }

    /**
     * На лёгком уровне должно генерироваться 5 слов, и в данных присутствует пример истории.
     */
    public function testGetStudyDataEasyLevel(): void
    {
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(5, $data['words']);
        $this->assertEquals('easy', $data['difficulty']);
        $this->assertEquals('Трава выросла возле здания...', $data['example_story']);
        $this->assertFalse($data['hasCustomWords']);
    }

    /**
     * Если заданы пользовательские слова, они должны заменить сгенерированные,
     * и флаг hasCustomWords становится true.
     */
    public function testGetStudyDataWithCustomWords(): void
    {
        $this->sessionData['custom_words'] = ['яблоко', 'груша', 'слива', 'вишня', 'дыня'];
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertEquals(['яблоко', 'груша', 'слива', 'вишня', 'дыня'], $data['words']);
        $this->assertTrue($data['hasCustomWords']);
    }

    /**
     * На сложном уровне с нулевым уровнем должно быть 8 слов.
     */
    public function testGetStudyDataHardLevel(): void
    {
        $this->sessionData['difficulty']    = 'hard';
        $this->sessionData['current_level'] = 0;
        $data = $this->handler->getStudyData($this->task, $this->sessionData);
        $this->assertCount(8, $data['words']);
        $this->assertEquals('hard', $data['difficulty']);
    }
}