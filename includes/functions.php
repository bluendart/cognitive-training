<?php

/**
 * Безопасный вывод строки.
 * Экранирует HTML‑сущности, чтобы предотвратить XSS‑атаки.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Текущий авторизованный пользователь из сессии.
 * Возвращает null, если сессия не содержит данных о пользователе.
 */
function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Редирект на указанный URL и завершение скрипта.
 */
function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

/**
 * Запись действия в лог.
 * Фиксирует активность пользователя в таблице user_activity_log.
 */
function logActivity(
    PDO $pdo,
    int $userId,
    string $type,
    ?string $entityType = null,
    ?int $entityId = null,
    ?string $details = null
): void {
    $stmt = $pdo->prepare(
        "INSERT INTO user_activity_log (user_id, activity_type, entity_type, entity_id, details, ip_address, user_agent)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $userId,
        $type,
        $entityType,
        $entityId,
        $details,
        $_SERVER['REMOTE_ADDR'] ?? '',       // IP‑адрес пользователя
        $_SERVER['HTTP_USER_AGENT'] ?? ''    // браузер / устройство
    ]);
}

/**
 * Валидация email.
 * Возвращает массив ошибок (пустой, если email корректен).
 */
function validateEmail(string $email): array
{
    $errors = [];
    if ($email === '') {
        $errors[] = 'Email обязателен.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Некорректный формат email.';
    }
    return $errors;
}

/**
 * Проверка существования email в БД.
 * Используется при регистрации, чтобы не допустить дубликатов.
 */
function emailExists(PDO $pdo, string $email): bool
{
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    return (bool) $stmt->fetch();
}

/**
 * Валидация пароля.
 * Проверяет минимальную длину (8 символов) и наличие хотя бы одной буквы, цифры и спецсимвола.
 */
function validatePassword(string $password): array
{
    $errors = [];
    if (mb_strlen($password) < 8) {
        $errors[] = 'Пароль должен быть не менее 8 символов.';
    }
    if (!preg_match('/[a-zA-Zа-яА-ЯёЁ]/u', $password)) {
        $errors[] = 'Пароль должен содержать хотя бы одну букву.';
    }
    if (!preg_match('/\d/', $password)) {
        $errors[] = 'Пароль должен содержать хотя бы одну цифру.';
    }
    if (!preg_match('/[^a-zA-Zа-яА-ЯёЁ0-9\s]/u', $password)) {
        $errors[] = 'Пароль должен содержать хотя бы один специальный символ (например, !, @, #, $).';
    }
    return $errors;
}

/**
 * Проверка обязательных полей.
 * Принимает ассоциативный массив поле => значение и возвращает список имён незаполненных полей.
 */
function validateRequired(array $fields): array
{
    $missing = [];
    foreach ($fields as $name => $value) {
        if (trim((string) $value) === '') {
            $missing[] = $name;
        }
    }
    return $missing;
}

/**
 * Безопасный вывод строки с ограниченным набором HTML-тегов.
 * Разрешены: <b><i><u><strong><em><br><p><ul><li>
 * Все остальные теги удаляются, атрибуты удаляются.
 *
 * @param string|null $html Исходная строка с HTML
 * @return string Очищенная строка
 */
function safeHtml(?string $html): string
{
    if ($html === null) {
        return '';
    }
    // Удаляем все теги, кроме разрешённых
    $allowed = '<b><i><u><strong><em><br><p><ul><li>';
    return strip_tags($html, $allowed);
}