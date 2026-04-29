<?php
/**
 * Список стихотворений пользователя.
 *
 * Позволяет:
 * - просматривать все стихотворения с прогрессом и датой последней тренировки,
 * - добавлять новое стихотворение (форма внутри <details>),
 * - редактировать (модальное окно) и удалять стихотворение.
 *
 * Все действия выполняются через модель PoemModel и сервис PoemService.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

$container   = require __DIR__ . '/../../config/container.php';
$poemModel   = $container->get('poemModel');
$poemService = $container->get('poemService');
$flash       = $container->get('flash');

requireAuth();
$userId = $_SESSION['user']['id'];

// ---------- Обработка POST‑действий ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_poem'])) {
        // Добавление нового стихотворения
        $title   = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        if ($title !== '' && $content !== '') {
            $stanzas = $poemService->splitStanzas($content);
            $totalStanzas = count($stanzas);
            $poemModel->create($userId, $title, $content, $totalStanzas);
            redirect('poems.php');
        }
    } elseif (isset($_POST['edit_poem'])) {
        // Редактирование существующего
        $poemId  = (int) ($_POST['poem_id'] ?? 0);
        $title   = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        if ($poemId && $title !== '' && $content !== '') {
            $poemModel->update($poemId, $userId, $title, $content);
            $flash->add('poems_message', 'Стихотворение обновлено.');
            redirect('poems.php');
        }
    } elseif (isset($_POST['delete_poem'])) {
        // Удаление
        $poemId = (int) ($_POST['poem_id'] ?? 0);
        if ($poemId) {
            $poemModel->delete($poemId, $userId);
            $flash->add('poems_message', 'Стихотворение удалено.');
            redirect('poems.php');
        }
    }
}

// Получаем все стихотворения пользователя для отображения
$poemsList = $poemModel->getUserPoems($userId);

require_once __DIR__ . '/../../includes/header.php';

// Показываем flash‑сообщение, если оно есть (результат последней операции)
$poemsMessage = $flash->get('poems_message');
if (!empty($poemsMessage)) {
    echo '<div class="success">' . e(reset($poemsMessage)) . '</div>';
}
?>

<h1>Мои стихотворения</h1>

<!-- Форма добавления стихотворения (скрыта по умолчанию) -->
<div class="card">
    <details>
        <summary style="font-weight:bold; cursor:pointer;">+ Добавить стихотворение</summary>
        <form method="post" style="margin-top: 15px;">
            <input type="hidden" name="add_poem" value="1">
            <div class="form-group">
                <label>Название</label>
                <input type="text" name="title" required>
            </div>
            <div class="form-group">
                <label>Текст стихотворения</label>
                <textarea name="content" rows="8" required placeholder="Строфы разделяйте пустой строкой."></textarea>
            </div>
            <button type="submit" class="button">Добавить</button>
        </form>
    </details>
</div>

<?php if ($poemsList): ?>
    <div class="card">
        <table class="admin-table" id="poems-table">
            <thead>
                <tr>
                    <th>Название</th>
                    <th>Прогресс</th>
                    <th>Последняя тренировка</th>
                    <th>Действия</th>
                    <th>Управление</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($poemsList as $poem): ?>
                <tr>
                    <td><?= e($poem['title']) ?></td>
                    <td><?= $poem['current_stanza'] ?> / <?= $poem['total_stanzas'] ?></td>
                    <td><?= $poem['last_practiced_at'] ?? '—' ?></td>
                    <td style="white-space: nowrap;">
                        <?php if ($poem['current_stanza'] >= $poem['total_stanzas']): ?>
                            <span style="color:green;">Завершено</span>
                        <?php elseif (!$poemService->canPracticeToday($poem)): ?>
                            <span>Уже тренировались сегодня</span>
                        <?php else: ?>
                            <a href="poem_practice.php?id=<?= $poem['id'] ?>" class="button" style="padding:4px 10px; font-size:14px;">Тренировать</a>
                        <?php endif; ?>
                    </td>
                    <td style="white-space: nowrap;">
                        <!-- Кнопка редактирования (data‑атрибуты хранят параметры) -->
                        <button type="button" class="button edit-btn" style="padding:4px 6px; font-size:14px; background-color: #f3ea71;"
                                data-id="<?= $poem['id'] ?>"
                                data-title="<?= e($poem['title']) ?>"
                                data-content="<?= e($poem['content']) ?>">
                            <img src="/assets/images/edit.png" alt="ред." style="width:16px; height:16px; vertical-align:middle;">
                        </button>
                        <!-- Кнопка удаления (отправляет форму) -->
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="delete_poem" value="1">
                            <input type="hidden" name="poem_id" value="<?= $poem['id'] ?>">
                            <button type="submit" class="button" style="padding:4px 6px; font-size:14px; background:#c0392b;"
                                    onclick="return confirm('Удалить стихотворение?')">
                                <img src="/assets/images/remove.png" alt="удалить" style="width:16px; height:16px; vertical-align:middle;">
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p>У вас пока нет стихотворений.</p>
<?php endif; ?>

<!-- Модальное окно редактирования (появляется поверх страницы) -->
<div id="editModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:200;">
    <div style="background:#fff; max-width:600px; margin:80px auto; padding:20px; border-radius:12px;">
        <h2>Редактировать стихотворение</h2>
        <form method="post" id="editForm">
            <input type="hidden" name="edit_poem" value="1">
            <input type="hidden" name="poem_id" id="editPoemId">
            <div class="form-group">
                <label>Название</label>
                <input type="text" name="title" id="editTitle" required>
            </div>
            <div class="form-group">
                <label>Текст стихотворения</label>
                <textarea name="content" id="editContent" rows="8" required placeholder="Строфы разделяйте пустой строкой."></textarea>
            </div>
            <button type="submit" class="button">Сохранить</button>
            <button type="button" class="button button-secondary" onclick="closeEditModal()">Отмена</button>
        </form>
    </div>
</div>

<script>
// Назначаем обработчик на все кнопки редактирования
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const id      = this.dataset.id;
        const title   = this.dataset.title;
        const content = this.dataset.content;
        openEditModal(id, title, content);
    });
});

/**
 * Открывает модальное окно и подставляет переданные данные.
 */
function openEditModal(id, title, content) {
    document.getElementById('editPoemId').value = id;
    document.getElementById('editTitle').value = title;
    document.getElementById('editContent').value = content;
    document.getElementById('editModal').style.display = 'block';
}

/** Закрывает модальное окно */
function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

// Закрытие по клику вне окна
window.onclick = function(event) {
    const modal = document.getElementById('editModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>