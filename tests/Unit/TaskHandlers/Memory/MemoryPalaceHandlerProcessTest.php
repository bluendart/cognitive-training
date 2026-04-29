<?php

namespace Tests\Unit\TaskHandlers\Memory;

use App\TaskHandlers\Memory\MemoryPalaceHandler;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тесты обработчика «Дворец памяти» — процесс проверки ответа.
 *
 * Проверяют работу метода processAnswer:
 * - все правильные ответы возвращают максимальный correctCount,
 * - частично правильные ответы корректно подсчитываются,
 * - пустой массив ответов даёт нулевой результат.
 *
 * Эти тесты гарантируют корректную обработку пользовательского ввода
 * независимо от рендеринга HTML.
 */
class MemoryPalaceHandlerProcessTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var MemoryPalaceHandler Экземпляр обработчика */
    private MemoryPalaceHandler $handler;

    /** @var array Мок‑данные задания */
    private array $task;

    /** @var array Сессионные данные с готовым списком слов */
    private array $sessionData;

    /**
     * Подготовка: создаётся задание с банком слов, в сессию помещается
     * заранее известный список study_words, чтобы не зависеть от генерации.
     */
    protected function setUp(): void
    {
        $this->pdo = require dirname(__DIR__, 4) . '/config/test_db.php';
        $bank = ['кот', 'пёс', 'мышь', 'дом', 'сон', 'лес', 'река', 'гора', 'ночь', 'день'];
        $this->task = [
            'id'           => 1,
            'title'        => 'Memory Process Test',
            'prompt'       => 'Запомните',
            'content'      => json_encode([
                'word_bank'        => $bank,
                'max_level'        => 2,
                'background_image' => '',
                'instruction_page2'=> ''
            ]),
            'reward_coins' => 10,
        ];
        // Фиксированный список слов для проверки
        $this->sessionData = [
            'difficulty'    => 'easy',
            'current_level' => 0,
            'study_words'   => ['кот', 'пёс', 'мышь', 'дом', 'сон']
        ];
        $this->handler = new MemoryPalaceHandler($this->pdo);
    }

    /**
     * При полностью правильных ответах correctCount должен равняться 5.
     */
    public function testAllCorrectAnswersReturnMaximumCorrectCount(): void
    {
        $userInput = ['answers' => ['кот', 'пёс', 'мышь', 'дом', 'сон']];
        $result = $this->handler->processAnswer($this->task, $userInput, $this->sessionData);
        $this->assertEquals(5, $result['correctCount']);
        $this->assertEquals(5, $result['total']);
    }

    /**
     * Проверяет, что при двух ошибках из пяти слов correctCount = 3.
     */
    public function testMixedAnswersReturnCorrectCount(): void
    {
        $userInput = ['answers' => ['кот', 'собака', 'мышь', 'дверь', 'сон']];
        $result = $this->handler->processAnswer($this->task, $userInput, $this->sessionData);
        $this->assertEquals(3, $result['correctCount']);
    }

    /**
     * Пустой массив ответов должен давать 0 правильных.
     */
    public function testEmptyAnswersReturnZero(): void
    {
        $userInput = ['answers' => []];
        $result = $this->handler->processAnswer($this->task, $userInput, $this->sessionData);
        $this->assertEquals(0, $result['correctCount']);
    }
}