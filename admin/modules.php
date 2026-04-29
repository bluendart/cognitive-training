<?php
/**
 * Управление категориями и модулями (административная панель).
 *
 * Позволяет администратору:
 * - просматривать список категорий и модулей,
 * - создавать, редактировать и удалять категории и модули.
 *
 * GET-параметры:
 *   delete_module / delete_category – удаление записи,
 *   edit_module / edit_category     – предзаполнение формы редактирования.
 *
 * POST-параметры:
 *   save_category, save_module – сохранение (создание или обновление).
 *
 * Использует модель ModuleModel для работы с категориями и модулями.
 */

require_once '../includes/auth.php';
require_once '../includes/functions.php';

$container  = require '../config/container.php';
$moduleModel = $container->get('moduleModel');
$flash      = $container->get('flash');

requireAdmin();

// ---------- Обработка GET-запросов на удаление ----------

// Если передан параметр удаления модуля, удаляем его и добавляем flash-сообщение
if (isset($_GET['delete_module'])) {
    $moduleModel->deleteModule((int) $_GET['delete_module']);
    $flash->add('mod_msg', 'Модуль удалён');
    redirect('modules.php');
}

// Если передан параметр удаления категории, удаляем её и добавляем flash-сообщение
if (isset($_GET['delete_category'])) {
    $moduleModel->deleteCategory((int) $_GET['delete_category']);
    $flash->add('mod_msg', 'Категория удалена');
    redirect('modules.php');
}

// ---------- Обработка POST-запроса для сохранения категории ----------

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category'])) {
    // Извлекаем данные формы, обрезаем пробелы
    $title       = trim($_POST['cat_title'] ?? '');
    $slug        = trim($_POST['cat_slug'] ?? '');
    $description = trim($_POST['cat_description'] ?? '');
    $sort        = (int) ($_POST['cat_sort'] ?? 0);
    $catId       = isset($_POST['cat_id']) ? (int) $_POST['cat_id'] : null;

    // Проверяем обязательные поля
    if ($title && $slug) {
        // Если передан cat_id, обновляем существующую категорию, иначе создаём новую
        if ($catId) {
            $moduleModel->updateCategory($catId, $title, $slug, $description, $sort);
        } else {
            $moduleModel->createCategory($title, $slug, $description, $sort);
        }
        // Сохраняем сообщение и перенаправляем
        $flash->add('mod_msg', 'Категория сохранена');
        redirect('modules.php');
    }
}

// ---------- Обработка POST-запроса для сохранения модуля ----------

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_module'])) {
    $title       = trim($_POST['mod_title'] ?? '');
    $slug        = trim($_POST['mod_slug'] ?? '');
    $description = trim($_POST['mod_description'] ?? '');
    $categoryId  = (int) $_POST['category_id'];
    $sort        = (int) $_POST['mod_sort'];
    $difficulty  = $_POST['difficulty'] ?? 'easy';
    $modId       = isset($_POST['mod_id']) ? (int) $_POST['mod_id'] : null;

    if ($title && $slug && $categoryId) {
        // Если передан mod_id, обновляем модуль, иначе создаём новый
        if ($modId) {
            $moduleModel->updateModule($modId, $categoryId, $title, $slug, $description, $difficulty, $sort);
        } else {
            $moduleModel->createModule($categoryId, $title, $slug, $description, $difficulty, $sort);
        }
        $flash->add('mod_msg', 'Модуль сохранён');
        redirect('modules.php');
    }
}

// Загружаем списки категорий и модулей для отображения
$categories = $moduleModel->getAllCategories();
$modules    = $moduleModel->getAllWithCategory();

include '../includes/header.php';

// Выводим накопленные flash-сообщения (результаты операций)
$modMessages = $flash->get('mod_msg');
foreach ($modMessages as $msg) {
    echo '<div class="success">' . e($msg) . '</div>';
}
?>

<div class="card">
    <h1>Управление категориями</h1>
    <table class="admin-table">
        <thead>
            <tr><th>ID</th><th>Название</th><th>Slug</th><th>Порядок</th><th>Действия</th></tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><?= $cat['id'] ?></td>
                    <td><?= e($cat['title']) ?></td>
                    <td><?= e($cat['slug']) ?></td>
                    <td><?= $cat['sort_order'] ?></td>
                    <td>
                        <!-- Ссылка на редактирование категории (переход к якорю) -->
                        <a href="#edit-category-<?= $cat['id'] ?>">Ред.</a>
                        <!-- Ссылка удаления с подтверждением -->
                        <a href="?delete_category=<?= $cat['id'] ?>" onclick="return confirm('Удалить категорию? Все модули и задания будут удалены.')">Удалить</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Форма для добавления/редактирования категории, скрытая по умолчанию -->
    <details style="margin-top:20px;">
        <summary>+ Добавить/редактировать категорию</summary>
        <?php
        // Если в GET передан edit_category, загружаем существующую категорию для редактирования
        $editCat = null;
        if (isset($_GET['edit_category'])) {
            $editCat = $moduleModel->getCategoryById((int) $_GET['edit_category']);
        }
        ?>
        <form method="post" style="margin-top:10px;">
            <!-- Скрытое поле, чтобы определить, что мы сохраняем категорию -->
            <input type="hidden" name="save_category" value="1">
            <!-- Если редактируем, сохраняем ID категории -->
            <?php if ($editCat): ?><input type="hidden" name="cat_id" value="<?= $editCat['id'] ?>"><?php endif; ?>
            <div class="form-group">
                <label>Название</label>
                <input type="text" name="cat_title" value="<?= e($editCat['title'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Slug</label>
                <input type="text" name="cat_slug" value="<?= e($editCat['slug'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Описание</label>
                <textarea name="cat_description"><?= e($editCat['description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Порядок</label>
                <input type="number" name="cat_sort" value="<?= $editCat['sort_order'] ?? 0 ?>">
            </div>
            <button type="submit" class="button">Сохранить</button>
        </form>
    </details>
</div>

<div class="card">
    <h1>Управление модулями</h1>
    <table class="admin-table">
        <thead>
            <tr><th>ID</th><th>Название</th><th>Категория</th><th>Сложность</th><th>Порядок</th><th>Действия</th></tr>
        </thead>
        <tbody>
            <?php foreach ($modules as $mod): ?>
                <tr>
                    <td><?= $mod['id'] ?></td>
                    <td><?= e($mod['title']) ?></td>
                    <td><?= e($mod['cat_title']) ?></td>
                    <td><?= $mod['difficulty_level'] ?></td>
                    <td><?= $mod['sort_order'] ?></td>
                    <td>
                        <!-- Ссылка на редактирование модуля (переход к якорю #module-form) -->
                        <a href="?edit_module=<?= $mod['id'] ?>#module-form">Ред.</a>
                        <!-- Ссылка удаления модуля -->
                        <a href="?delete_module=<?= $mod['id'] ?>" onclick="return confirm('Удалить модуль и все его задания?')">Удалить</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Форма для добавления/редактирования модуля -->
    <details style="margin-top:20px;" id="module-form">
        <summary>+ Добавить/редактировать модуль</summary>
        <?php
        // Если передан edit_module, загружаем существующий модуль
        $editMod = null;
        if (isset($_GET['edit_module'])) {
            $editMod = $moduleModel->getModuleById((int) $_GET['edit_module']);
        }
        ?>
        <form method="post" style="margin-top:10px;">
            <input type="hidden" name="save_module" value="1">
            <?php if ($editMod): ?><input type="hidden" name="mod_id" value="<?= $editMod['id'] ?>"><?php endif; ?>
            <div class="form-group">
                <label>Категория</label>
                <select name="category_id" required>
                    <!-- Перебираем все категории для выпадающего списка -->
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($editMod['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Название</label>
                <input type="text" name="mod_title" value="<?= e($editMod['title'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Slug</label>
                <input type="text" name="mod_slug" value="<?= e($editMod['slug'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Описание</label>
                <textarea name="mod_description"><?= e($editMod['description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Сложность по умолчанию</label>
                <select name="difficulty">
                    <option value="easy" <?= ($editMod['difficulty_level'] ?? '') == 'easy' ? 'selected' : '' ?>>Лёгкий</option>
                    <option value="medium" <?= ($editMod['difficulty_level'] ?? '') == 'medium' ? 'selected' : '' ?>>Средний</option>
                    <option value="hard" <?= ($editMod['difficulty_level'] ?? '') == 'hard' ? 'selected' : '' ?>>Сложный</option>
                </select>
            </div>
            <div class="form-group">
                <label>Порядок</label>
                <input type="number" name="mod_sort" value="<?= $editMod['sort_order'] ?? 0 ?>">
            </div>
            <button type="submit" class="button">Сохранить</button>
        </form>
    </details>
</div>

<?php include '../includes/footer.php'; ?>