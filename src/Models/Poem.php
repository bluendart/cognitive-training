<?php

namespace App\Models;

use PDO;

/**
 * Модель для работы со стихотворениями пользователя.
 *
 * Предоставляет CRUD‑операции и методы обновления прогресса.
 */
class Poem
{
    /** @var PDO Активное соединение с базой данных */
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Получить все стихотворения пользователя, отсортированные от новых к старым.
     *
     * @param int $userId ID пользователя
     * @return array Массив стихотворений
     */
    public function getUserPoems(int $userId): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM user_poems WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Найти одно стихотворение по его ID и ID владельца.
     *
     * @param int $id     ID стихотворения
     * @param int $userId ID пользователя (владельца)
     * @return array|null Данные стихотворения или null, если не найдено
     */
    public function findById(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM user_poems WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        $poem = $stmt->fetch(PDO::FETCH_ASSOC);
        return $poem ?: null;
    }

    /**
     * Создать новое стихотворение.
     *
     * @param int    $userId          ID пользователя
     * @param string $title           Название
     * @param string $content         Текст стихотворения (строфы разделены пустой строкой)
     * @param int    $totalStanzas    Общее количество строф
     * @param int    $stanzasPerDay   Ежедневная норма строф (по умолчанию 1)
     * @return int ID созданного стихотворения
     */
    public function create(int $userId, string $title, string $content, int $totalStanzas, int $stanzasPerDay = 1): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO user_poems (user_id, title, content, total_stanzas, current_stanza, stanzas_per_day)
             VALUES (:user_id, :title, :content, :total_stanzas, 0, :stanzas_per_day)"
        );
        $stmt->execute([
            ':user_id'         => $userId,
            ':title'           => $title,
            ':content'         => $content,
            ':total_stanzas'   => $totalStanzas,
            ':stanzas_per_day' => $stanzasPerDay,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Обновить прогресс стихотворения: сдвинуть current_stanza и зафиксировать дату последней тренировки.
     *
     * @param int $poemId          ID стихотворения
     * @param int $newCurrentStanza Новый номер последней выученной строфы
     */
    public function updateProgress(int $poemId, int $newCurrentStanza): void
    {
        $this->pdo->prepare("UPDATE user_poems SET current_stanza = ?, last_practiced_at = NOW() WHERE id = ?")
            ->execute([$newCurrentStanza, $poemId]);
    }

    /**
     * Полностью обновить текст и название стихотворения (с пересчётом total_stanzas).
     *
     * @param int    $id      ID стихотворения
     * @param int    $userId  ID владельца (для безопасности)
     * @param string $title   Новое название
     * @param string $content Новый текст (строфы через пустую строку)
     */
    public function update(int $id, int $userId, string $title, string $content): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE user_poems SET title = :title, content = :content, total_stanzas = :total_stanzas WHERE id = :id AND user_id = :user_id"
        );
        $stanzas = preg_split('/\n\s*\n/', trim($content));
        $totalStanzas = count($stanzas);

        $stmt->execute([
            ':title'         => $title,
            ':content'       => $content,
            ':total_stanzas' => $totalStanzas,
            ':id'            => $id,
            ':user_id'       => $userId,
        ]);
    }

    /**
     * Удалить стихотворение (только своё).
     *
     * @param int $id     ID стихотворения
     * @param int $userId ID владельца
     */
    public function delete(int $id, int $userId): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM user_poems WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
    }
}