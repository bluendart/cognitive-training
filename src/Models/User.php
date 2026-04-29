<?php

namespace App\Models;

use PDO;

/**
 * Модель для работы с таблицей пользователей.
 *
 * Используется сервисом AuthService при аутентификации и регистрации.
 */
class User
{
    /** @var PDO Активное соединение с базой данных */
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Найти пользователя по email.
     *
     * @param string $email Email пользователя
     * @return array|null Ассоциативный массив с данными пользователя или null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    /**
     * Проверить, существует ли пользователь с указанным email.
     *
     * @param string $email Email для проверки
     * @return bool true, если email уже зарегистрирован
     */
    public function emailExists(string $email): bool
    {
        return (bool) $this->findByEmail($email);
    }

    /**
     * Создать нового пользователя.
     *
     * Пароль хешируется алгоритмом PASSWORD_DEFAULT (bcrypt).
     * Новому пользователю назначается роль 'user' и нулевой баланс монет.
     *
     * @param array $data Ассоциативный массив с ключами:
     *                    last_name, first_name, nickname (опционально), email, password
     * @return int ID созданного пользователя
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO users (last_name, first_name, nickname, email, password_hash, role, coin_balance)
                VALUES (:last_name, :first_name, :nickname, :email, :password_hash, 'user', 0)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':last_name'     => $data['last_name'],
            ':first_name'    => $data['first_name'],
            ':nickname'      => $data['nickname'] ?? null,
            ':email'         => $data['email'],
            ':password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);
        return (int) $this->pdo->lastInsertId();
    }
}