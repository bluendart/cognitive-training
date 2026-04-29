<?php

namespace App\TaskHandlers\Memory;

use App\TaskHandlers\AbstractTaskHandler;
use InvalidArgumentException;

/**
 * Обработчик задания «Метод абстракций».
 *
 * Позволяет запоминать длинные числовые последовательности, сопоставляя
 * каждой цифре (0–9) заранее заданный визуальный образ (например, 0 — яйцо,
 * 1 — свеча). Пользователю сначала показывается таблица образов и само число,
 * затем, на этапе припоминания, он должен ввести каждый разряд по памяти.
 *
 * Сложность и текущий уровень влияют на длину генерируемой последовательности.
 * Пользователь может предложить свою собственную таблицу образов.
 */
class AbstractionsHandler extends AbstractTaskHandler
{
    /** @return string Идентификатор типа задания */
    public function getTypeName(): string
    {
        return 'abstractions';
    }

    /** @return string Человекочитаемое название */
    public function getDisplayName(): string
    {
        return 'Метод абстракций';
    }

    /** @return string Краткое описание техники */
    public function getDescription(): string
    {
        return 'Запоминание числовых последовательностей с помощью образов цифр.';
    }

    /**
     * Схема полей редактора задания в админке.
     *
     * @return array
     */
    public function getEditorSchema(): array
    {
        return [
            'background_image' => [
                'type'  => 'image',
                'label' => 'Фоновое изображение (необязательно)'
            ],
            'max_level' => [
                'type'  => 'number',
                'label' => 'Максимальный уровень',
                'min'   => 1,
                'step'  => 1,
                'hint'  => 'Минимальное количество образов: 10 (всегда)'
            ],
            'instruction_page2' => [
                'type'  => 'text',
                'label' => 'Инструкция на второй странице',
                'rows'  => 3
            ],
            'digit_images' => [
                'type'        => 'textarea',
                'label'       => 'Таблица образов (цифра - образ)',
                'rows'        => 10,
                'placeholder' => "0 - яйцо\n1 - свеча\n2 - лебедь\n...\n9 - шар",
                'hint'        => 'Ровно 10 строк. Каждая строка: цифра - образ'
            ]
        ];
    }

    /**
     * Валидация и нормализация контента, введённого администратором.
     *
     * Проверяет, что задан корректный максимальный уровень и что таблица образов
     * содержит ровно 10 строк по шаблону «цифра - образ».
     *
     * @param array $rawContent Сырые данные из формы
     * @return array Нормализованные данные
     * @throws InvalidArgumentException При ошибках валидации
     */
    public function validateAndNormalizeContent(array $rawContent): array
    {
        $content = [];
        $content['background_image'] = trim($rawContent['background_image'] ?? '');

        $maxLevel = (int) ($rawContent['max_level'] ?? 0);
        if ($maxLevel < 1) {
            throw new InvalidArgumentException('Максимальный уровень должен быть не менее 1.');
        }
        $content['max_level'] = $maxLevel;

        $content['instruction_page2'] = trim($rawContent['instruction_page2'] ?? '');

        // Разбираем строки с образами цифр
        $rawLines = explode("\n", $rawContent['digit_images'] ?? '');
        $images = [];
        $digitsFound = [];
        foreach ($rawLines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = preg_split('/\s+-\s+/u', $line, 2);
            if (count($parts) !== 2) {
                throw new InvalidArgumentException(
                    "Неверный формат строки: $line. Ожидается: цифра - образ"
                );
            }
            $digit = trim($parts[0]);
            $image = trim($parts[1]);
            if (!preg_match('/^\d$/', $digit)) {
                throw new InvalidArgumentException("Недопустимая цифра: $digit");
            }
            if (isset($digitsFound[$digit])) {
                throw new InvalidArgumentException("Повтор цифры: $digit");
            }
            $digitsFound[$digit] = true;
            $images[$digit] = $image;
        }

        // Проверяем, что заданы образы для всех цифр 0–9
        for ($d = 0; $d <= 9; $d++) {
            if (!isset($images[(string) $d])) {
                throw new InvalidArgumentException("Отсутствует образ для цифры $d");
            }
        }

        // Упорядочиваем по возрастанию цифр
        $sorted = [];
        for ($d = 0; $d <= 9; $d++) {
            $sorted[] = ['digit' => (string) $d, 'image' => $images[(string) $d]];
        }
        $content['digit_images'] = $sorted;

        return $content;
    }

    /** @return bool Задание поддерживает выбор сложности */
    public function supportsDifficultySelection(): bool { return true; }

    /** @return bool Поддерживается ввод собственной таблицы образов */
    public function supportsCustomWords(): bool { return true; }

    /**
     * Количество запоминаемых цифр в зависимости от сложности и уровня.
     *
     * @param array $task        Данные задания
     * @param array $sessionData Текущие сессионные данные
     * @return int Количество цифр
     */
    public function getRequiredWordsCount(array $task, array $sessionData): int
    {
        $difficulty   = $sessionData['difficulty'] ?? 'easy';
        $currentLevel = (int) ($sessionData['current_level'] ?? 0);
        return ($difficulty === 'hard') ? 8 + 2 * $currentLevel : 5 + 2 * $currentLevel;
    }

    // ---------------------------------------------------------------
    //   getStudyData – чистые данные, без HTML
    // ---------------------------------------------------------------

    /**
     * Собирает все данные, необходимые для отображения фазы study.
     *
     * Определяет таблицу образов (пользовательскую или стандартную),
     * генерирует случайную цифровую последовательность и возвращает массив данных.
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Ссылка на сессионные данные
     * @return array Ассоциативный массив с ключами title, images, digits и др.
     */
    public function getStudyData(array $task, array &$sessionData): array
    {
        $content      = json_decode($task['content'], true);
        $difficulty   = $sessionData['difficulty'] ?? 'easy';
        $currentLevel = (int) ($sessionData['current_level'] ?? 0);
        $reward       = match ($difficulty) {
            'easy'   => 5,
            'medium' => 10,
            'hard'   => 15,
            default  => 0
        };

        $images = $this->getDigitImages($task, $sessionData);
        $digits = $this->getStudyDigits($task, $sessionData);

        return [
            'title'            => $task['title'],
            'prompt'           => $task['prompt'],
            'difficulty'       => $difficulty,
            'level'            => $currentLevel,
            'reward'           => $reward,
            'background_image' => $content['background_image'] ?? '',
            'images'           => $images,
            'digits'           => $digits,
            'hasCustomWords'   => !empty($sessionData['custom_words']),
            'requiredCount'    => count($digits),
        ];
    }

    // ---------------------------------------------------------------
    //   renderStudy – HTML-генерация
    // ---------------------------------------------------------------

    /**
     * Генерирует HTML-код для фазы study.
     *
     * @param array $task Данные задания
     * @param array $data Данные, возвращённые getStudyData()
     * @return string HTML-разметка
     */
    public function renderStudy(array $task, array $data): string
    {
        ob_start();
        ?>
        <div class="card task-info">
            <h1><?= e($data['title']) ?></h1>
            <p><strong>Сложность:</strong> <?= e($data['difficulty']) ?></p>
            <p><strong>Уровень:</strong> <?= $data['level'] ?></p>
            <p><strong>Награда:</strong> <?= $data['reward'] ?> <img src="/assets/images/money.png" alt="монеты" class="coin-icon"></p>
            <?php if (!empty($data['prompt'])): ?>
                <div class="task-description"><?= nl2br(safeHtml($data['prompt'])) ?></div>
            <?php endif; ?>
        </div>

        <?php if (!empty($data['background_image'])): ?>
            <div class="card" style="text-align:center;">
                <img src="<?= e($data['background_image']) ?>" alt="Фон" style="max-width:600px; width:100%; border-radius:12px;">
            </div>
        <?php endif; ?>

        <?php if ($this->supportsCustomWords() && !$data['hasCustomWords']): ?>
            <div class="card">
                <h3>Или введите свою таблицу образов (цифра - образ), ровно 10 строк:</h3>
                <form method="post">
                    <input type="hidden" name="phase" value="set_custom_words">
                    <textarea name="custom_words" rows="6" placeholder="0 - монета\n1 - свеча\n..."></textarea>
                    <button type="submit" class="button">Использовать свою таблицу</button>
                </form>
            </div>
        <?php endif; ?>

        <div class="card">
            <h3>Таблица образов:</h3>
            <!-- Визуальная таблица соответствий цифр и образов -->
            <?php $this->renderImageTable($data['images']); ?>
        </div>

        <div class="card">
            <h3>Запомните число:</h3>
            <!-- Само число (цифры) -->
            <div style="text-align: center; font-size: 24px; letter-spacing: 6px; margin: 16px 0; font-weight: bold;">
                <?php foreach ($data['digits'] as $d): ?>
                    <span style="margin: 0 4px;"><?= $d ?></span>
                <?php endforeach; ?>
            </div>
            <!-- Подсказка в виде цепочки образов -->
            <p style="text-align:center; color:#44506a;">
                <?php foreach ($data['digits'] as $d): ?>
                    <?= e($data['images'][$d]['image']) ?> 
                <?php endforeach; ?>
            </p>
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
        $currentLevel = (int) ($sessionData['current_level'] ?? 0);

        $images = $this->getDigitImages($task, $sessionData);
        $digits = $this->getStudyDigits($task, $sessionData);

        ob_start();

        if ($phase === 'recall') {
            // Фаза припоминания: поля для ввода цифр
            echo '<div class="card task-info">';
            echo '<h1>' . e($task['title']) . '</h1>';
            echo '<p><strong>Сложность:</strong> ' . e($difficulty) . '</p>';
            echo '<p><strong>Уровень:</strong> ' . $currentLevel . '</p>';
            if (!empty($content['instruction_page2'])) {
                echo '<div class="task-description">' . nl2br(safeHtml($content['instruction_page2'])) . '</div>';
            } else {
                echo '<p>Введите запомненное число.</p>';
            }
            if (!empty($content['background_image'])) {
                echo '<div style="text-align:center; margin:20px 0;">';
                echo '<img src="' . e($content['background_image']) . '" alt="Фон" style="max-width:600px; width:100%; border-radius:12px;">';
                echo '</div>';
            }
            echo '</div>';

            // На лёгком уровне дополнительно показываем таблицу образов
            if ($difficulty === 'easy') {
                echo '<div class="card"><h4>Таблица образов (подсказка):</h4>';
                $this->renderImageTable($images);
                echo '</div>';
            }

            // Поля ввода — по одному на каждую цифру
            echo '<div class="card"><form method="post"><input type="hidden" name="phase" value="check_answers">';
            echo '<div style="display: flex; flex-wrap: wrap; gap: 8px; justify-content: center;">';
            for ($i = 0; $i < count($digits); $i++) {
                echo '<input type="text" name="answers[' . $i . ']" maxlength="1" required pattern="[0-9]" inputmode="numeric" style="width: 48px; height: 48px; text-align: center; font-size: 20px; border-radius: 10px; border: 1px solid #cfd6e4;">';
            }
            echo '</div>';
            echo '<div style="text-align:center; margin-top: 20px;"><button type="submit" class="button">Проверить</button></div>';
            echo '</form>';

            // Кнопка подсказки (доступна на лёгком и среднем уровнях)
            if ($userId && in_array($difficulty, ['easy', 'medium'])) {
                echo '<div style="margin-top:10px; text-align:center;">';
                echo '<button type="button" class="button button-secondary" onclick="getHint(' . $task['id'] . ')">Подсказка (5 монет)</button>';
                echo '<div id="hint-box" style="margin-top:10px;"></div>';
                echo '</div>';
            }
            echo '</div>';

        } elseif ($phase === 'result' && isset($sessionData['results'])) {
            // Фаза показа результата
            $results = $sessionData['results'];
            $correct = count(array_filter($results, fn($r) => $r['is_correct']));
            echo '<h3>Результат: ' . $correct . ' из ' . count($results) . '</h3>';
            echo '<p>Исходное число: ' . implode('', $digits) . '</p>';
            foreach ($results as $idx => $r) {
                echo '<div class="' . ($r['is_correct'] ? 'success' : 'error') . '">';
                echo '<strong>' . ($idx + 1) . '.</strong> ваш ответ "' . e($r['user_answer']) . '" (правильно: ' . e($r['correct']) . ')';
                echo '</div>';
            }
            echo '<form method="post"><input type="hidden" name="phase" value="restart"><button type="submit" class="button button-secondary">Пройти заново</button></form>';

        } elseif ($phase === 'congratulations') {
            // Поздравление с возможностью повысить уровень
            $nextLevel  = $currentLevel + 1;
            $maxLevel   = (int) ($content['max_level'] ?? 1);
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
     * Сравнивает введённые пользователем цифры с исходной последовательностью.
     *
     * @param array $task        Данные задания
     * @param array $userInput   POST-данные (массив answers, где ключи — индексы)
     * @param array &$sessionData Сессионные данные (содержат study_digits)
     * @return array Результаты проверки
     */
    public function processAnswer(array $task, array $userInput, array &$sessionData): array
    {
        $digits       = $this->getStudyDigits($task, $sessionData);
        $results      = [];
        $correctCount = 0;

        foreach ($digits as $i => $d) {
            $userAns   = trim($userInput['answers'][$i] ?? '');
            $isCorrect = $userAns === $d;
            if ($isCorrect) {
                $correctCount++;
            }
            $results[] = [
                'prompt'      => ($i + 1) . ' позиция',
                'correct'     => $d,
                'user_answer' => $userAns,
                'is_correct'  => $isCorrect,
            ];
        }

        return [
            'results'      => $results,
            'correctCount' => $correctCount,
            'total'        => count($digits)
        ];
    }

    // ---------------------------------------------------------------
    //   initializeSessionData
    // ---------------------------------------------------------------

    /** @return array Начальное состояние сессии */
    public function initializeSessionData(array $task): array
    {
        return [
            'study_digits'   => [],
            'difficulty'     => null,
            'custom_images'  => null,
            'current_level'  => 0,
        ];
    }

    // ---------------------------------------------------------------
    //   getHint
    // ---------------------------------------------------------------

    /**
     * Возвращает подсказку — исходное число.
     *
     * @param array $task
     * @param array &$sessionData
     * @return string Текст подсказки
     */
    public function getHint(array $task, array &$sessionData): ?string
    {
        $digits = $this->getStudyDigits($task, $sessionData);
        return 'Число: ' . implode('', $digits);
    }

    // ---------------------------------------------------------------
    //   parseCustomItems – разбор пользовательской таблицы образов
    // ---------------------------------------------------------------

    /**
     * Парсит строку, введённую пользователем, в массив образов.
     *
     * Ожидается ровно 10 строк формата «цифра - образ».
     *
     * @param string $raw Сырой текст
     * @return array Массив ['digit' => '0', 'image' => 'яйцо'], …
     * @throws InvalidArgumentException При неверном формате
     */
    public function parseCustomItems(string $raw): array
    {
        $lines       = explode("\n", $raw);
        $images      = [];
        $digitsFound = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = preg_split('/\s+-\s+/u', $line, 2);
            if (count($parts) !== 2) {
                throw new InvalidArgumentException("Неверный формат: $line");
            }
            $digit = trim($parts[0]);
            $image = trim($parts[1]);
            if (!preg_match('/^\d$/', $digit)) {
                throw new InvalidArgumentException("Цифра должна быть одной от 0 до 9: $digit");
            }
            if (isset($digitsFound[$digit])) {
                throw new InvalidArgumentException("Повтор цифры: $digit");
            }
            $digitsFound[$digit] = true;
            $images[$digit] = ['digit' => $digit, 'image' => $image];
        }

        // Проверяем, что заданы все 10 цифр
        if (count($images) !== 10) {
            $missing = [];
            for ($d = 0; $d <= 9; $d++) {
                if (!isset($images[(string) $d])) {
                    $missing[] = $d;
                }
            }
            throw new InvalidArgumentException(
                "Не хватает образов для цифр: " . implode(', ', $missing)
            );
        }

        ksort($images);                     // сортируем по ключам (цифрам)
        return array_values($images);       // возвращаем индексированный массив
    }

    // ---------------------------------------------------------------
    //   Внутренние методы
    // ---------------------------------------------------------------

    /**
     * Возвращает таблицу образов (пользовательскую или из контента задания).
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Сессионные данные
     * @return array Ассоциативный массив цифра => ['digit', 'image']
     */
    private function getDigitImages(array $task, array &$sessionData): array
    {
        // Если пользователь задал свою таблицу, используем её
        if (!empty($sessionData['custom_words'])) {
            $imgs = [];
            foreach ($sessionData['custom_words'] as $item) {
                $imgs[$item['digit']] = $item;
            }
            return $imgs;
        }

        // Иначе берём таблицу, заложенную администратором
        $content = json_decode($task['content'], true);
        $imgs = [];
        foreach ($content['digit_images'] as $item) {
            $imgs[$item['digit']] = $item;
        }
        return $imgs;
    }

    /**
     * Возвращает (или генерирует и сохраняет в сессию) последовательность цифр.
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Сессионные данные
     * @return array Массив цифр (строки)
     */
    private function getStudyDigits(array $task, array &$sessionData): array
    {
        // Если последовательность уже сгенерирована, возвращаем её
        if (!empty($sessionData['study_digits'])) {
            return $sessionData['study_digits'];
        }

        // Генерируем случайную последовательность нужной длины
        $count  = $this->getRequiredWordsCount($task, $sessionData);
        $digits = [];
        for ($i = 0; $i < $count; $i++) {
            $digits[] = (string) random_int(0, 9);
        }
        $sessionData['study_digits'] = $digits;
        return $digits;
    }

    /**
     * Выводит HTML-таблицу образов цифр.
     *
     * @param array $images Ассоциативный массив цифра => ['digit', 'image']
     */
    private function renderImageTable(array $images): void
    {
        echo '<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 8px; margin-top: 12px;">';
        foreach ($images as $d => $img) {
            echo '<div style="background: #f0f4ff; border: 1px solid #cfd6e4; border-radius: 8px; padding: 8px; text-align: center; font-size: 14px;">';
            echo '<span style="font-weight:bold; color:#1f3c88;">' . $d . '</span><br>' . e($img['image']);
            echo '</div>';
        }
        echo '</div>';
    }
}