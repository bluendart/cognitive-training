<?php

namespace App\Services;

use App\Models\Task;
use App\TaskHandlers\AbstractTaskHandler;
use PDO;
use InvalidArgumentException;

/**
 * Сервис выполнения интерактивного задания.
 *
 * Управляет жизненным циклом одной попытки:
 * - инициализация и восстановление сессии,
 * - выбор сложности и пользовательских слов,
 * - проверка ответов и начисление монет,
 * - повышение уровня,
 * - получение подсказки.
 *
 * Тесно взаимодействует с конкретным обработчиком типа задания (AbstractTaskHandler).
 */
class TaskService
{
    /** @var PDO Активное соединение с БД */
    private PDO $pdo;

    /** @var Task Модель для получения данных задания */
    private Task $taskModel;

    /** @var AbstractTaskHandler Обработчик, реализующий логику конкретного типа задания */
    private AbstractTaskHandler $handler;

    /**
     * @param PDO                  $pdo     Подключение к БД
     * @param AbstractTaskHandler $handler Обработчик типа задания
     */
    public function __construct(PDO $pdo, AbstractTaskHandler $handler)
    {
        $this->pdo       = $pdo;
        $this->taskModel = new Task($pdo);
        $this->handler   = $handler;
    }

    /**
     * Инициализировать сессию задания.
     *
     * Если сессия только создана, заполняет её начальными значениями от обработчика.
     * Для авторизованного пользователя загружает сохранённый уровень из БД.
     *
     * @param int|null $userId      ID пользователя (null для гостя)
     * @param int      $taskId      ID задания
     * @param array    &$sessionData Ссылка на массив $_SESSION['task_X']
     */
    public function initSession(?int $userId, int $taskId, array &$sessionData): void
    {
        if (!isset($sessionData['initialized'])) {
            // Заполняем начальными значениями, которые определяет обработчик
            $sessionData = array_merge(
                $this->handler->initializeSessionData([]),
                ['initialized' => true]
            );
        }

        // Восстанавливаем сохранённый уровень из пользовательских настроек
        if ($userId !== null) {
            $stmt = $this->pdo->prepare(
                "SELECT current_level, custom_difficulty FROM user_task_settings WHERE user_id = ? AND task_id = ?"
            );
            $stmt->execute([$userId, $taskId]);
            $settings = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($settings) {
                $sessionData['current_level'] = (int) $settings['current_level'];
            }
        }
    }

    /**
     * Установить сложность задания и сбросить ранее сгенерированные слова.
     *
     * @param string   $difficulty  'easy', 'medium', 'hard'
     * @param int|null $userId      ID пользователя
     * @param int      $taskId      ID задания
     * @param array    &$sessionData Ссылка на сессию
     */
    public function setDifficulty(string $difficulty, ?int $userId, int $taskId, array &$sessionData): void
    {
        $sessionData['difficulty'] = $difficulty;
        // Сбрасываем данные, чтобы при следующем входе сгенерировались новые
        unset(
            $sessionData['used_words'],
            $sessionData['study_words'],
            $sessionData['custom_words'],
            $sessionData['study_items'],
            $sessionData['study_digits']
        );

        // Сохраняем выбранную сложность в БД
        if ($userId !== null) {
            $stmt = $this->pdo->prepare(
                "INSERT INTO user_task_settings (user_id, task_id, custom_difficulty) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE custom_difficulty = ?"
            );
            $stmt->execute([$userId, $taskId, $difficulty, $difficulty]);
        }
    }

    /**
     * Сохранить пользовательские слова/ассоциации, переданные в форму.
     *
     * @param string $rawInput     Сырой ввод от пользователя
     * @param array  $task         Данные задания
     * @param array  &$sessionData Ссылка на сессию
     * @throws InvalidArgumentException Если количество элементов не совпадает с требуемым
     */
    public function setCustomWords(string $rawInput, array $task, array &$sessionData): void
    {
        $customItems   = $this->handler->parseCustomItems($rawInput);
        $requiredCount = $this->handler->getRequiredWordsCount($task, $sessionData);

        if (count($customItems) !== $requiredCount) {
            throw new InvalidArgumentException("Необходимо ровно $requiredCount элементов");
        }

        // Заменяем ранее сгенерированные слова на пользовательские
        unset(
            $sessionData['used_words'],
            $sessionData['study_words'],
            $sessionData['study_items'],
            $sessionData['study_digits']
        );
        $sessionData['custom_words'] = $customItems;
    }

    /**
     * Проверить ответы пользователя, сохранить попытку и начислить монеты.
     *
     * @param array    $userInput    Данные из $_POST
     * @param array    $task         Данные задания (id, content, …)
     * @param array    &$sessionData Ссылка на сессию
     * @param int|null $userId       ID пользователя
     * @return array Ассоциативный массив с ключами:
     *               result, earned, message, nextPhase
     */
    public function processAnswer(array $userInput, array $task, array &$sessionData, ?int $userId): array
    {
        // Обработчик сравнивает ответы и возвращает результаты
        $result = $this->handler->processAnswer($task, $userInput, $sessionData);
        $sessionData['results']      = $result['results'];
        $sessionData['correctCount'] = $result['correctCount'];
        $sessionData['total']        = $result['total'];

        $earned  = 0;
        $message = '';

        if ($userId !== null) {
            $difficulty = $sessionData['difficulty'] ?? 'easy';
            $taskLevel  = (int) ($sessionData['current_level'] ?? 0);

            // Проверяем, получал ли пользователь уже награду за этот уровень/сложность
            $checkStmt = $this->pdo->prepare(
                "SELECT id FROM task_attempts
                 WHERE user_id = ? AND task_id = ? AND difficulty = ? AND task_level = ? AND is_correct = 1"
            );
            $checkStmt->execute([$userId, $task['id'], $difficulty, $taskLevel]);
            $alreadyEarned = (bool) $checkStmt->fetch();

            $correctCount = $sessionData['correctCount'] ?? 0;
            $total        = $sessionData['total'] ?? 0;
            $isCorrect    = ($correctCount === $total) ? 1 : 0;

            // Начисляем монеты только если ещё не получали за этот уровень
            if ($alreadyEarned) {
                $earned  = 0;
                $message = 'Вы уже получали награду за этот уровень сложности.';
            } else {
                $rewardCoin = match ($difficulty) {
                    'easy'   => 5,
                    'medium' => 10,
                    'hard'   => 15,
                    default  => 0,
                };
                $earned = $isCorrect ? $rewardCoin : 0;
            }

            // Время старта из сессии, затраченное время из ответа (если есть)
            $startedAt      = $sessionData['started_at'];
            $completionTime = isset($userInput['elapsed_time']) ? (int) round((float) $userInput['elapsed_time']) : null;

            try {
                $this->pdo->beginTransaction();

                // Сохраняем попытку в БД
                $insStmt = $this->pdo->prepare(
                    "INSERT INTO task_attempts
                        (user_id, task_id, attempt_number, user_answer, is_correct,
                         correct_count, total_count, earned_coins, difficulty, task_level,
                         started_at, completed_at, completion_time_seconds)
                     VALUES (?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)"
                );
                $insStmt->execute([
                    $userId,
                    $task['id'],
                    json_encode($sessionData['results']),
                    $isCorrect,
                    $correctCount,
                    $total,
                    $earned,
                    $difficulty,
                    $taskLevel,
                    $startedAt,
                    $completionTime,
                ]);

                // Если заработано > 0, обновляем баланс
                if ($earned > 0) {
                    $this->pdo->prepare("UPDATE users SET coin_balance = coin_balance + ? WHERE id = ?")
                        ->execute([$earned, $userId]);
                }

                // Логируем завершение задания
                \logActivity(
                    $this->pdo,
                    $userId,
                    'complete_task',
                    'task',
                    $task['id'],
                    "Результат: $correctCount/$total, сложность: $difficulty, уровень: $taskLevel"
                );

                $this->pdo->commit();

                $message = $earned > 0 ? "Поздравляем! Вы заработали $earned монет." : ($message ?: 'Результат сохранён.');
            } catch (\Exception $e) {
                $this->pdo->rollBack();
                $message = 'Ошибка сохранения.';
            }

            // Определяем, нужно ли показать экран поздравления (повышение уровня)
            $nextPhase = 'result';
            if ($isCorrect && $difficulty === 'hard') {
                $content      = json_decode($task['content'], true);
                $maxLevel     = (int) ($content['max_level'] ?? 0);
                $currentLevel = (int) ($sessionData['current_level'] ?? 0);
                if ($maxLevel > 0 && $currentLevel < $maxLevel) {
                    $nextPhase = 'congratulations';
                }
            }
        } else {
            $nextPhase = 'result';   // гость
        }

        return [
            'result'    => $result,
            'earned'    => $earned,
            'message'   => $message,
            'nextPhase' => $nextPhase,
        ];
    }

    /**
     * Повысить уровень задания (если позволяет max_level).
     *
     * @param array    $task         Данные задания (содержит id и content с max_level)
     * @param array    &$sessionData Ссылка на сессию
     * @param int|null $userId       ID пользователя
     * @return string Сообщение о новом уровне
     */
    public function levelUp(array $task, array &$sessionData, ?int $userId): string
    {
        $content      = json_decode($task['content'], true);
        $maxLevel     = (int) ($content['max_level'] ?? 1);
        $currentLevel = (int) ($sessionData['current_level'] ?? 0);
        $newLevel     = min($currentLevel + 1, $maxLevel);

        $sessionData['current_level'] = $newLevel;

        // Сохраняем новый уровень в БД
        if ($userId !== null) {
            $stmt = $this->pdo->prepare(
                "INSERT INTO user_task_settings (user_id, task_id, current_level) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE current_level = ?"
            );
            $stmt->execute([$userId, $task['id'], $newLevel, $newLevel]);
        }

        return "Уровень повышен до $newLevel!";
    }

    /**
     * Оставить уровень без изменений.
     *
     * @param array &$sessionData Ссылка на сессию
     * @return string Сообщение о текущем уровне
     */
    public function stayAtLevel(array &$sessionData): string
    {
        $level = $sessionData['current_level'] ?? 0;
        return "Вы остались на уровне $level.";
    }

    /**
     * Получить подсказку, списав 5 монет.
     *
     * @param array $task         Данные задания
     * @param array &$sessionData Ссылка на сессию (может использоваться обработчиком)
     * @param int   $userId       ID пользователя
     * @return array Ассоциативный массив с ключом 'hint' или 'error'
     */
    public function getHint(array $task, array &$sessionData, int $userId): array
    {
        $cost = 5;

        $stmt = $this->pdo->prepare("SELECT coin_balance FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $balance = $stmt->fetchColumn();

        if ($balance < $cost) {
            return ['error' => 'Недостаточно монет'];
        }

        // Списываем монеты
        $this->pdo->prepare("UPDATE users SET coin_balance = coin_balance - ? WHERE id = ?")
            ->execute([$cost, $userId]);
        $_SESSION['user']['coin_balance'] -= $cost;

        \logActivity($this->pdo, $userId, 'use_hint', 'task', $task['id'], "Потрачено $cost монет на подсказку");

        // Получаем текст подсказки от обработчика задания
        $hintText = $this->handler->getHint($task, $sessionData);

        return ['hint' => $hintText ?: 'Подсказка недоступна'];
    }
}