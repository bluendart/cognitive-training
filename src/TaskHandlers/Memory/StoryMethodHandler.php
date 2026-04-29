<?php

namespace App\TaskHandlers\Memory;

use App\TaskHandlers\AbstractTaskHandler;
use InvalidArgumentException;

/**
 * Обработчик задания «Метод историй» (Story Method).
 *
 * Пользователю предлагается запомнить список слов, создав абсурдную историю,
 * в которой каждое слово логически связывается со следующим.
 * На лёгком уровне показывается готовая история, на среднем и сложном
 * пользователь может придумать свою собственную (она нигде не сохраняется,
 * но помогает запомнить).
 *
 * Задание поддерживает три уровня сложности (easy, medium, hard),
 * которые влияют на количество слов, а также позволяет пользователю
 * задать собственный набор слов.
 */
class StoryMethodHandler extends AbstractTaskHandler
{
    /** @return string Идентификатор типа задания */
    public function getTypeName(): string
    {
        return 'story_method';
    }

    /** @return string Человекочитаемое название */
    public function getDisplayName(): string
    {
        return 'Метод историй';
    }

    /** @return string Краткое описание техники */
    public function getDescription(): string
    {
        return 'Запоминание списка слов через создание абсурдной истории.';
    }

    /**
     * Схема полей редактора в админке.
     *
     * @return array
     */
    public function getEditorSchema(): array
    {
        return [
            'background_image' => [
                'type'  => 'image',
                'label' => 'Фоновое изображение'
            ],
            'max_level' => [
                'type'  => 'number',
                'label' => 'Максимальный уровень',
                'min'   => 1,
                'step'  => 1,
                'hint'  => 'Минимальный размер банка: <span id="min-words-hint">8</span>'
            ],
            'instruction_page2' => [
                'type'  => 'text',
                'label' => 'Инструкция на второй странице',
                'rows'  => 3
            ],
            'example_story' => [
                'type'  => 'text',
                'label' => 'Готовая история (для лёгкого уровня)',
                'rows'  => 5
            ],
            'word_bank' => [
                'type'       => 'list',          // каждое слово на отдельной строке
                'label'      => 'Банк слов',
                'item_label' => 'слово',
                'hint'       => 'По одному слову на строку. Минимум слов: <span id="min-words-hint">8</span>'
            ]
        ];
    }

    /**
     * Валидация и нормализация контента, введённого администратором.
     *
     * Проверяет, что:
     * - max_level >= 1,
     * - банк слов содержит достаточно элементов (8 + 2 * maxLevel).
     *
     * @param array $rawContent Сырые данные из формы
     * @return array Нормализованные данные
     * @throws InvalidArgumentException При ошибках валидации
     */
    public function validateAndNormalizeContent(array $rawContent): array
    {
        $content = [];
        $content['background_image'] = trim($rawContent['background_image'] ?? '');

        $maxLevel = (int)($rawContent['max_level'] ?? 0);
        if ($maxLevel < 1) {
            throw new InvalidArgumentException('Максимальный уровень должен быть не менее 1.');
        }
        $content['max_level'] = $maxLevel;

        $content['instruction_page2'] = trim($rawContent['instruction_page2'] ?? '');
        $content['example_story']     = trim($rawContent['example_story'] ?? '');

        // Слова разделяются переводами строк, пустые строки удаляются
        $words = array_filter(array_map('trim', explode("\n", $rawContent['word_bank'] ?? '')));
        $requiredWords = 8 + 2 * $maxLevel;
        if (count($words) < $requiredWords) {
            throw new InvalidArgumentException("Минимальное количество слов: $requiredWords");
        }
        $content['word_bank'] = array_values($words);

        return $content;
    }

    /** @return bool Задание поддерживает выбор сложности */
    public function supportsDifficultySelection(): bool { return true; }

    /** @return bool Поддерживается ввод собственных слов */
    public function supportsCustomWords(): bool { return true; }

    /**
     * Количество слов для запоминания в зависимости от сложности и уровня.
     *
     * - easy/medium: 5 + 2 * уровень,
     * - hard:        8 + 2 * уровень.
     *
     * @param array $task        Данные задания
     * @param array $sessionData Текущие сессионные данные
     * @return int Количество слов
     */
    public function getRequiredWordsCount(array $task, array $sessionData): int
    {
        $difficulty   = $sessionData['difficulty'] ?? 'easy';
        $currentLevel = (int)($sessionData['current_level'] ?? 0);
        return ($difficulty === 'hard') ? 8 + 2 * $currentLevel : 5 + 2 * $currentLevel;
    }

    // ---------------------------------------------------------------
    //   getStudyData – чистая логика, без HTML
    // ---------------------------------------------------------------

    /**
     * Собирает все данные, необходимые для фазы study.
     *
     * Определяет список слов (пользовательский или случайный из банка),
     * а также пример истории для лёгкого уровня.
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Ссылка на сессионные данные
     * @return array Ассоциативный массив с ключами title, words, example_story и др.
     */
    public function getStudyData(array $task, array &$sessionData): array
    {
        $content      = json_decode($task['content'], true);
        $difficulty   = $sessionData['difficulty'] ?? 'easy';
        $currentLevel = (int)($sessionData['current_level'] ?? 0);
        $reward       = match ($difficulty) {
            'easy'   => 5,
            'medium' => 10,
            'hard'   => 15,
            default  => 0
        };

        $words = $this->getStudyWords($task, $sessionData);

        return [
            'title'            => $task['title'],
            'prompt'           => $task['prompt'],
            'difficulty'       => $difficulty,
            'level'            => $currentLevel,
            'reward'           => $reward,
            'background_image' => $content['background_image'] ?? '',
            'words'            => $words,
            'example_story'    => $content['example_story'] ?? '',
            'hasCustomWords'   => !empty($sessionData['custom_words']),
            'requiredCount'    => count($words),
        ];
    }

    // ---------------------------------------------------------------
    //   renderStudy – превращает данные в HTML
    // ---------------------------------------------------------------

    /**
     * Генерирует HTML-код для фазы study.
     *
     * На лёгком уровне дополнительно выводит готовую историю-подсказку.
     * На среднем/сложном предлагает поле для своей истории (несохраняемой).
     *
     * @param array $task Данные задания
     * @param array $data Данные, возвращённые getStudyData()
     * @return string HTML-разметка
     */
    public function renderStudy(array $task, array $data): string
    {
        ob_start();
        ?>
        <!-- Информационная шапка задания -->
        <div class="card task-info">
            <h1><?= e($data['title']) ?></h1>
            <p><strong>Сложность:</strong> <?= e($data['difficulty']) ?></p>
            <p><strong>Уровень:</strong> <?= $data['level'] ?></p>
            <p><strong>Награда:</strong> <?= $data['reward'] ?> <img src="/assets/images/money.png" alt="монеты" class="coin-icon"></p>
            <?php if (!empty($data['prompt'])): ?>
                <div class="task-description"><?= nl2br(safeHtml($data['prompt'])) ?></div>
            <?php endif; ?>
        </div>

        <!-- Фоновое изображение (если задано) -->
        <?php if (!empty($data['background_image'])): ?>
            <div class="card" style="text-align:center;">
                <img src="<?= e($data['background_image']) ?>" alt="Фон" style="max-width:600px; width:100%; border-radius:12px;">
            </div>
        <?php endif; ?>

        <!-- Форма ввода собственных слов (если ещё не введены) -->
        <?php if ($this->supportsCustomWords() && !$data['hasCustomWords']): ?>
            <div class="card">
                <h3>Или введите свои слова (через запятую, ровно <?= $data['requiredCount'] ?>):</h3>
                <form method="post">
                    <input type="hidden" name="phase" value="set_custom_words">
                    <textarea name="custom_words" rows="2" placeholder="трава, здание, кипяток..."></textarea>
                    <button type="submit" class="button">Использовать свои слова</button>
                </form>
            </div>
        <?php endif; ?>

        <!-- Готовая история (только на лёгком уровне) -->
        <?php if ($data['difficulty'] === 'easy' && !empty($data['example_story'])): ?>
            <div class="card" style="background: #fef9e7; border: 1px solid #f9e79f;">
                <h3>📖 История для запоминания</h3>
                <p><?= nl2br(e($data['example_story'])) ?></p>
            </div>
        <?php endif; ?>

        <!-- Поле для своей истории (средний / сложный уровень) -->
        <?php if ($data['difficulty'] !== 'easy'): ?>
            <div class="card">
                <h3>Придумайте абсурдную историю из этих слов</h3>
                <textarea id="user-story" rows="4" placeholder="Ваша история..." style="width:100%;"></textarea>
                <p style="font-size:14px; color:#667085;">Это необязательно, но помогает запомнить.</p>
            </div>
        <?php endif; ?>

        <!-- Список слов для запоминания -->
        <div class="card">
            <h3>Слова для запоминания:</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; margin: 20px 0;">
                <?php foreach ($data['words'] as $i => $word): ?>
                    <div style="background: #f0f4ff; border: 1px solid #cfd6e4; border-radius: 12px; padding: 12px 16px; text-align: center; font-size: 16px;">
                        <span style="color:#1f3c88; font-weight:bold;"><?= $i + 1 ?>.</span> <?= e($word) ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <!-- Кнопка перехода к припоминанию -->
            <form method="post">
                <input type="hidden" name="phase" value="go_recall">
                <button type="submit" class="button">Я запомнил</button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    // ---------------------------------------------------------------
    //   renderPhase – диспетчер фаз
    // ---------------------------------------------------------------

    /**
     * Главный метод рендеринга, вызываемый контроллером.
     *
     * Для фазы 'study' делегирует работу в getStudyData + renderStudy,
     * для остальных фаз вызывает renderPhaseLegacy.
     *
     * @param array $task
     * @param string $phase
     * @param array &$sessionData
     * @return string HTML-код фазы
     */
    public function renderPhase(array $task, string $phase, array &$sessionData): string
    {
        if ($phase === 'study') {
            $data = $this->getStudyData($task, $sessionData);
            return $this->renderStudy($task, $data);
        }

        return $this->renderPhaseLegacy($task, $phase, $sessionData);
    }

    // ---------------------------------------------------------------
    //   renderPhaseLegacy – recall, result, congratulations
    // ---------------------------------------------------------------

    /**
     * Рендеринг фаз recall, result и congratulations (старый код).
     *
     * @param array $task
     * @param string $phase
     * @param array &$sessionData
     * @return string
     */
    private function renderPhaseLegacy(array $task, string $phase, array &$sessionData): string
    {
        $content      = json_decode($task['content'], true);
        $userId       = $_SESSION['user']['id'] ?? null;
        $difficulty   = $sessionData['difficulty'] ?? 'easy';
        $currentLevel = (int)($sessionData['current_level'] ?? 0);
        $reward       = match ($difficulty) {
            'easy'   => 5,
            'medium' => 10,
            'hard'   => 15,
            default  => 0
        };

        $words = $this->getStudyWords($task, $sessionData);

        ob_start();

        if ($phase === 'recall') {
            // Фаза припоминания
            echo '<div class="card task-info">';
            echo '<h1>' . e($task['title']) . '</h1>';
            echo '<p><strong>Сложность:</strong> ' . e($difficulty) . '</p>';
            echo '<p><strong>Уровень:</strong> ' . $currentLevel . '</p>';
            if (!empty($content['instruction_page2'])) {
                echo '<div class="task-description">' . nl2br(e($content['instruction_page2'])) . '</div>';
            } else {
                echo '<p>Вспомните слова в том же порядке.</p>';
            }
            if (!empty($content['background_image'])) {
                echo '<div style="text-align:center; margin:20px 0;">';
                echo '<img src="' . e($content['background_image']) . '" alt="Фон" style="max-width:600px; width:100%; border-radius:12px;">';
                echo '</div>';
            }
            echo '</div>';

            // Строим список опций для лёгкого уровня
            $options = [];
            if ($difficulty === 'easy') {
                if (!empty($sessionData['custom_words'])) {
                    // Только свои слова
                    $options = $words;
                } else {
                    // Добавляем 3 случайных слова из банка, которых нет в текущем списке
                    $distractors = $this->getDistractors($task, $words, 3);
                    $options = array_merge($words, $distractors);
                }
                shuffle($options);
            }

            // Форма с полями для каждого слова
            echo '<div class="card"><form method="post"><input type="hidden" name="phase" value="check_answers">';
            echo '<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; margin: 20px 0;">';
            for ($i = 0; $i < count($words); $i++) {
                $num = $i + 1;
                echo '<div style="background: #f0f4ff; border: 1px solid #cfd6e4; border-radius: 12px; padding: 12px 16px;">';
                echo '<div style="margin-bottom: 6px;"><strong>' . $num . '.</strong></div>';
                if ($difficulty === 'easy') {
                    // Выпадающий список
                    echo '<select name="answers[' . $i . ']" required style="width:100%;">';
                    echo '<option value="">-- выберите --</option>';
                    foreach ($options as $opt) {
                        echo '<option value="' . e($opt) . '">' . e($opt) . '</option>';
                    }
                    echo '</select>';
                } else {
                    // Текстовое поле
                    echo '<input type="text" name="answers[' . $i . ']" required style="width:100%;">';
                }
                echo '</div>';
            }
            echo '</div>';
            echo '<button type="submit" class="button">Проверить</button></form>';

            // Кнопка подсказки (доступна на лёгком и среднем)
            if ($userId && in_array($difficulty, ['easy', 'medium'])) {
                echo '<div style="margin-top:10px; text-align:center;">';
                echo '<button type="button" class="button button-secondary" onclick="getHint(' . $task['id'] . ')">Подсказка (5 монет)</button>';
                echo '<div id="hint-box" style="margin-top:10px;"></div>';
                echo '</div>';
            }
            echo '</div>';

        } elseif ($phase === 'result' && isset($sessionData['results'])) {
            // Показ результата
            $results = $sessionData['results'];
            $correct = count(array_filter($results, fn($r) => $r['is_correct']));
            echo '<h3>Результат: ' . $correct . ' из ' . count($results) . '</h3>';
            foreach ($results as $idx => $r) {
                echo '<div class="' . ($r['is_correct'] ? 'success' : 'error') . '">';
                echo '<strong>' . ($idx + 1) . '.</strong> ваш ответ "' . e($r['user_answer']) . '" (правильно: ' . e($r['correct']) . ')';
                echo '</div>';
            }
            echo '<form method="post"><input type="hidden" name="phase" value="restart"><button type="submit" class="button button-secondary">Пройти заново</button></form>';

        } elseif ($phase === 'congratulations') {
            // Поздравление с возможностью повысить уровень
            $nextLevel  = $currentLevel + 1;
            $maxLevel   = (int)($content['max_level'] ?? 1);
            $canLevelUp = $nextLevel <= $maxLevel;
            echo '<div class="card" style="text-align:center;">';
            echo '<h2>Поздравляем!</h2><p>Вы прошли сложный уровень ' . $currentLevel . '!</p>';
            if ($canLevelUp) {
                echo '<p>Можно перейти на уровень ' . $nextLevel . '.</p>';
                echo '<form method="post" style="display:inline-block; margin:10px;"><input type="hidden" name="phase" value="level_up"><button type="submit" class="button">Перейти на следующий уровень</button></form>';
            } else {
                echo '<p>Вы достигли максимального уровня!</p>';
            }
            echo '<form method="post" style="display:inline-block; margin:10px;"><input type="hidden" name="phase" value="stay"><button type="submit" class="button button-secondary">Остаться</button></form>';
            echo '</div>';
        }

        return ob_get_clean();
    }

    // ---------------------------------------------------------------
    //   processAnswer – проверка ответов
    // ---------------------------------------------------------------

    /**
     * Сравнивает введённые пользователем слова с исходным списком.
     *
     * Сравнение регистронезависимое.
     *
     * @param array $task        Данные задания
     * @param array $userInput   POST-данные (массив answers)
     * @param array &$sessionData Сессионные данные
     * @return array Результаты проверки
     */
    public function processAnswer(array $task, array $userInput, array &$sessionData): array
    {
        $words        = $this->getStudyWords($task, $sessionData);
        $results      = [];
        $correctCount = 0;

        foreach ($words as $i => $correctWord) {
            $userAns   = trim($userInput['answers'][$i] ?? '');
            $isCorrect = mb_strtolower($userAns) === mb_strtolower($correctWord);
            if ($isCorrect) {
                $correctCount++;
            }
            $results[] = [
                'prompt'      => ($i + 1) . '.',
                'correct'     => $correctWord,
                'user_answer' => $userAns,
                'is_correct'  => $isCorrect,
            ];
        }

        return [
            'results'      => $results,
            'correctCount' => $correctCount,
            'total'        => count($words)
        ];
    }

    /** @return array Начальное состояние сессии */
    public function initializeSessionData(array $task): array
    {
        return [
            'used_words'    => [],
            'study_words'   => [],
            'difficulty'    => null,
            'custom_words'  => null,
            'current_level' => 0,
        ];
    }

    /**
     * Подсказка — список слов в правильном порядке.
     *
     * @param array $task
     * @param array &$sessionData
     * @return string Текст подсказки
     */
    public function getHint(array $task, array &$sessionData): ?string
    {
        $words = $this->getStudyWords($task, $sessionData);
        return 'Слова по порядку: ' . implode(', ', $words);
    }

    /**
     * Разбирает пользовательские слова, введённые через запятую.
     *
     * @param string $raw Строка, например "трава, здание, кипяток"
     * @return array Индексированный массив слов
     */
    public function parseCustomItems(string $raw): array
    {
        $words = array_filter(array_map('trim', explode(',', $raw)));
        return array_values($words);
    }

    // ---------------------------------------------------------------
    //   Внутренние методы
    // ---------------------------------------------------------------

    /**
     * Возвращает актуальный список слов для отображения/проверки.
     *
     * Приоритет:
     * 1) пользовательские слова (если заданы),
     * 2) уже сгенерированные слова в сессии,
     * 3) новый случайный набор из банка слов задания.
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Сессионные данные
     * @return array Индексированный массив слов
     */
    private function getStudyWords(array $task, array &$sessionData): array
    {
        if (!empty($sessionData['custom_words'])) {
            return $sessionData['custom_words'];
        }
        if (!empty($sessionData['study_words'])) {
            return $sessionData['study_words'];
        }

        // Генерируем новый случайный набор из банка
        $content  = json_decode($task['content'], true);
        $count    = $this->getRequiredWordsCount($task, $sessionData);
        $bank     = $content['word_bank'];
        shuffle($bank);
        $selected = array_slice($bank, 0, $count);

        // Сохраняем, чтобы при повторных запросах список не менялся
        $sessionData['study_words'] = $selected;
        $sessionData['used_words']  = $selected;
        return $selected;
    }

    /**
     * Возвращает указанное количество дистракторов — слов из банка,
     * которые не входят в текущий список.
     *
     * Используется для построения выпадающего списка на лёгком уровне.
     *
     * @param array $task         Данные задания
     * @param array $excludeWords Слова текущего списка (их нельзя использовать)
     * @param int   $count        Желаемое количество дистракторов
     * @return array Массив слов-дистракторов
     */
    private function getDistractors(array $task, array $excludeWords, int $count = 3): array
    {
        $content   = json_decode($task['content'], true);
        $bank      = $content['word_bank'] ?? [];
        $available = array_diff($bank, $excludeWords);
        if (count($available) < $count) {
            return array_values($available);           // если не хватает, возвращаем сколько есть
        }
        shuffle($available);
        return array_slice($available, 0, $count);
    }
}