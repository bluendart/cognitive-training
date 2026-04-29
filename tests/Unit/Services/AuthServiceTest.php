<?php

namespace Tests\Unit\Services;

use App\Services\AuthService;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit-тесты сервиса аутентификации AuthService.
 *
 * Проверяют ключевые сценарии:
 * - успешная регистрация и последующий вход,
 * - валидация данных (обязательные поля, формат email, сложность пароля),
 * - отклонение дублирующегося email.
 *
 * Тесты гарантируют, что бизнес-логика авторизации работает корректно
 * и предотвращает создание некорректных или дублирующихся учётных записей.
 */
class AuthServiceTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var AuthService Тестируемый сервис */
    private AuthService $authService;

    /**
     * Подготовка: подключение к тестовой базе,
     * очистка таблицы users и создание экземпляра сервиса.
     */
    protected function setUp(): void
    {
        $this->pdo = require __DIR__ . '/../../../config/test_db.php';
        $this->authService = new AuthService($this->pdo);
        $this->pdo->exec("DELETE FROM users");
    }

    /**
     * Проверяет полный цикл: регистрация → вход с правильным паролем →
     * отклонение входа с неправильным паролем.
     *
     * Это основной интеграционный тест сервиса, покрывающий
     * методы register(), login() и validateRegistrationData().
     */
    public function testRegisterAndLogin(): void
    {
        $data = [
            'last_name'  => 'Auth',
            'first_name' => 'Test',
            'email'      => 'auth@example.com',
            'password'   => 'ValidPass1!',
        ];

        // Валидация должна пройти без ошибок
        $errors = $this->authService->validateRegistrationData($data);
        $this->assertEmpty($errors);

        // Регистрация возвращает положительный ID
        $userId = $this->authService->register($data);
        $this->assertGreaterThan(0, $userId);

        // Успешный вход с правильным паролем
        $user = $this->authService->login('auth@example.com', 'ValidPass1!');
        $this->assertNotNull($user);
        $this->assertEquals('Test', $user['first_name']);

        // Вход с неверным паролем должен вернуть null
        $this->assertNull($this->authService->login('auth@example.com', 'WrongPass'));
    }

    /**
     * Проверяет, что при заведомо некорректных данных валидация
     * возвращает ошибки для каждого проблемного поля.
     */
    public function testValidationErrors(): void
    {
        $data = [
            'last_name'  => '',         // обязательно, не заполнено
            'first_name' => 'A',
            'email'      => 'invalid',  // некорректный email
            'password'   => 'short',    // слишком короткий, без цифры/спецсимвола
        ];
        $errors = $this->authService->validateRegistrationData($data);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Фамилия', implode(' ', $errors));
        $this->assertStringContainsStringIgnoringCase('email', implode(' ', $errors));
        $this->assertStringContainsString('Пароль', implode(' ', $errors));
    }

    /**
     * Проверяет, что повторная регистрация с уже занятым email
     * вызывает ошибку валидации.
     */
    public function testDuplicateEmailValidation(): void
    {
        // Первая регистрация
        $this->authService->register([
            'last_name'  => 'One',
            'first_name' => 'User',
            'email'      => 'dup@example.com',
            'password'   => 'Password1!',
        ]);

        // Попытка зарегистрироваться с тем же email
        $errors = $this->authService->validateRegistrationData([
            'last_name'  => 'Two',
            'first_name' => 'User',
            'email'      => 'dup@example.com',
            'password'   => 'Password1!',
        ]);
        $this->assertStringContainsString('уже существует', implode(' ', $errors));
    }

    /**
     * Очистка после каждого теста.
     */
    protected function tearDown(): void
    {
        $this->pdo->exec("DELETE FROM users");
    }
}