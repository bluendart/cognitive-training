<?php

/**
 * Приводит текст к нижнему регистру и сжимает пробелы.
 * Используется для нестрогого сравнения ответов пользователя с эталоном.
 */
function normalizeText(string $text): string
{
    $text = trim(mb_strtolower($text));
    $text = preg_replace('/\s+/u', ' ', $text);
    return $text;
}

/**
 * Является ли задание иностранным языком (проверка по типу).
 */
function isForeignTask(string $taskType): bool
{
    return in_array($taskType, ['foreign_given_associations', 'foreign_own_associations'], true);
}

/**
 * Является ли задание с собственными ассоциациями.
 */
function isOwnAssociationTask(string $taskType): bool
{
    return in_array($taskType, ['words_own_associations', 'foreign_own_associations'], true);
}

/**
 * Формирует массив результатов для заданий на ассоциации.
 * Сравнивает ответы пользователя с правильными и собирает подробности.
 */
function buildTaskResults(
    array $items,
    string $taskType,
    array $userAnswers,
    array $savedAssociations = []
): array {
    $results = [];

    foreach ($items as $index => $item) {
        // Правильный ответ зависит от типа задания
        $correct = isForeignTask($taskType)
            ? ($item['translation'] ?? '')
            : ($item['word'] ?? '');

        $userAnswer = trim($userAnswers[$index] ?? '');
        $isCorrect = normalizeText($userAnswer) === normalizeText($correct);

        // Текст подсказки для отображения в результате
        $prompt = isForeignTask($taskType)
            ? ($item['word'] ?? '')
            : (($taskType === 'words_given_associations')
                ? ($item['association'] ?? '')
                : 'Позиция ' . ($index + 1));

        $results[] = [
            'prompt'      => $prompt,
            'correct'     => $correct,
            'user_answer' => $userAnswer,
            'is_correct'  => $isCorrect,
            'association' => $savedAssociations[$index] ?? ($item['association'] ?? '')
        ];
    }

    return $results;
}

/**
 * Подсчитывает количество правильных ответов в массиве результатов.
 */
function countCorrectResults(array $results): int
{
    $count = 0;
    foreach ($results as $row) {
        if (!empty($row['is_correct'])) {
            $count++;
        }
    }
    return $count;
}