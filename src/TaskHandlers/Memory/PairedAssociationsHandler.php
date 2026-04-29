<?php

namespace App\TaskHandlers\Memory;

use App\TaskHandlers\AbstractTaskHandler;

/**
 * Обработчик задания «Метод ассоциаций» (Paired Associations).
 *
 * Пользователю предлагается запомнить пары «слово — значение», опираясь
 * на готовую или придуманную самостоятельно ассоциацию.
 * На этапе припоминания нужно воспроизвести значение для каждого показанного слова.
 *
 * Задание поддерживает три уровня сложности (easy, medium, hard),
 * которые влияют на количество пар, а также позволяет пользователю
 * задать собственный набор троек (слово — значение — ассоциация).
 * На лёгком уровне ответ выбирается из выпадающего списка с дистракторами,
 * на среднем и сложном — вводится вручную.
 */
class PairedAssociationsHandler extends AbstractTaskHandler
{
    /** @return string Идентификатор типа задания */
    public function getTypeName(): string
    {
        return 'paired_associations';
    }

    /** @return string Человекочитаемое название */
    public function getDisplayName(): string
    {
        return 'Метод ассоциаций';
    }

    /** @return string Краткое описание техники */
    public function getDescription(): string
    {
        return 'Запоминание слов через готовые или собственные ассоциации.';
    }

    /**
     * Схема динамических полей редактора в админке.
     *
     * @return array
     */
    public function getEditorSchema(): array
    {
        return [
            'background_image' => ['type' => 'image', 'label' => 'Фоновое изображение'],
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
            'word_bank' => [
                'type'  => 'textarea',
                'label' => 'Банк слов (формат: слово - значение - ассоциация)',
                'rows'  => 8,
                'hint'  => 'По одной тройке на строку. Минимум слов: <span id="min-words-hint">8</span>'
            ]
        ];
    }

    /**
     * Разбирает пользовательские тройки, делегируя вызов приватному методу.
     *
     * @param string $raw Сырой текст, введённый пользователем
     * @return array Массив троек ['word', 'meaning', 'association']
     */
    public function parseCustomItems(string $raw): array
    {
        return $this->parseCustomWords($raw);
    }

    /**
     * Валидация и нормализация контента, введённого администратором.
     *
     * Проверяет, что:
     * - max_level >= 1,
     * - банк троек содержит достаточно элементов (8 + 2 * maxLevel),
     * - каждая строка соответствует формату «слово - значение - ассоциация».
     *
     * @param array $rawContent Сырые данные из формы
     * @return array Нормализованные данные
     * @throws \InvalidArgumentException При ошибках валидации
     */
    public function validateAndNormalizeContent(array $rawContent): array
    {
        $content = [];
        $content['background_image'] = trim($rawContent['background_image'] ?? '');

        $maxLevel = (int)($rawContent['max_level'] ?? 0);
        if ($maxLevel < 1) {
            throw new \InvalidArgumentException('Максимальный уровень должен быть не менее 1.');
        }
        $content['max_level'] = $maxLevel;

        $content['instruction_page2'] = trim($rawContent['instruction_page2'] ?? '');

        // Разбираем строки троек
        $rawLines = explode("\n", $rawContent['word_bank'] ?? '');
        $triplets = [];
        foreach ($rawLines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            // Делим строку по " - " (не более трёх частей)
            $parts = preg_split('/\s+-\s+/u', $line, 3);
            if (count($parts) !== 3) {
                throw new \InvalidArgumentException(
                    "Неверный формат в строке: $line. Ожидается: слово - значение - ассоциация"
                );
            }
            $triplets[] = [
                'word'        => trim($parts[0]),
                'meaning'     => trim($parts[1]),
                'association' => trim($parts[2])
            ];
        }

        $requiredWords = 8 + 2 * $maxLevel;
        if (count($triplets) < $requiredWords) {
            throw new \InvalidArgumentException("Минимальное количество троек: $requiredWords");
        }
        $content['word_bank'] = $triplets;

        return $content;
    }

    /** @return bool Задание поддерживает выбор сложности */
    public function supportsDifficultySelection(): bool
    {
        return true;
    }

    /** @return bool Поддерживается ввод собственных троек */
    public function supportsCustomWords(): bool
    {
        return true;
    }

    /**
     * Количество троек для запоминания в зависимости от сложности и уровня.
     *
     * - easy/medium: 5 + 2 * уровень,
     * - hard:        8 + 2 * уровень.
     *
     * @param array $task        Данные задания
     * @param array $sessionData Текущие сессионные данные
     * @return int Количество троек
     */
    public function getRequiredWordsCount(array $task, array $sessionData): int
    {
        $difficulty   = $sessionData['difficulty'] ?? 'easy';
        $currentLevel = (int)($sessionData['current_level'] ?? 0);
        return ($difficulty === 'hard') ? 8 + 2 * $currentLevel : 5 + 2 * $currentLevel;
    }

    // ---------------------------------------------------------------
    //   getStudyData – чистые данные, без HTML
    // ---------------------------------------------------------------

    /**
     * Собирает все данные, необходимые для фазы study.
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Ссылка на сессионные данные
     * @return array Ассоциативный массив с ключами title, items, difficulty и др.
     */
    public function getStudyData(array $task, array &$sessionData): array
    {
        $content      = json_decode($task['content'], true);
        $difficulty   = $sessionData['difficulty'] ?? 'easy';
        $currentLevel = (int)($sessionData['current_level'] ?? 0);

        $items = $this->getStudyItems($task, $sessionData);

        return [
            'title'            => $task['title'],
            'prompt'           => $task['prompt'],
            'difficulty'       => $difficulty,
            'level'            => $currentLevel,
            'reward'           => (int)$task['reward_coins'],
            'background_image' => $content['background_image'] ?? '',
            'items'            => $items,
            'hasCustomWords'   => !empty($sessionData['custom_words']),
            'requiredCount'    => count($items),
        ];
    }

    // ---------------------------------------------------------------
    //   renderStudy – HTML
    // ---------------------------------------------------------------

    /**
     * Генерирует HTML-код для фазы study.
     *
     * На сложном уровне ассоциация не показывается – пользователь должен
     * запомнить пары без дополнительной подсказки.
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

        <!-- Форма ввода собственных троек -->
        <?php if ($this->supportsCustomWords() && !$data['hasCustomWords']): ?>
            <div class="card">
                <h3>Или введите свои тройки (слово - значение - ассоциация), ровно <?= $data['requiredCount'] ?>:</h3>
                <form method="post">
                    <input type="hidden" name="phase" value="set_custom_words">
                    <textarea name="custom_words" rows="4" placeholder="яблоко - фрукт - красное на дереве..."></textarea>
                    <button type="submit" class="button">Использовать свой банк</button>
                </form>
            </div>
        <?php endif; ?>

        <!-- Карточки с тройками для запоминания -->
        <div class="card">
            <h3>Запомните пары:</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; margin: 20px 0;">
                <?php foreach ($data['items'] as $i => $item): ?>
                    <div style="background: #f0f4ff; border: 1px solid #cfd6e4; border-radius: 12px; padding: 12px 16px; font-size: 16px;">
                        <!-- Слово и его значение -->
                        <div style="color:#1f3c88; font-weight:bold; margin-bottom:4px;">
                            <?= $i + 1 ?>. <?= e($item['word']) ?> — <?= e($item['meaning']) ?>
                        </div>
                        <!-- На easy/medium показываем ассоциацию, на hard скрываем -->
                        <?php if ($data['difficulty'] !== 'hard'): ?>
                            <div style="color:#44506a; font-size:14px; line-height:1.4;">
                                <?= e($item['association']) ?>
                            </div>
                        <?php endif; ?>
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

        $items = $this->getStudyItems($task, $sessionData);

        ob_start();

        if ($phase === 'recall') {
            // Фаза припоминания значений
            echo '<div class="card task-info">';
            echo '<h1>' . e($task['title']) . '</h1>';
            echo '<p><strong>Сложность:</strong> ' . e($difficulty) . '</p>';
            echo '<p><strong>Уровень:</strong> ' . $currentLevel . '</p>';
            if (!empty($content['instruction_page2'])) {
                echo '<div class="task-description">' . nl2br(safeHtml($content['instruction_page2'])) . '</div>';
            } else {
                echo '<p>Вспомните значения слов.</p>';
            }
            if (!empty($content['background_image'])) {
                echo '<div style="text-align:center; margin:20px 0;">';
                echo '<img src="' . e($content['background_image']) . '" alt="Фон" style="max-width:600px; width:100%; border-radius:12px;">';
                echo '</div>';
            }
            echo '</div>';

            // Строим список опций для лёгкого уровня (с дистракторами)
            $options = [];
            if ($difficulty === 'easy') {
                $meanings = array_column($items, 'meaning');
                if (empty($sessionData['custom_words'])) {
                    // Добавляем 3 значения из банка, отсутствующие в текущем списке
                    $distractors = $this->getDistractors($task, $meanings, 3);
                    $options = array_merge($meanings, $distractors);
                } else {
                    $options = $meanings;
                }
                shuffle($options);
            }

            // Форма с полями для каждого слова
            echo '<div class="card"><form method="post"><input type="hidden" name="phase" value="check_answers">';
            echo '<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; margin: 20px 0;">';
            foreach ($items as $i => $item) {
                $num = $i + 1;
                echo '<div style="background: #f0f4ff; border: 1px solid #cfd6e4; border-radius: 12px; padding: 12px 16px;">';
                echo '<div style="margin-bottom: 6px;"><strong>' . $num . '. ' . e($item['word']) . '</strong></div>';
                if ($difficulty === 'easy') {
                    // Выпадающий список
                    echo '<select name="answers[' . $i . ']" required style="width:100%; max-width:100%;" title="' . e($item['word']) . '">';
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
                echo '<div style="margin-top:10px;">';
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
                echo '<strong>' . ($idx + 1) . '. ' . e($r['prompt']) . '</strong>: ваш ответ "' . e($r['user_answer']) . '" (правильно: ' . e($r['correct']) . ')';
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
     * Сравнивает введённые пользователем значения с правильными.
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
        $items = $this->getStudyItems($task, $sessionData);
        $results = [];
        $correctCount = 0;

        foreach ($items as $i => $item) {
            $userAns   = trim($userInput['answers'][$i] ?? '');
            $correct   = $item['meaning'];
            $isCorrect = mb_strtolower($userAns) === mb_strtolower($correct);
            if ($isCorrect) {
                $correctCount++;
            }
            $results[] = [
                'prompt'      => $item['word'],     // слово, для которого угадывали значение
                'correct'     => $correct,
                'user_answer' => $userAns,
                'is_correct'  => $isCorrect,
            ];
        }

        return [
            'results'      => $results,
            'correctCount' => $correctCount,
            'total'        => count($items),
        ];
    }

    /** @return array Начальное состояние сессии */
    public function initializeSessionData(array $task): array
    {
        return [
            'used_items'    => [],
            'study_items'   => [],
            'difficulty'    => null,
            'custom_words'  => null,
            'current_level' => 0,
        ];
    }

    /**
     * Подсказка — цепочка «слово → ассоциация» для всех текущих пар.
     *
     * @param array $task
     * @param array &$sessionData
     * @return string Текст подсказки
     */
    public function getHint(array $task, array &$sessionData): ?string
    {
        $items = $this->getStudyItems($task, $sessionData);
        $hints = [];
        foreach ($items as $item) {
            $hints[] = $item['word'] . ' → ' . $item['association'];
        }
        return implode('; ', $hints);
    }

    // ---------------------------------------------------------------
    //   Внутренние методы
    // ---------------------------------------------------------------

    /**
     * Разбирает пользовательский текст в массив троек.
     *
     * @param string $raw Строки вида «слово - значение - ассоциация»
     * @return array Массив троек
     * @throws \InvalidArgumentException При неверном формате
     */
    private function parseCustomWords(string $raw): array
    {
        $lines    = explode("\n", $raw);
        $triplets = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = preg_split('/\s+-\s+/u', $line, 3);
            if (count($parts) !== 3) {
                throw new \InvalidArgumentException('Неверный формат: ' . $line);
            }
            $triplets[] = [
                'word'        => trim($parts[0]),
                'meaning'     => trim($parts[1]),
                'association' => trim($parts[2]),
            ];
        }
        return $triplets;
    }

    /**
     * Возвращает актуальный список троек для отображения/проверки.
     *
     * Приоритет:
     * 1) пользовательские тройки,
     * 2) уже сгенерированные в сессии,
     * 3) новый случайный набор из банка задания.
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Сессионные данные
     * @return array Массив троек
     */
    private function getStudyItems(array $task, array &$sessionData): array
    {
        if (!empty($sessionData['custom_words'])) {
            return $sessionData['custom_words'];
        }
        if (!empty($sessionData['study_items'])) {
            return $sessionData['study_items'];
        }

        // Генерируем новый случайный набор из банка
        $content  = json_decode($task['content'], true);
        $count    = $this->getRequiredWordsCount($task, $sessionData);
        $bank     = $content['word_bank'];
        shuffle($bank);
        $selected = array_slice($bank, 0, $count);
        $sessionData['study_items'] = $selected;

        return $selected;
    }

    /**
     * Возвращает дистракторы — значения из банка, не входящие в исключающий массив.
     *
     * Используется для построения выпадающего списка на лёгком уровне.
     *
     * @param array $task           Данные задания
     * @param array $excludeMeanings Значения текущего списка (их нельзя использовать)
     * @param int   $count          Желаемое количество дистракторов
     * @return array Массив значений-дистракторов
     */
    private function getDistractors(array $task, array $excludeMeanings, int $count = 3): array
    {
        $content     = json_decode($task['content'], true);
        $allMeanings = array_column($content['word_bank'], 'meaning');
        $available   = array_diff($allMeanings, $excludeMeanings);
        if (count($available) < $count) {
            return array_values($available);
        }
        shuffle($available);
        return array_slice($available, 0, $count);
    }
}