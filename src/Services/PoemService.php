<?php

namespace App\Services;

use App\Models\Poem;
use PDO;

/**
 * Сервис для работы со стихотворениями.
 *
 * Содержит бизнес‑логику разбивки на строфы, проверки возможности тренировки,
 * сравнения ответов, начисления монет и управления ежедневной нормой строф.
 */
class PoemService
{
    /** @var Poem Модель для операций CRUD над стихотворениями */
    private Poem $poem;

    /** @var PDO Активное соединение с БД */
    private PDO $pdo;

    /**
     * @param PDO $pdo Подключение к базе данных
     */
    public function __construct(PDO $pdo)
    {
        $this->pdo  = $pdo;
        $this->poem = new Poem($pdo);
    }

    /**
     * Разбить текст стихотворения на строфы по пустым строкам.
     *
     * @param string $content Полный текст стихотворения
     * @return array Массив строф (каждая строфа обрезана от пробелов по краям)
     */
    public function splitStanzas(string $content): array
    {
        $stanzas = preg_split('/\n\s*\n/', trim($content));
        return array_map('trim', $stanzas);
    }

    /**
     * Проверить, можно ли тренироваться сегодня.
     *
     * Тренировка невозможна, если:
     * - все строфы уже выучены,
     * - дата последней тренировки совпадает с сегодняшней.
     *
     * @param array $poem Данные стихотворения из БД
     * @return bool true, если тренировку можно начать
     */
    public function canPracticeToday(array $poem): bool
    {
        $today = date('Y-m-d');
        if ($poem['current_stanza'] >= $poem['total_stanzas']) {
            return false;                      // всё выучено
        }
        if ($poem['last_practiced_at'] === $today) {
            return false;                      // уже тренировались сегодня
        }
        return true;
    }

    /**
     * Получить список новых строф, которые нужно изучить сегодня.
     *
     * Количество зависит от ежедневной нормы (stanzas_per_day) и текущего прогресса.
     *
     * @param array $poem Данные стихотворения
     * @return array Массив строк (текстов строф)
     */
    public function getNewStanzas(array $poem): array
    {
        $allStanzas    = $this->splitStanzas($poem['content']);
        $totalStanzas  = count($allStanzas);
        $currentStanza = (int) $poem['current_stanza'];
        $perDay        = (int) $poem['stanzas_per_day'];

        $newStanzas = [];
        if ($currentStanza < $totalStanzas) {
            $startIdx = $currentStanza;
            $endIdx   = min($startIdx + $perDay, $totalStanzas);
            for ($i = $startIdx; $i < $endIdx; $i++) {
                $newStanzas[] = $allStanzas[$i];
            }
        }
        return $newStanzas;
    }

    /**
     * Сравнить ответы пользователя с правильными строфами.
     *
     * Сравнение нестрогое — игнорируются все пробельные символы.
     *
     * @param array $newStanzas  Правильные строфы
     * @param array $userAnswers Ответы пользователя (индексированный массив)
     * @return bool true, если все строфы введены верно
     */
    public function checkStanzas(array $newStanzas, array $userAnswers): bool
    {
        foreach ($newStanzas as $idx => $correctText) {
            $userAns = trim($userAnswers[$idx] ?? '');
            // Удаляем все пробелы и сравниваем
            if (preg_replace('/\s+/', '', $userAns) !== preg_replace('/\s+/', '', $correctText)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Завершить тренировку: обновить прогресс стихотворения и начислить монеты.
     *
     * @param array $poem        Данные стихотворения
     * @param array $newStanzas  Выученные строфы
     * @param int   $userId      ID пользователя
     * @return int Заработанное количество монет
     */
    public function completePractice(array $poem, array $newStanzas, int $userId): int
    {
        if (empty($newStanzas)) {
            return 0;
        }

        // Сдвигаем прогресс
        $additionalStanzas = count($newStanzas);
        $newCurrentStanza  = (int) $poem['current_stanza'] + $additionalStanzas;
        $this->poem->updateProgress($poem['id'], $newCurrentStanza);

        // Начисляем монеты (5 за каждую выученную строфу)
        $earned = $additionalStanzas * 5;
        $this->pdo->prepare("UPDATE users SET coin_balance = coin_balance + ? WHERE id = ?")
            ->execute([$earned, $userId]);

        \logActivity($this->pdo, $userId, 'practice_poem', 'poem', $poem['id'], "Выучено строф: $additionalStanzas");

        return $earned;
    }

    /**
     * Списать монеты за подсказку.
     *
     * @param int $userId ID пользователя
     * @param int $cost   Стоимость подсказки (по умолчанию 15)
     * @return bool true, если списание прошло успешно (хватило монет)
     */
    public function deductCoinsForHint(int $userId, int $cost = 15): bool
    {
        $stmt = $this->pdo->prepare("SELECT coin_balance FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $balance = $stmt->fetchColumn();

        if ($balance < $cost) {
            return false;
        }

        $this->pdo->prepare("UPDATE users SET coin_balance = coin_balance - ? WHERE id = ?")
            ->execute([$cost, $userId]);
        \logActivity($this->pdo, $userId, 'use_hint', 'poem', $userId, 'Подсказка строфы за ' . $cost . ' монет');

        return true;
    }

    /**
     * Проверить, можно ли увеличить ежедневную норму строф.
     *
     * @param array $poem Данные стихотворения
     * @return bool true, если норма меньше максимальной (5)
     */
    public function canLevelUp(array $poem): bool
    {
        return (int) $poem['stanzas_per_day'] < 5;
    }

    /**
     * Увеличить ежедневную норму строф на 1 (не превышая 5).
     *
     * @param int $poemId ID стихотворения
     * @param int $userId ID пользователя (для логирования)
     * @return int Новая норма строф
     */
    public function levelUp(int $poemId, int $userId): int
    {
        // Читаем текущее значение
        $stmt = $this->pdo->prepare("SELECT stanzas_per_day FROM user_poems WHERE id = ?");
        $stmt->execute([$poemId]);
        $current = (int) $stmt->fetchColumn();

        if ($current >= 5) {
            return $current;                    // уже максимум
        }

        $new = $current + 1;
        $this->pdo->prepare("UPDATE user_poems SET stanzas_per_day = ? WHERE id = ?")
            ->execute([$new, $poemId]);

        \logActivity($this->pdo, $userId, 'poem_level_up', 'poem', $poemId, "stanzas_per_day: $current -> $new");

        return $new;
    }
}