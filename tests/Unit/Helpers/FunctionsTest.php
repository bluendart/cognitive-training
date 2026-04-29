<?php

namespace Tests\Unit\Helpers;

use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit‑тесты для глобальных функций из includes/functions.php.
 *
 * Покрывают:
 * - e() – безопасный вывод (экранирование HTML),
 * - logActivity() – запись действий в лог (проверка записи в БД).
 *
 * Эти тесты гарантируют, что базовые утилиты, используемые во всём проекте,
 * работают корректно и не допускают XSS‑уязвимостей.
 */
class FunctionsTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /**
     * Подготовка окружения:
     * - подключает файл с функциями,
     * - создаёт временного пользователя для проверки logActivity.
     */
    protected function setUp(): void
    {
        require_once __DIR__ . '/../../../includes/functions.php';

        $this->pdo = require __DIR__ . '/../../../config/test_db.php';

        // Очищаем связанные таблицы, чтобы избежать конфликтов внешних ключей
        $this->pdo->exec("DELETE FROM user_activity_log");
        $this->pdo->exec("DELETE FROM users");

        // Создаём временного пользователя (id = 1) для проверки logActivity
        $this->pdo->prepare(
            "INSERT INTO users (id, last_name, first_name, email, password_hash, role)
             VALUES (1, 'Test', 'Helper', 'helper@test.com', 'hash', 'user')"
        )->execute();
    }

    /**
     * Проверяет, что функция e() корректно экранирует HTML‑символы
     * и возвращает пустую строку для null.
     */
    public function testEscapeHtml(): void
    {
        $this->assertEquals('&lt;script&gt;', e('<script>'));
        $this->assertEquals('', e(null));
    }

    /**
     * Проверяет, что logActivity() действительно вставляет запись
     * в таблицу user_activity_log с корректными значениями полей.
     */
    public function testLogActivityWritesRecord(): void
    {
        logActivity($this->pdo, 1, 'test', 'task', 42, 'test details');
        $stmt = $this->pdo->query("SELECT * FROM user_activity_log WHERE user_id = 1");
        $log = $stmt->fetch();
        $this->assertNotEmpty($log);
        $this->assertEquals('test', $log['activity_type']);
        $this->assertEquals('test details', $log['details']);
    }

    /**
     * Очистка после теста – удаляем записи лога и временного пользователя.
     */
    protected function tearDown(): void
    {
        $this->pdo->exec("DELETE FROM user_activity_log");
        $this->pdo->exec("DELETE FROM users");
    }
}