<?php
namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Models\User;
use PDO;

/**
 * Интеграционный тест регистрации пользователя.
 *
 * Проверяет, что модель User корректно взаимодействует с базой данных:
 * - создаёт запись через метод create(),
 * - метод emailExists() возвращает true для существующего email.
 *
 * В отличие от unit‑тестов, здесь используется реальная тестовая база данных,
 * что позволяет убедиться в правильности SQL‑запросов и соблюдении уникальности.
 */
class RegistrationTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var User Модель пользователя */
    private User $user;

    /**
     * Подготовка окружения перед каждым тестом:
     * - подключается к тестовой базе,
     * - очищает таблицу users, чтобы тесты были изолированы.
     */
    protected function setUp(): void
    {
        $this->pdo  = require __DIR__ . '/../../config/test_db.php';
        $this->user = new User($this->pdo);
        $this->pdo->exec("DELETE FROM users");
    }

    /**
     * Проверяет, что после создания пользователя метод emailExists()
     * возвращает true для указанного email.
     *
     * Этот сценарий критичен для процесса регистрации –
     * он гарантирует, что на этапе валидации новый пользователь
     * не будет создан с уже занятым адресом.
     */
    public function testEmailExistsReturnsTrueForExistingEmail()
    {
        // Создаём тестового пользователя
        $this->user->create([
            'last_name'  => 'Existing',
            'first_name' => 'User',
            'email'      => 'exist@test.com',
            'password'   => 'AnyPass1!',
        ]);
        // Проверяем, что email обнаружен
        $this->assertTrue($this->user->emailExists('exist@test.com'));
    }

    /**
     * Очистка после каждого теста – удаляем все записи, чтобы
     * следующий тест начинался с пустой таблицы.
     */
    protected function tearDown(): void
    {
        $this->pdo->exec("DELETE FROM users");
    }
}