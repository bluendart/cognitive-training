<?php

namespace Tests\Unit\Models;

use App\Models\User;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit-тесты для модели User.
 *
 * Проверяют корректность работы с пользователями:
 * - поиск по email (в том числе отсутствующего),
 * - проверка существования email,
 * - создание пользователя и верификация сохранённых данных.
 *
 * Все тесты используют чистую тестовую БД, что гарантирует независимость.
 */
class UserTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var User Экземпляр модели */
    private User $user;

    /**
     * Подготовка: подключение к тестовой БД и очистка таблицы users.
     */
    protected function setUp(): void
    {
        $this->pdo  = require __DIR__ . '/../../../config/test_db.php';
        $this->user = new \App\Models\User($this->pdo);
        $this->pdo->exec("DELETE FROM users");
    }

    /**
     * Поиск несуществующего email должен возвращать null.
     */
    public function testFindByEmailReturnsNullIfNotFound(): void
    {
        $this->assertNull($this->user->findByEmail('nonexistent@test.com'));
    }

    /**
     * Для несуществующего email метод emailExists возвращает false.
     */
    public function testEmailExistsReturnsFalseIfNotFound(): void
    {
        $this->assertFalse($this->user->emailExists('nonexistent@test.com'));
    }

    /**
     * Создание пользователя и последующий поиск по email.
     *
     * Проверяет:
     * - метод create возвращает положительный ID,
     * - findByEmail возвращает запись с корректными полями,
     * - пароль хранится в хешированном виде и проверяется через password_verify.
     */
    public function testCreateAndFindByEmail(): void
    {
        $data = [
            'last_name'  => 'Test',
            'first_name' => 'Unit',
            'nickname'   => 'tester',
            'email'      => 'unit@example.com',
            'password'   => 'secret123',
        ];

        $id = $this->user->create($data);
        $this->assertGreaterThan(0, $id);

        $found = $this->user->findByEmail('unit@example.com');
        $this->assertNotNull($found);
        $this->assertEquals('Unit', $found['first_name']);
        $this->assertTrue(password_verify('secret123', $found['password_hash']));
    }

    /**
     * После создания пользователя emailExists должен возвращать true.
     */
    public function testEmailExistsAfterCreate(): void
    {
        $this->user->create([
            'last_name'  => 'Test2',
            'first_name' => 'Unit2',
            'email'      => 'exists@test.com',
            'password'   => 'pass',
        ]);
        $this->assertTrue($this->user->emailExists('exists@test.com'));
    }

    /**
     * Очистка после каждого теста.
     */
    protected function tearDown(): void
    {
        $this->pdo->exec("DELETE FROM users");
    }
}