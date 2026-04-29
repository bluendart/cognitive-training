<?php

namespace App\Models;

use PDO;

/**
 * Модель для работы с попытками выполнения заданий (task_attempts).
 *
 * Содержит методы для получения статистики, популярности,
 * сводок активности и пересчёта агрегированных метрик эффективности.
 */
class TaskAttempt
{
    /** @var PDO Активное соединение с базой данных */
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Получить агрегированную статистику для одного пользователя.
     *
     * @param int $userId ID пользователя
     * @return array Ассоциативный массив с ключами:
     *               total_attempts, total_coins, successful, unique_tasks
     */
    public function getPersonalStats(int $userId): array
    {
        $sql = "SELECT COUNT(*) as total_attempts,
                       SUM(earned_coins) as total_coins,
                       SUM(is_correct) as successful,
                       COUNT(DISTINCT task_id) as unique_tasks
                FROM task_attempts
                WHERE user_id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Попытки, сгруппированные по временному периоду.
     *
     * @param int         $userId ID пользователя
     * @param string      $period Тип периода: 'daily', 'weekly', 'monthly'
     * @param string|null $start  Начальная дата (Y-m-d)
     * @param string|null $end    Конечная дата (Y-m-d)
     * @return array Массив записей с ключами period, count, successful
     */
    public function getAttemptsOverTime(int $userId, string $period = 'monthly', ?string $start = null, ?string $end = null): array
    {
        // Формат группировки в зависимости от периода
        $group = match ($period) {
            'weekly'  => '%Y-%u',
            'monthly' => '%Y-%m',
            'daily'   => '%Y-%m-%d',
            default   => '%Y-%m',
        };
        $sql = "SELECT DATE_FORMAT(completed_at, '$group') as period,
                       COUNT(*) as count,
                       SUM(is_correct) as successful
                FROM task_attempts
                WHERE user_id = ? AND completed_at IS NOT NULL";
        $params = [$userId];
        // Добавляем фильтры по датам, если они заданы
        if ($start) {
            $sql .= " AND completed_at >= ?";
            $params[] = $start;
        }
        if ($end) {
            $sql .= " AND completed_at <= ?";
            $params[] = $end;
        }
        $sql .= " GROUP BY period ORDER BY period";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Популярность модулей — количество попыток по каждому модулю.
     *
     * @param string|null $start Начальная дата для фильтрации
     * @param string|null $end   Конечная дата для фильтрации
     * @return array Массив с ключами module_title и attempt_count
     */
    public function getModulePopularity(?string $start = null, ?string $end = null): array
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
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Успешность каждого задания — средний процент правильных ответов.
     *
     * @param string|null $start Начальная дата
     * @param string|null $end   Конечная дата
     * @return array Массив с ключами task_title, total, successful, avg_score
     */
    public function getTaskSuccessRate(?string $start = null, ?string $end = null): array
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
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Сводка активности пользователей для админки.
     *
     * @param string|null $start Начальная дата
     * @param string|null $end   Конечная дата
     * @return array Массив с ключами nickname, email, attempts, coins
     */
    public function getUserActivitySummary(?string $start = null, ?string $end = null): array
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
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Пересчитать агрегированные показатели эффективности для всех заданий.
     *
     * Собирает данные из task_attempts и сохраняет/обновляет их в таблице task_effectiveness.
     * Использует AVG(completion_time_seconds) для расчёта среднего времени выполнения.
     */
    public function recalculateEffectiveness(): void
    {
        $taskIds = $this->pdo->query("SELECT id FROM tasks")->fetchAll(\PDO::FETCH_COLUMN);
        $sql = "INSERT INTO task_effectiveness (task_id, total_attempts, successful_attempts, avg_correct_percentage, avg_completion_time_seconds)
                SELECT
                    ta.task_id,
                    COUNT(*) as total,
                    SUM(ta.is_correct) as successful,
                    AVG(CASE WHEN ta.total_count > 0 THEN ta.correct_count / ta.total_count * 100 ELSE 0 END) as avg_score,
                    AVG(ta.completion_time_seconds) as avg_time
                FROM task_attempts ta
                WHERE ta.task_id = ?
                GROUP BY ta.task_id
                ON DUPLICATE KEY UPDATE
                    total_attempts = VALUES(total_attempts),
                    successful_attempts = VALUES(successful_attempts),
                    avg_correct_percentage = VALUES(avg_correct_percentage),
                    avg_completion_time_seconds = VALUES(avg_completion_time_seconds),
                    last_calculated_at = NOW()";
        $stmt = $this->pdo->prepare($sql);
        foreach ($taskIds as $taskId) {
            $stmt->execute([$taskId]);
        }
    }

    /**
     * Получить готовые данные эффективности для отображения в админке.
     *
     * @return array Массив с ключами: title, task_id, total_attempts, successful_attempts,
     *               avg_correct_percentage, avg_completion_time_seconds
     */
    public function getEffectivenessData(): array
    {
        return $this->pdo->query("
            SELECT t.title, te.task_id, te.total_attempts, te.successful_attempts,
                   te.avg_correct_percentage, te.avg_completion_time_seconds
            FROM task_effectiveness te
            JOIN tasks t ON te.task_id = t.id
            ORDER BY te.total_attempts DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }
}