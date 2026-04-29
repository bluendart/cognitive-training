<?php

namespace App\Services;

use App\Models\TaskAttempt;
use PDO;

/**
 * Сервис для расчёта статистики и рейтингов.
 *
 * Использует модель TaskAttempt для персональных сводок,
 * отчётов по популярности, успешности и активности.
 * Также предоставляет метод для вычисления индекса прогресса заданий.
 */
class StatisticsService
{
    /** @var TaskAttempt Модель для доступа к попыткам */
    private TaskAttempt $taskAttempt;

    /** @var PDO Активное соединение с БД */
    private PDO $pdo;

    /**
     * @param PDO $pdo Подключение к базе данных
     */
    public function __construct(PDO $pdo)
    {
        $this->pdo         = $pdo;
        $this->taskAttempt = new TaskAttempt($pdo);
    }

    /**
     * Персональная сводка пользователя: число попыток, успешность, монеты, уникальные задания.
     *
     * @param int $userId ID пользователя
     * @return array Ассоциативный массив с ключами:
     *               total_attempts, successful, total_coins, unique_tasks, success_rate
     */
    public function getPersonalStats(int $userId): array
    {
        $row         = $this->taskAttempt->getPersonalStats($userId);
        $total       = (int) ($row['total_attempts'] ?? 0);
        $success     = (int) ($row['successful'] ?? 0);
        $successRate = $total > 0 ? round($success / $total * 100, 1) : 0;

        return [
            'total_attempts' => $total,
            'successful'     => $success,
            'total_coins'    => (int) ($row['total_coins'] ?? 0),
            'unique_tasks'   => (int) ($row['unique_tasks'] ?? 0),
            'success_rate'   => $successRate,
        ];
    }

    /**
     * Попытки пользователя, сгруппированные по дням (для графика).
     *
     * @param int         $userId ID пользователя
     * @param string      $period Тип группировки ('daily', 'weekly', 'monthly')
     * @param string|null $start  Начальная дата
     * @param string|null $end    Конечная дата
     * @return array Массив записей с ключами period, count, successful
     */
    public function getAttemptsOverTime(int $userId, string $period = 'monthly', ?string $start = null, ?string $end = null): array
    {
        return $this->taskAttempt->getAttemptsOverTime($userId, $period, $start, $end);
    }

    /**
     * Ранг пользователя по общему количеству попыток (чем меньше число, тем выше место).
     *
     * @param int $userId ID пользователя
     * @return int Позиция в рейтинге (1 — лучший)
     */
    public function getUserRankByAttempts(int $userId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) + 1
            FROM (
                SELECT user_id, COUNT(*) as cnt
                FROM task_attempts
                GROUP BY user_id
            ) as sub
            WHERE cnt > (SELECT COUNT(*) FROM task_attempts WHERE user_id = ?)
        ");
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Ранг пользователя по числу успешных попыток.
     *
     * @param int $userId ID пользователя
     * @return int Позиция в рейтинге
     */
    public function getUserRankBySuccess(int $userId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) + 1
            FROM (
                SELECT user_id, SUM(is_correct) as success_cnt
                FROM task_attempts
                GROUP BY user_id
            ) as sub
            WHERE success_cnt > (SELECT COALESCE(SUM(is_correct),0) FROM task_attempts WHERE user_id = ?)
        ");
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Ранг пользователя по сумме заработанных монет.
     *
     * @param int $userId ID пользователя
     * @return int Позиция в рейтинге
     */
    public function getUserRankByCoins(int $userId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) + 1
            FROM (
                SELECT user_id, SUM(earned_coins) as total_coins
                FROM task_attempts
                GROUP BY user_id
            ) as sub
            WHERE total_coins > (SELECT COALESCE(SUM(earned_coins),0) FROM task_attempts WHERE user_id = ?)
        ");
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Общее количество зарегистрированных пользователей.
     *
     * @return int Число пользователей
     */
    public function getTotalUsers(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    }

    // ---------- Прокси‑методы к модели TaskAttempt (для админ-отчётов) ----------

    /**
     * Популярность модулей — количество попыток по каждому модулю.
     *
     * @param string|null $start Начальная дата
     * @param string|null $end   Конечная дата
     * @return array Массив с ключами module_title, attempt_count
     */
    public function getModulePopularity(?string $start = null, ?string $end = null): array
    {
        return $this->taskAttempt->getModulePopularity($start, $end);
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
        return $this->taskAttempt->getTaskSuccessRate($start, $end);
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
        return $this->taskAttempt->getUserActivitySummary($start, $end);
    }

    /**
     * Пересчитать агрегированные показатели эффективности для всех заданий.
     */
    public function recalculateEffectiveness(): void
    {
        $this->taskAttempt->recalculateEffectiveness();
    }

    /**
     * Получить готовые данные эффективности для отображения в админке.
     *
     * @return array Массив с полями title, task_id, total_attempts, successful_attempts,
     *               avg_correct_percentage, avg_completion_time_seconds
     */
    public function getEffectivenessData(): array
    {
        return $this->taskAttempt->getEffectivenessData();
    }

    /**
     * Средний коэффициент улучшения для каждого задания.
     *
     * Для каждого пользователя, сделавшего не менее $minAttempts попыток по заданию,
     * вычисляется отношение среднего процента успешности во второй половине попыток
     * к первой половине. Итоговый коэффициент — среднее арифметическое по всем
     * подходящим пользователям.
     *
     * @param int $minAttempts Минимальное число попыток для учёта пользователя (по умолчанию 3)
     * @return array Ассоциативный массив task_id => ['factor' => float, 'users' => int]
     */
    public function getTaskProgressIndex(int $minAttempts = 3): array
    {
        // Загружаем все попытки, отсортированные по дате
        $sql = "SELECT task_id, user_id, correct_count, total_count
                FROM task_attempts
                ORDER BY task_id, user_id, created_at ASC";
        $rows = $this->pdo->query($sql)->fetchAll(\PDO::FETCH_ASSOC);

        // Группируем по заданиям и пользователям
        $grouped = [];
        foreach ($rows as $row) {
            $tid = $row['task_id'];
            $uid = $row['user_id'];
            if (!isset($grouped[$tid])) {
                $grouped[$tid] = [];
            }
            if (!isset($grouped[$tid][$uid])) {
                $grouped[$tid][$uid] = [];
            }
            $grouped[$tid][$uid][] = $row;
        }

        $index = [];

        foreach ($grouped as $taskId => $users) {
            $factors   = [];   // коэффициенты улучшения всех подходящих пользователей
            $userCount = 0;

            foreach ($users as $uid => $attempts) {
                $total = count($attempts);
                if ($total < $minAttempts) {
                    continue;                    // недостаточно данных
                }

                // Делим пополам: первая половина — ранние попытки, вторая — поздние
                $mid   = intdiv($total, 2);
                $early = array_slice($attempts, 0, $mid);
                $late  = array_slice($attempts, $mid);

                // Средняя доля правильных ответов в первой половине
                $earlySum = 0;
                foreach ($early as $a) {
                    if ($a['total_count'] > 0) {
                        $earlySum += $a['correct_count'] / $a['total_count'];
                    }
                }
                $earlyAvg = count($early) > 0 ? $earlySum / count($early) : 0;

                // Средняя доля во второй половине
                $lateSum = 0;
                foreach ($late as $a) {
                    if ($a['total_count'] > 0) {
                        $lateSum += $a['correct_count'] / $a['total_count'];
                    }
                }
                $lateAvg = count($late) > 0 ? $lateSum / count($late) : 0;

                // Вычисляем коэффициент улучшения (late / early)
                if ($earlyAvg > 0) {
                    $factor    = round($lateAvg / $earlyAvg, 2);
                    $factors[] = $factor;
                    $userCount++;
                }
            }

            if ($userCount > 0) {
                $avgFactor = round(array_sum($factors) / $userCount, 2);
                $index[$taskId] = [
                    'factor' => $avgFactor,
                    'users'  => $userCount,
                ];
            }
        }

        return $index;
    }
}