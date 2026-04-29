<?php

namespace App\TaskHandlers\Memory;

use App\TaskHandlers\AbstractTaskHandler;
use InvalidArgumentException;

/**
 * Обработчик задания «Заучивание стихотворений».
 *
 * Этот обработчик является технической заглушкой, необходимой для регистрации
 * типа задания в системе (TaskHandlerRegistry). Реальная логика тренировки
 * стихов реализована вне обработчиков — в отдельных контроллерах
 * (poems.php, poem_practice.php) и сервисе PoemService.
 *
 * Методы renderPhase() и processAnswer() не вызываются, поэтому оставлены
 * пустыми. Валидация контента используется административной панелью при
 * создании/редактировании задания данного типа.
 */
class PoemMemorizationHandler extends AbstractTaskHandler
{
    /** @return string Идентификатор типа задания */
    public function getTypeName(): string
    {
        return 'poem_memorization';
    }

    /** @return string Человекочитаемое название */
    public function getDisplayName(): string
    {
        return 'Заучивание стихотворений';
    }

    /** @return string Краткое описание техники */
    public function getDescription(): string
    {
        return 'Пользователь добавляет своё стихотворение и учит его по строфам.';
    }

    /**
     * Схема полей редактора в админке.
     *
     * @return array
     */
    public function getEditorSchema(): array
    {
        return [
            'max_level' => [
                'type'  => 'number',
                'label' => 'Максимальный уровень',
                'min'   => 1,
                'step'  => 1,
                'hint'  => 'Влияет на количество строф, выдаваемых за раз'
            ],
            'instruction_page2' => [
                'type'  => 'text',
                'label' => 'Инструкция для страницы тренировки',
                'rows'  => 3
            ]
        ];
    }

    /**
     * Валидация и нормализация контента, введённого администратором.
     *
     * Проверяет, что max_level >= 1.
     *
     * @param array $rawContent Сырые данные из формы
     * @return array Нормализованные данные
     * @throws InvalidArgumentException При ошибках валидации
     */
    public function validateAndNormalizeContent(array $rawContent): array
    {
        $maxLevel = (int)($rawContent['max_level'] ?? 0);
        if ($maxLevel < 1) {
            throw new InvalidArgumentException('Максимальный уровень должен быть не менее 1.');
        }
        return [
            'max_level'         => $maxLevel,
            'instruction_page2' => trim($rawContent['instruction_page2'] ?? '')
        ];
    }

    /**
     * Не используется — логика стихов реализована отдельно.
     *
     * @param array $task
     * @param string $phase
     * @param array &$sessionData
     * @return string Всегда пустая строка
     */
    public function renderPhase(array $task, string $phase, array &$sessionData): string
    {
        return '';
    }

    /**
     * Не используется — проверка строф происходит в PoemService.
     *
     * @param array $task
     * @param array $userInput
     * @param array &$sessionData
     * @return array Всегда пустой массив
     */
    public function processAnswer(array $task, array $userInput, array &$sessionData): array
    {
        return [];
    }

    /** @return bool Заучивание стихов не поддерживает выбор сложности */
    public function supportsDifficultySelection(): bool
    {
        return false;
    }

    /** @return bool Пользовательские слова не используются */
    public function supportsCustomWords(): bool
    {
        return false;
    }
}