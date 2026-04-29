<?php
/**
 * Подключение к тестовой базе данных.
 *
 * Используется исключительно в unit‑тестах.
 * В отличие от db.php, не вызывает die(), а выбрасывает исключение,
 * чтобы PHPUnit мог корректно обработать ошибку.
 *
 * @return PDO
 * @throws RuntimeException при ошибке подключения
 */

$host     = 'localhost';
$dbname   = 'cognitive_training_test';       // отдельная база для тестов
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    return $pdo;
} catch (PDOException $e) {
    // В тестовом окружении лучше выбросить исключение,
    // чем аварийно завершать весь процесс
    throw new RuntimeException('Ошибка подключения к тестовой БД: ' . $e->getMessage());
}