<?php

namespace App\TaskHandlers;

use PDO;

/**
 * Абстрактный базовый класс для всех типов заданий.
 *
 * Определяет контракт, который должен реализовать каждый конкретный обработчик:
 * - метаданные (название, описание, схема редактора),
 * - валидация контента, введённого администратором,
 * - рендеринг всех фаз выполнения задания,
 * - обработка ответов пользователя.
 *
 * Также предоставляет необязательные методы с реализацией по умолчанию
 * (поддержка выбора сложности, собственных слов, встроенного таймера и т.д.).
 */
abstract class AbstractTaskHandler
{
    /** @var PDO Активное соединение с БД (внедряется через конструктор) */
    protected PDO $pdo;

    /**
     * @param PDO $pdo Подключение к базе данных
     */
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Строковый идентификатор типа задания (используется в БД и URL).
     * Примеры: 'memory_palace', 'schulte_table'.
     */
    abstract public function getTypeName(): string;

    /**
     * Человекочитаемое название типа задания для отображения в интерфейсе.
     */
    abstract public function getDisplayName(): string;

    /**
     * Краткое описание техники, показываемое на странице модуля.
     */
    abstract public function getDescription(): string;

    /**
     * Возвращает схему динамических полей редактора задания.
     *
     * Каждый элемент схемы описывает одно поле (image, number, text, list, …)
     * и используется JavaScript'ом для построения формы.
     */
    abstract public function getEditorSchema(): array;

    /**
     * Валидирует и нормализует контент, введённый администратором.
     *
     * @param array $rawContent Сырые данные из формы (content[...] и загруженные файлы)
     * @return array Нормализованный массив, готовый для сохранения в JSON
     * @throws \InvalidArgumentException При ошибках валидации
     */
    abstract public function validateAndNormalizeContent(array $rawContent): array;

    /**
     * Генерирует HTML для указанной фазы задания.
     *
     * @param array $task        Полные данные задания (из БД)
     * @param string $phase      Текущая фаза: 'study', 'recall', 'result', 'congratulations'
     * @param array &$sessionData Ссылка на сессионные данные задания (изменяется внутри)
     * @return string HTML-код для вывода
     */
    abstract public function renderPhase(array $task, string $phase, array &$sessionData): string;

    /**
     * Обрабатывает ответы пользователя и возвращает результаты.
     *
     * @param array $task        Данные задания
     * @param array $userInput   POST-данные от пользователя
     * @param array &$sessionData Сессионные данные задания (могут обновляться)
     * @return array Ассоциативный массив с ключами:
     *               'results'      — детали ответа (структура зависит от типа задания),
     *               'correctCount' — количество правильных ответов,
     *               'total'        — общее число элементов.
     */
    abstract public function processAnswer(array $task, array $userInput, array &$sessionData): array;

    // ---------------------------------------------------------------
    //   Методы с реализацией по умолчанию (можно переопределять)
    // ---------------------------------------------------------------

    /**
     * Инициализирует структуру сессионных данных для задания.
     *
     * @param array $task Данные задания
     * @return array Начальное состояние сессии (пустой массив по умолчанию)
     */
    public function initializeSessionData(array $task): array
    {
        return [];
    }

    /**
     * Поддерживает ли задание выбор уровня сложности пользователем.
     *
     * @return bool true, если перед началом нужно показать экран выбора сложности
     */
    public function supportsDifficultySelection(): bool
    {
        return false;
    }

    /**
     * Поддерживает ли задание ввод собственных слов/ассоциаций пользователем.
     */
    public function supportsCustomWords(): bool
    {
        return false;
    }

    /**
     * Сколько элементов (слов, цифр) требуется для текущей сессии.
     *
     * @param array $task        Данные задания
     * @param array $sessionData Текущие сессионные данные
     * @return int Количество элементов (по умолчанию 0)
     */
    public function getRequiredWordsCount(array $task, array $sessionData): int
    {
        return 0;
    }

    /**
     * Возвращает текст подсказки для текущего состояния задания.
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Сессионные данные (могут изменяться)
     * @return string|null Текст подсказки или null, если подсказка недоступна
     */
    public function getHint(array $task, array &$sessionData): ?string
    {
        return null;
    }

    /**
     * Разбирает строку, введённую пользователем, в массив элементов.
     *
     * @param string $raw Сырой текст (например, слова через запятую)
     * @return array Массив элементов (по умолчанию пустой)
     */
    public function parseCustomItems(string $raw): array
    {
        return [];
    }

    /**
     * Имеет ли задание собственный встроенный таймер (например, таблица Шульте).
     * Если true, контроллер будет ожидать elapsed_time в ответе пользователя.
     */
    public function hasBuiltInTimer(): bool
    {
        return false;
    }

    /**
     * Возвращает структуру данных для фазы study (без HTML).
     *
     * Конкретные обработчики должны переопределить этот метод,
     * чтобы отделить генерацию данных от рендеринга.
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Сессионные данные
     * @return array Ассоциативный массив с данными (по умолчанию ['words' => []])
     */
    public function getStudyData(array $task, array &$sessionData): array
    {
        return ['words' => []];
    }

    /**
     * Генерирует HTML для фазы study на основе данных.
     *
     * @param array $task Данные задания
     * @param array $data Данные, возвращённые getStudyData()
     * @return string HTML-код (по умолчанию пустая строка)
     */
    public function renderStudy(array $task, array $data): string
    {
        return '';
    }
}