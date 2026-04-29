<?php

namespace Tests\Unit\Helpers;

use PHPUnit\Framework\TestCase;

/**
 * Unit‑тесты для функций валидации из includes/functions.php.
 *
 * Покрывают:
 * - validateEmail() – проверка корректности email,
 * - validatePassword() – соответствие требованиям сложности,
 * - validateRequired() – обнаружение незаполненных обязательных полей.
 *
 * Эти тесты гарантируют, что процесс регистрации не пропустит
 * некорректные данные и вовремя сообщит пользователю об ошибках.
 */
class ValidationTest extends TestCase
{
    /**
     * Подключает файл с функциями валидации перед каждым тестом.
     */
    protected function setUp(): void
    {
        require_once __DIR__ . '/../../../includes/functions.php';
    }

    /**
     * Проверяет функцию validateEmail:
     * - валидный email не возвращает ошибок,
     * - пустая строка и строка без '@' возвращают ошибки.
     */
    public function testValidateEmail(): void
    {
        $this->assertEmpty(validateEmail('test@example.com'));
        $this->assertNotEmpty(validateEmail(''));
        $this->assertNotEmpty(validateEmail('not-email'));
    }

    /**
     * Проверяет функцию validatePassword на соответствие требованиям:
     * - длина >= 8 символов,
     * - наличие хотя бы одной буквы,
     * - наличие хотя бы одной цифры,
     * - наличие хотя бы одного специального символа.
     *
     * Тест последовательно перебирает ошибочные пароли и убеждается,
     * что для каждого возвращается непустой массив ошибок,
     * а для корректного пароля ошибок нет.
     */
    public function testValidatePassword(): void
    {
        // Меньше 8 символов
        $errors = validatePassword('Short1!');
        $this->assertNotEmpty($errors);

        // Нет цифры
        $errors = validatePassword('NoNumber!');
        $this->assertNotEmpty($errors);

        // Нет спецсимвола
        $errors = validatePassword('N0special');
        $this->assertNotEmpty($errors);

        // Правильный пароль (8+ символов, буква, цифра, спецсимвол)
        $errors = validatePassword('Password1!');
        $this->assertEmpty($errors);
    }

    /**
     * Проверяет функцию validateRequired:
     * - если поле пустое, оно попадает в список отсутствующих,
     * - если все поля заполнены, список пуст.
     */
    public function testValidateRequired(): void
    {
        $missing = validateRequired(['name' => '', 'email' => 'a@b.com']);
        $this->assertEquals(['name'], $missing);
        
        $missing = validateRequired(['name' => 'John', 'email' => 'a@b.com']);
        $this->assertEmpty($missing);
    }
}