<?php
/**
 * Подключение к основной базе данных.
 *
 * Создаёт объект PDO с charset utf8mb4 и режимом исключений.
 * Возвращает готовый экземпляр PDO.
 * При ошибке подключения скрипт аварийно завершается с сообщением.
 *
 * @return PDO
 */

$host     = 'localhost';                     // адрес сервера MySQL
$dbname   = 'cognitive_training_db';         // имя рабочей базы данных
$username = 'root';                          // пользователь
$password = '';                              // пароль

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );
    // Устанавливаем режим обработки ошибок – выбрасывать исключения
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    return $pdo;
} catch (PDOException $e) {
    // Критическая ошибка – без БД приложение не работает
    die('Ошибка подключения к базе данных: ' . $e->getMessage());
}