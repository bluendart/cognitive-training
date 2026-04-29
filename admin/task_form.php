<?php
/**
 * Форма создания/редактирования задания.
 *
 * Позволяет администратору добавлять новое или изменять существующее задание.
 * Динамически подгружает поля контента в зависимости от выбранного типа задания
 * (через JavaScript и метод getEditorSchema() соответствующего обработчика).
 *
 * Принимает GET['id'] для редактирования.
 * POST‑обработка валидирует контент, сохраняет загруженные изображения
 * и записывает задание через AdminTaskModel.
 */

require_once '../includes/auth.php';
require_once '../includes/functions.php';

use App\Models\AdminTask;
use App\Models\Module;
use App\TaskHandlers\TaskHandlerRegistry;

$container   = require '../config/container.php';
$taskModel   = $container->get('adminTaskModel');
$moduleModel = $container->get('moduleModel');

// Только администратор имеет доступ к форме
requireAdmin();

// Реестр обработчиков — позволяет получить список всех типов заданий
$registry = new TaskHandlerRegistry();
$registry->registerAllHandlers($container->get('pdo'));

// Определяем, создаём новое задание или редактируем существующее
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$task = null;
$handlerName = '';
if ($id) {
    $task = $taskModel->getByIdWithType($id);
    if (!$task) {
        die('Задание не найдено');
    }
    // Сохраняем имя типа, чтобы автоматически выбрать его в выпадающем списке
    $handlerName = $task['task_type_name'];
}

// Все модули для выпадающего списка
$modules = $moduleModel->getAll();
// Все доступные обработчики заданий
$taskTypes = $registry->getAllHandlers();

// Преобразуем список обработчиков в массив с ключами name и display для генерации <option>
$typeOptions = [];
foreach ($taskTypes as $name => $handler) {
    $typeOptions[] = ['name' => $name, 'display' => $handler->getDisplayName()];
}

$error = ''; // сюда попадёт текст ошибки валидации

// ---------- Обработка отправки формы ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Основные поля
    $moduleId     = (int) $_POST['module_id'];
    $taskTypeName = $_POST['task_type'];
    $title        = trim($_POST['title']);
    $prompt       = trim($_POST['prompt']);
    $reward       = (int) $_POST['reward_coins'];
    $isActive     = isset($_POST['is_active']) ? 1 : 0;

    // Получаем обработчик выбранного типа
    $handler = $registry->getHandler($taskTypeName);
    if (!$handler) {
        die('Неизвестный тип задания');
    }

    // Данные из динамических полей (content[...] и загруженные файлы content_file[...])
    $contentData   = $_POST['content'] ?? [];
    $uploadedFiles = $_FILES['content_file'] ?? [];

    // Обработка загрузки изображений: каждый файл сохраняется в ../uploads/ и путь записывается в contentData
    if (!empty($uploadedFiles['name'])) {
        foreach ($uploadedFiles['name'] as $fieldKey => $fileName) {
            $uploadError = $uploadedFiles['error'][$fieldKey] ?? UPLOAD_ERR_NO_FILE;
            if ($uploadError === UPLOAD_ERR_OK) {
                $ext        = pathinfo($fileName, PATHINFO_EXTENSION);
                $newName    = uniqid('img_') . '.' . $ext;
                $uploadPath = __DIR__ . '/../uploads/' . $newName;
                $tmpName    = $uploadedFiles['tmp_name'][$fieldKey] ?? '';
                if ($tmpName && move_uploaded_file($tmpName, $uploadPath)) {
                    $contentData[$fieldKey] = '/uploads/' . $newName;
                }
            }
        }
    }

    try {
        // Валидируем и нормализуем контент через обработчик типа задания
        $content     = $handler->validateAndNormalizeContent($contentData);
        $contentJson = json_encode($content, JSON_UNESCAPED_UNICODE);

        // Получаем числовой ID типа задания по его строковому имени
        $typeStmt = $container->get('pdo')->prepare("SELECT id FROM task_types WHERE name = ?");
        $typeStmt->execute([$taskTypeName]);
        $typeId = $typeStmt->fetchColumn();

        // Пакет данных для сохранения
        $data = [
            'module_id'    => $moduleId,
            'task_type_id' => $typeId,
            'title'        => $title,
            'prompt'       => $prompt,
            'content'      => $contentJson,
            'reward_coins' => $reward,
            'is_active'    => $isActive,
        ];

        // Если есть id — обновляем, иначе создаём новое задание
        if ($id) {
            $taskModel->update($id, $data);
        } else {
            $taskModel->create($data);
        }
        // Возвращаемся к списку заданий
        redirect('tasks.php?msg=saved');
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Если редактируем задание типа paired_associations, преобразуем массив банка слов обратно в строку
if ($id && $handlerName === 'paired_associations') {
    $content = json_decode($task['content'], true);
    if (isset($content['word_bank']) && is_array($content['word_bank'])) {
        $lines = [];
        foreach ($content['word_bank'] as $item) {
            $lines[] = $item['word'] . ' - ' . $item['meaning'] . ' - ' . $item['association'];
        }
        // Заменяем в $task['content'] банк слов на строковое представление
        $content['word_bank'] = implode("\n", $lines);
        $task['content'] = json_encode($content);
    }
}

// Для числовых последовательностей преобразуем банк обратно в CSV-строки
if ($id && $handlerName === 'number_sequence') {
    $content = json_decode($task['content'], true);
    if (isset($content['sequence_bank']) && is_array($content['sequence_bank'])) {
        $lines = [];
        foreach ($content['sequence_bank'] as $item) {
            // Объединяем массив numbers и answer в одну строку через запятую
            $allNumbers = array_merge($item['numbers'] ?? [], [$item['answer'] ?? '']);
            $lines[] = implode(',', $allNumbers);
        }
        $content['sequence_bank'] = implode("\n", $lines);
        $task['content'] = json_encode($content);
    }
}

// Для аналогий преобразуем банк обратно в CSV-строки
if ($id && $handlerName === 'analogies') {
    $content = json_decode($task['content'], true);
    if (isset($content['analogy_bank']) && is_array($content['analogy_bank'])) {
        $lines = [];
        foreach ($content['analogy_bank'] as $item) {
            $parts = array_merge(
                [$item['A'] ?? '', $item['B'] ?? '', $item['C'] ?? '', $item['correct'] ?? ''],
                $item['distractors'] ?? []
            );
            $lines[] = implode(',', $parts);
        }
        $content['analogy_bank'] = implode("\n", $lines);
        $task['content'] = json_encode($content);
    }
}

// Для логических задач преобразуем банк обратно в CSV-строки
if ($id && $handlerName === 'logic_task') {
    $content = json_decode($task['content'], true);
    if (isset($content['task_bank']) && is_array($content['task_bank'])) {
        $lines = [];
        foreach ($content['task_bank'] as $item) {
            $statement = $item['statement'] ?? '';
            $answer    = ($item['answer'] ?? false) ? 'истина' : 'ложь';
            $lines[] = $statement . ',' . $answer;
        }
        $content['task_bank'] = implode("\n", $lines);
        $task['content'] = json_encode($content);
    }
}

// Для метода абстракций преобразуем банк образов обратно в строки
if ($id && $handlerName === 'abstractions') {
    $content = json_decode($task['content'], true);
    if (isset($content['digit_images']) && is_array($content['digit_images'])) {
        $lines = [];
        foreach ($content['digit_images'] as $item) {
            $lines[] = ($item['digit'] ?? '') . ' - ' . ($item['image'] ?? '');
        }
        $content['digit_images'] = implode("\n", $lines);
        $task['content'] = json_encode($content);
    }
}

include '../includes/header.php';
?>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1><?= $id ? 'Редактирование' : 'Добавление' ?> задания</h1>
        <a href="tasks.php" class="button button-secondary">← К списку</a>
    </div>

    <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>

    <!-- Форма отправляет как текстовые данные, так и файлы -->
    <form method="post" enctype="multipart/form-data" id="task-form">
        <!-- Основная информация о задании -->
        <div class="form-section">
            <h3 class="section-title">Основная информация</h3>
            <div class="form-group">
                <label>Модуль</label>
                <select name="module_id" required>
                    <?php foreach ($modules as $m): ?>
                        <option value="<?= $m['id'] ?>" <?= ($task['module_id'] ?? '') == $m['id'] ? 'selected' : '' ?>><?= e($m['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Тип задания</label>
                <!-- При изменении вызывается JS‑функция, которая перерисовывает динамические поля -->
                <select name="task_type" id="task_type" required onchange="updateContentFields()">
                    <?php foreach ($typeOptions as $opt): ?>
                        <option value="<?= $opt['name'] ?>" <?= ($handlerName === $opt['name']) ? 'selected' : '' ?>><?= e($opt['display']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Название</label>
                <input type="text" name="title" value="<?= e($task['title'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Краткое описание (prompt) – первая инструкция</label>
                <textarea name="prompt" required><?= e($task['prompt'] ?? '') ?></textarea>
            </div>
        </div>

        <!-- Контейнер, в который JavaScript поместит динамические поля для конкретного типа задания -->
        <div id="content-fields"></div>

        <!-- Настройки: награда и признак активности -->
        <div class="form-section">
            <h3 class="section-title">Настройки</h3>
            <div class="form-group">
                <label>Награда (монет)</label>
                <input type="number" name="reward_coins" value="<?= $task['reward_coins'] ?? 10 ?>" min="0">
            </div>
            <div class="form-group checkbox-group">
                <label>
                    <input type="checkbox" name="is_active" value="1" <?= ($task['is_active'] ?? 1) ? 'checked' : '' ?>>
                    Активно
                </label>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="button">Сохранить</button>
            <a href="tasks.php" class="button button-secondary">Отмена</a>
        </div>
    </form>
</div>

<script>
// -------------------------------------------------------
// JavaScript: динамическое построение полей формы
// -------------------------------------------------------

// Схемы всех типов заданий преобразуются в JSON и сохраняются в глобальной переменной.
// Каждая схема содержит пары "ключ -> настройки поля", например:
// { background_image: { type: 'image', label: 'Фоновое изображение' }, ... }
const schemas = <?= json_encode(array_map(fn($h) => $h->getEditorSchema(), $taskTypes)) ?>;

// Текущий контент задания (если редактируем существующее) – нужен для подстановки значений в поля
const currentContent = <?= json_encode($task ? json_decode($task['content'], true) : []) ?>;

// Хранилище URL предпросмотров загружаемых изображений
let previewUrls = {};

/**
 * Основная функция перерисовки динамических полей.
 * Вызывается при изменении типа задания и при загрузке страницы.
 */
function updateContentFields() {
    const typeSelect = document.getElementById('task_type');
    const type = typeSelect.value;              // Строковый идентификатор типа
    const schema = schemas[type];               // Схема полей для выбранного типа
    const container = document.getElementById('content-fields');
    container.innerHTML = '';                   // Очищаем предыдущие поля
    if (!schema) return;

    // Перебираем каждое поле, описанное в схеме
    for (const [key, field] of Object.entries(schema)) {
        // Секция с заголовком и обёрткой для группы элементов
        const section = document.createElement('div');
        section.className = 'form-section';

        const title = document.createElement('h3');
        title.className = 'section-title';
        title.textContent = field.label;         // Подпись из схемы
        section.appendChild(title);

        const fieldContainer = document.createElement('div');
        fieldContainer.className = 'form-group';

        // В зависимости от типа поля создаём разные HTML‑элементы
        if (field.type === 'image') {
            // Поле загрузки файла
            const fileInput = document.createElement('input');
            fileInput.type = 'file';
            fileInput.name = `content_file[${key}]`;
            fileInput.accept = 'image/*';
            fileInput.onchange = function(e) {
                // При выборе файла читаем его как DataURL для предпросмотра
                if (e.target.files && e.target.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(ev) {
                        previewUrls[key] = ev.target.result;
                        showPreview(key);
                    };
                    reader.readAsDataURL(e.target.files[0]);
                }
            };
            fieldContainer.appendChild(fileInput);

            // Скрытое поле хранит текущий путь к картинке (если уже есть)
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = `content[${key}]`;
            hidden.value = currentContent[key] || '';
            fieldContainer.appendChild(hidden);

            // Показываем предпросмотр, если есть сохранённый URL
            if (currentContent[key]) {
                previewUrls[key] = currentContent[key];
                showPreview(key);
            } else {
                const preview = document.createElement('div');
                preview.id = `preview_${key}`;
                preview.className = 'image-preview';
                fieldContainer.appendChild(preview);
            }
        } else if (field.type === 'number') {
            // Обычное числовое поле
            const input = document.createElement('input');
            input.type = 'number';
            input.name = `content[${key}]`;
            input.id = `content_${key}`;
            input.value = currentContent[key] || '';
            if (field.min) input.min = field.min;
            if (field.step) input.step = field.step;
            fieldContainer.appendChild(input);

            // Для ключа 'max_level' добавляем кнопку, пересчитывающую минимальный банк слов
            if (key === 'max_level') {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'button button-secondary';
                btn.textContent = 'Подтвердить';
                btn.style.marginLeft = '10px';
                btn.onclick = function() {
                    updateWordBankHint();
                };
                fieldContainer.appendChild(btn);
            }
            // Подсказка под полем (если есть в схеме)
            if (field.hint) {
                const hint = document.createElement('span');
                hint.className = 'field-hint';
                hint.innerHTML = field.hint;
                fieldContainer.appendChild(hint);
            }
        } else if (field.type === 'text') {
            // Текстовое поле (textarea)
            const textarea = document.createElement('textarea');
            textarea.name = `content[${key}]`;
            textarea.rows = field.rows || 4;
            textarea.value = currentContent[key] || '';
            fieldContainer.appendChild(textarea);
        } else if (field.type === 'list') {
            // Список: каждый элемент на новой строке
            const textarea = document.createElement('textarea');
            textarea.name = `content[${key}]`;
            textarea.rows = 5;
            textarea.placeholder = field.item_label
                ? `По одному ${field.item_label} на строку`
                : 'По одному элементу на строку';
            // Если в currentContent массив, склеиваем его строки через \n
            textarea.value = Array.isArray(currentContent[key])
                ? currentContent[key].join('\n')
                : '';
            fieldContainer.appendChild(textarea);
            if (field.hint) {
                const hint = document.createElement('span');
                hint.className = 'field-hint';
                hint.textContent = field.hint;
                fieldContainer.appendChild(hint);
            }
        } else if (field.type === 'textarea') {
            // Большое текстовое поле с подсказкой
            const textarea = document.createElement('textarea');
            textarea.name = `content[${key}]`;
            textarea.rows = field.rows || 5;
            textarea.placeholder = field.placeholder || '';
            textarea.value = currentContent[key] || '';
            fieldContainer.appendChild(textarea);
            // if (field.hint) {
            //     const hint = document.createElement('span');
            //     hint.className = 'field-hint';
            //     hint.innerHTML = field.hint;
            //     fieldContainer.appendChild(hint);
            // }
        }

        section.appendChild(fieldContainer);
        container.appendChild(section);
    }
}

/**
 * Показывает картинку-превью под полем загрузки.
 * @param {string} key Ключ поля (используется для поиска/создания контейнера)
 */
function showPreview(key) {
    let container = document.getElementById(`preview_${key}`);
    if (!container) {
        container = document.createElement('div');
        container.id = `preview_${key}`;
        container.className = 'image-preview';
    }
    container.innerHTML = '';
    const img = document.createElement('img');
    img.src = previewUrls[key];
    img.alt = 'Превью';
    container.appendChild(img);

    // Если контейнер ещё не в DOM, добавляем его после скрытого поля
    const hiddenField = document.querySelector(`input[name="content[${key}]"]`);
    if (hiddenField && !hiddenField.parentNode.contains(container)) {
        hiddenField.parentNode.appendChild(container);
    }
}

/**
 * Пересчитывает минимально необходимое количество слов в банке
 * и обновляет текст подсказки в элементе #min-words-hint.
 */
function updateWordBankHint() {
    const maxLevelInput = document.getElementById('content_max_level');
    if (!maxLevelInput) return;
    const maxLevel = parseInt(maxLevelInput.value, 10) || 1;
    const minWords = 8 + 2 * maxLevel;            // Формула: 8 + 2 * maxLevel
    const hintSpan = document.getElementById('min-words-hint');
    if (hintSpan) {
        hintSpan.textContent = minWords;
    }
}

// Инициализация: при загрузке страницы сразу строим поля
window.onload = function() {
    updateContentFields();
};

// Дополнительно вызываем пересчёт подсказки после того, как поля отрисованы
window.addEventListener('load', function() {
    if (typeof updateContentFields === 'function') {
        updateContentFields();
    }
    setTimeout(updateWordBankHint, 200);
});
</script>

<style>
/* -------------------------------------------------------
   CSS-стили для улучшения визуального оформления формы
   ------------------------------------------------------- */

/* Обёртка для группы связанных полей */
.form-section {
    background: #f8faff;                 /* Светлый фон */
    border: 1px solid #e1e8f5;          /* Тонкая рамка */
    border-radius: 14px;                /* Скруглённые углы */
    padding: 20px;
    margin-bottom: 20px;                /* Отступ между секциями */
}

/* Заголовок внутри секции */
.section-title {
    margin: 0 0 15px;
    font-size: 18px;
    color: #1f3c88;                     /* Фирменный синий */
}

/* Группа чекбокса — флажок и поясняющий текст в одной строке */
.checkbox-group {
    display: flex;
    align-items: center;
    gap: 10px;
}

/* Сам флажок — не должен растягиваться на всю ширину */
.checkbox-group input[type="checkbox"] {
    width: auto;
    margin: 0;
}

/* Подсказка под полем (например, минимальное количество слов) */
.field-hint {
    display: block;
    font-size: 13px;
    color: #667085;
    margin-top: 6px;
}

/* Превью загруженной картинки */
.image-preview {
    margin-top: 10px;
}

/* Само изображение в превью */
.image-preview img {
    max-width: 200px;
    max-height: 150px;
    border-radius: 8px;
    border: 1px solid #dbe2ef;
}

/* Контейнер кнопок "Сохранить" и "Отмена" — выравнивание вправо */
.form-actions {
    text-align: right;
    margin-top: 20px;
}

/* Увеличиваем высоту всех текстовых областей в два раза */
textarea {
    min-height: 12em;
    height: auto;
}
</style>

<?php include '../includes/footer.php'; ?>