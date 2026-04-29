<?php

/**
 * Персональная сводка пользователя.
 * Возвращает массив с общим числом попыток, успешных, заработанных монет и т.д.
 */
function getPersonalAttemptStats(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) as total_attempts,
                SUM(earned_coins) as total_coins,
                SUM(is_correct) as successful,
                COUNT(DISTINCT task_id) as unique_tasks
         FROM task_attempts
         WHERE user_id = ?"
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $total = (int)$row['total_attempts'];
    $success = (int)$row['successful'];
    $successRate = $total > 0 ? round($success / $total * 100, 1) : 0;
    return [
        'total_attempts' => $total,
        'successful' => $success,
        'total_coins' => (int)$row['total_coins'],
        'unique_tasks' => (int)$row['unique_tasks'],
        'success_rate' => $successRate,
    ];
}

/**
 * Попытки по дням/месяцам/неделям для одного пользователя.
 * Используется для построения графиков.
 */
function getAttemptsOverTime(PDO $pdo, int $userId, string $period = 'monthly', ?string $start = null, ?string $end = null): array
{
    $group = match ($period) {
        'weekly' => '%Y-%u',
        'monthly' => '%Y-%m',
        'daily' => '%Y-%m-%d',
        default => '%Y-%m',
    };
    $sql = "SELECT DATE_FORMAT(completed_at, '$group') as period,
                   COUNT(*) as count,
                   SUM(is_correct) as successful
            FROM task_attempts
            WHERE user_id = ? AND completed_at IS NOT NULL";
    $params = [$userId];
    if ($start) {
        $sql .= " AND completed_at >= ?";
        $params[] = $start;
    }
    if ($end) {
        $sql .= " AND completed_at <= ?";
        $params[] = $end;
    }
    $sql .= " GROUP BY period ORDER BY period";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Популярность модулей – количество попыток.
 */
function getModulePopularity(PDO $pdo, ?string $start = null, ?string $end = null): array
{
    $sql = "SELECT m.title as module_title, COUNT(ta.id) as attempt_count
            FROM task_attempts ta
            JOIN tasks t ON ta.task_id = t.id
            JOIN modules m ON t.module_id = m.id";
    $params = [];
    if ($start) {
        $sql .= " WHERE ta.completed_at >= ?";
        $params[] = $start;
        if ($end) {
            $sql .= " AND ta.completed_at <= ?";
            $params[] = $end;
        }
    } elseif ($end) {
        $sql .= " WHERE ta.completed_at <= ?";
        $params[] = $end;
    }
    $sql .= " GROUP BY m.id ORDER BY attempt_count DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Ранг пользователя по количеству попыток (чем меньше число, тем лучше).
 */
function getUserRankByAttempts(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*) + 1
        FROM (
            SELECT user_id, COUNT(*) as cnt
            FROM task_attempts
            GROUP BY user_id
        ) as sub
        WHERE cnt > (SELECT COUNT(*) FROM task_attempts WHERE user_id = ?)
    ");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Общее количество пользователей в системе.
 */
function getTotalUsers(PDO $pdo): int
{
    return (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
}

/**
 * Ранг по монетам (суммарно заработанным).
 */
function getUserRankByCoins(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*) + 1
        FROM (
            SELECT user_id, SUM(earned_coins) as total_coins
            FROM task_attempts
            GROUP BY user_id
        ) as sub
        WHERE total_coins > (SELECT COALESCE(SUM(earned_coins),0) FROM task_attempts WHERE user_id = ?)
    ");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Ранг по числу успешных попыток.
 */
function getUserRankBySuccess(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*) + 1
        FROM (
            SELECT user_id, SUM(is_correct) as success_cnt
            FROM task_attempts
            GROUP BY user_id
        ) as sub
        WHERE success_cnt > (SELECT COALESCE(SUM(is_correct),0) FROM task_attempts WHERE user_id = ?)
    ");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Успешность каждого задания (средний % правильных ответов).
 */
function getTaskSuccessRate(PDO $pdo, ?string $start = null, ?string $end = null): array
{
    $sql = "SELECT t.title as task_title, 
                   COUNT(ta.id) as total,
                   SUM(ta.is_correct) as successful,
                   AVG(CASE WHEN ta.total_count > 0 THEN ta.correct_count / ta.total_count * 100 ELSE 0 END) as avg_score
            FROM task_attempts ta
            JOIN tasks t ON ta.task_id = t.id";
    $params = [];
    if ($start) {
        $sql .= " WHERE ta.completed_at >= ?";
        $params[] = $start;
        if ($end) {
            $sql .= " AND ta.completed_at <= ?";
            $params[] = $end;
        }
    } elseif ($end) {
        $sql .= " WHERE ta.completed_at <= ?";
        $params[] = $end;
    }
    $sql .= " GROUP BY t.id ORDER BY avg_score DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Сводка активности пользователей (для админа).
 */
function getUserActivitySummary(PDO $pdo, ?string $start = null, ?string $end = null): array
{
    $sql = "SELECT u.nickname, u.email, COUNT(ta.id) as attempts,
                   SUM(ta.earned_coins) as coins
            FROM task_attempts ta
            JOIN users u ON ta.user_id = u.id";
    $params = [];
    if ($start) {
        $sql .= " WHERE ta.completed_at >= ?";
        $params[] = $start;
        if ($end) {
            $sql .= " AND ta.completed_at <= ?";
            $params[] = $end;
        }
    } elseif ($end) {
        $sql .= " WHERE ta.completed_at <= ?";
        $params[] = $end;
    }
    $sql .= " GROUP BY u.id ORDER BY attempts DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Пересчитывает таблицу task_effectiveness.
 * Собирает агрегированные данные по всем заданиям и обновляет итоговую таблицу.
 */
function recalculateTaskEffectiveness(PDO $pdo): void
{
    $stmt = $pdo->query("SELECT id FROM tasks");
    $taskIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $sql = "INSERT INTO task_effectiveness (task_id, total_attempts, successful_attempts, avg_correct_percentage, avg_completion_time_seconds)
            SELECT 
                ta.task_id,
                COUNT(*) as total,
                SUM(ta.is_correct) as successful,
                AVG(CASE WHEN ta.total_count > 0 THEN ta.correct_count / ta.total_count * 100 ELSE 0 END) as avg_score,
                AVG(TIMESTAMPDIFF(SECOND, ta.started_at, ta.completed_at)) as avg_time
            FROM task_attempts ta
            WHERE ta.task_id = ?
            GROUP BY ta.task_id
            ON DUPLICATE KEY UPDATE
                total_attempts = VALUES(total_attempts),
                successful_attempts = VALUES(successful_attempts),
                avg_correct_percentage = VALUES(avg_correct_percentage),
                avg_completion_time_seconds = VALUES(avg_completion_time_seconds),
                last_calculated_at = NOW()";
    $update = $pdo->prepare($sql);
    foreach ($taskIds as $taskId) {
        $update->execute([$taskId]);
    }
}