<?php

namespace App\Services;

use App\Models\User;
use PDO;

/**
 * Сервис аутентификации и регистрации пользователей.
 *
 * Инкапсулирует логику входа, валидации регистрационных данных
 * и создания нового пользователя. Использует модель User.
 */
class AuthService
{
    /** @var User Модель для работы с таблицей users */
    private User $user;

    /**
     * @param PDO $pdo Подключение к БД (внедряется через DI‑контейнер)
     */
    public function __construct(PDO $pdo)
    {
        $this->user = new User($pdo);
    }

    /**
     * Попытка входа в систему.
     *
     * Проверяет, существует ли пользователь с указанным email,
     * и совпадает ли пароль с хешем в базе.
     *
     * @param string $email    Email пользователя
     * @param string $password Пароль (открытый текст)
     * @return array|null Данные пользователя при успехе, null при неудаче
     */
    public function login(string $email, string $password): ?array
    {
        $user = $this->user->findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }
        return $user;
    }

    /**
     * Валидация данных, отправленных формой регистрации.
     *
     * Проверяет обязательность полей, корректность email,
     * уникальность email и сложность пароля.
     *
     * @param array $data Ассоциативный массив с ключами:
     *                    last_name, first_name, nickname, email, password.
     * @return array Список строк с ошибками (пустой массив, если всё корректно)
     */
    public function validateRegistrationData(array $data): array
    {
        $errors = [];

        // Проверяем, заполнены ли обязательные поля
        $required = [
            'Фамилия' => $data['last_name'] ?? '',
            'Имя'     => $data['first_name'] ?? '',
            'Email'   => $data['email'] ?? '',
            'Пароль'  => $data['password'] ?? '',
        ];
        $missing = \validateRequired($required);
        foreach ($missing as $field) {
            $errors[] = "Поле «{$field}» обязательно для заполнения.";
        }

        // Валидация email, если он не был пропущен
        if (!in_array('Email', $missing)) {
            $emailErrors = \validateEmail($data['email']);
            $errors = array_merge($errors, $emailErrors);
            // Дополнительно проверяем, не занят ли email
            if (empty($emailErrors) && $this->user->emailExists($data['email'])) {
                $errors[] = 'Пользователь с таким email уже существует.';
            }
        }

        // Валидация пароля, если он не был пропущен
        if (!in_array('Пароль', $missing)) {
            $passwordErrors = \validatePassword($data['password']);
            $errors = array_merge($errors, $passwordErrors);
        }

        return $errors;
    }

    /**
     * Зарегистрировать нового пользователя.
     *
     * @param array $data Данные пользователя (last_name, first_name, nickname, email, password)
     * @return int ID созданного пользователя
     */
    public function register(array $data): int
    {
        return $this->user->create($data);
    }
}