<?php

namespace Tests\Unit\Services;

use App\Services\PoemService;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit-тесты сервиса PoemService (управление стихотворениями).
 *
 * Покрывают методы, связанные с уровневой системой стихов:
 * - canLevelUp() – проверка возможности повышения ежедневной нормы,
 * - levelUp()   – фактическое увеличение нормы с ограничением до 5.
 *
 * Эти тесты гарантируют, что механика прогресса в заучивании стихов
 * работает предсказуемо и не позволяет превысить заданный максимум.
 */
class PoemServiceTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var PoemService Тестируемый сервис */
    private PoemService $service;

    /** @var int ID тестового пользователя */
    private int $userId = 1;

    /**
     * Подготовка: очистка таблиц, создание пользователя, инициализация сервиса.
     */
    protected function setUp(): void
    {
        $this->pdo = require dirname(__DIR__, 3) . '/config/test_db.php';
        $this->pdo->exec("DELETE FROM user_poems");
        $this->pdo->exec("DELETE FROM users");

        $this->pdo->prepare(
            "INSERT INTO users (id, last_name, first_name, email, password_hash, role, coin_balance)
             VALUES (1, 'Test', 'User', 't@t.com', 'hash', 'user', 100)"
        )->execute();

        $this->service = new PoemService($this->pdo);
    }

    /**
     * При норме меньше 5 canLevelUp должен возвращать true.
     */
    public function testCanLevelUpReturnsTrueWhenBelowFive(): void
    {
        $poem = ['stanzas_per_day' => 3];
        $this->assertTrue($this->service->canLevelUp($poem));
    }

    /**
     * При норме ровно 5 canLevelUp должен возвращать false.
     */
    public function testCanLevelUpReturnsFalseAtFive(): void
    {
        $poem = ['stanzas_per_day' => 5];
        $this->assertFalse($this->service->canLevelUp($poem));
    }

    /**
     * Проверяет, что levelUp действительно увеличивает значение
     * stanzas_per_day на 1 при каждом вызове.
     */
    public function testLevelUpIncreasesStanzasPerDay(): void
    {
        $poemModel = new \App\Models\Poem($this->pdo);
        $id = $poemModel->create($this->userId, "LevelUp", "a\n\nb", 2);
        
        $new = $this->service->levelUp($id, $this->userId);
        $this->assertEquals(2, $new);   // было 1 → стало 2

        $new = $this->service->levelUp($id, $this->userId);
        $this->assertEquals(3, $new);   // 2 → 3
    }

    /**
     * Проверяет, что levelUp не позволяет превысить максимальное значение 5.
     */
    public function testLevelUpDoesNotExceedFive(): void
    {
        $poemModel = new \App\Models\Poem($this->pdo);
        $id = $poemModel->create($this->userId, "Max", "x", 1);
        // Устанавливаем 5 вручную
        $this->pdo->prepare("UPDATE user_poems SET stanzas_per_day = 5 WHERE id = ?")->execute([$id]);

        $new = $this->service->levelUp($id, $this->userId);
        $this->assertEquals(5, $new);   // осталось 5
    }

    /**
     * Очистка после каждого теста.
     */
    protected function tearDown(): void
    {
        $this->pdo->exec("DELETE FROM user_poems");
        $this->pdo->exec("DELETE FROM users");
    }
}