<?php

namespace Tests\Unit\Models;

use App\Models\Poem;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit-тесты для модели Poem.
 *
 * Проверяют полный жизненный цикл стихотворения:
 * - создание,
 * - обновление (текст и название, с автоматическим пересчётом total_stanzas),
 * - удаление,
 * - обновление прогресса (current_stanza и last_practiced_at).
 *
 * Все тесты изолированы и используют чистую тестовую БД.
 */
class PoemModelTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var Poem Модель стихотворений */
    private Poem $poemModel;

    /** @var int Идентификатор тестового пользователя */
    private int $userId = 1;

    /**
     * Подготовка: очистка таблиц и создание пользователя.
     */
    protected function setUp(): void
    {
        $this->pdo = require dirname(__DIR__, 3) . '/config/test_db.php';
        $this->pdo->exec("DELETE FROM user_poems");
        $this->pdo->exec("DELETE FROM users");

        // Создаём пользователя (необходим для внешнего ключа)
        $this->pdo->prepare(
            "INSERT INTO users (id, last_name, first_name, email, password_hash, role)
             VALUES (1, 'Test', 'User', 'u@t.com', 'hash', 'user')"
        )->execute();

        $this->poemModel = new Poem($this->pdo);
    }

    /**
     * Тест создания стихотворения.
     *
     * Проверяет, что запись появляется в БД с правильным названием и количеством строф.
     */
    public function testCreatePoem(): void
    {
        $id = $this->poemModel->create($this->userId, "Test poem", "stanza1\n\nstanza2", 2);
        $this->assertGreaterThan(0, $id);

        $poem = $this->poemModel->findById($id, $this->userId);
        $this->assertEquals("Test poem", $poem['title']);
        $this->assertEquals(2, $poem['total_stanzas']);
    }

    /**
     * Тест обновления стихотворения.
     *
     * Убеждается, что после обновления изменяются title, content,
     * а значение total_stanzas пересчитывается автоматически.
     */
    public function testUpdatePoem(): void
    {
        $id = $this->poemModel->create($this->userId, "Old", "line1\n\nline2", 2);
        $this->poemModel->update($id, $this->userId, "New", "new1\n\nnew2\n\nnew3");

        $poem = $this->poemModel->findById($id, $this->userId);
        $this->assertEquals("New", $poem['title']);
        $this->assertEquals(3, $poem['total_stanzas']);
    }

    /**
     * Тест удаления стихотворения.
     *
     * Проверяет, что findById после delete возвращает null.
     */
    public function testDeletePoem(): void
    {
        $id = $this->poemModel->create($this->userId, "ToDelete", "x", 1);
        $this->poemModel->delete($id, $this->userId);
        $this->assertNull($this->poemModel->findById($id, $this->userId));
    }

    /**
     * Тест обновления прогресса.
     *
     * Проверяет, что current_stanza меняется на заданное значение,
     * а last_practiced_at перестаёт быть null.
     */
    public function testUpdateProgress(): void
    {
        $id = $this->poemModel->create($this->userId, "Progress", "s1\n\ns2\n\ns3", 3);
        $this->poemModel->updateProgress($id, 2);

        $poem = $this->poemModel->findById($id, $this->userId);
        $this->assertEquals(2, $poem['current_stanza']);
        $this->assertNotNull($poem['last_practiced_at']);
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