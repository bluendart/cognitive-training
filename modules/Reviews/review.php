<?php
/**
 * Страница отзывов о задании.
 *
 * Позволяет авторизованным пользователям:
 * - просматривать утверждённые отзывы (в виде дерева с ответами администратора),
 * - оставлять новый отзыв (один корневой на пользователя),
 * - администратор может отвечать на любой отзыв.
 *
 * GET‑параметры:
 *   id       – ID задания, к которому относятся отзывы,
 *   reply_to – ID родительского отзыва (только для админа).
 *
 * POST‑параметры:
 *   rating, review_text, parent_id – данные нового отзыва/ответа.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

$container     = require __DIR__ . '/../../config/container.php';
$reviewService = $container->get('reviewService');
$flash         = $container->get('flash');

requireAuth();

$taskId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (!$taskId) {
    die('Не указано задание');
}

// Получаем базовую информацию о задании (название, модуль)
$taskStmt = $container->get('pdo')->prepare("SELECT title, module_id FROM tasks WHERE id = ?");
$taskStmt->execute([$taskId]);
$taskData = $taskStmt->fetch(PDO::FETCH_ASSOC);
if (!$taskData) {
    die('Задание не найдено');
}

$taskTitle = $taskData['title'];
$moduleId  = (int) $taskData['module_id'];

$userId  = $_SESSION['user']['id'];
$isAdmin = isAdmin();

$message  = '';
$parentId = isset($_GET['reply_to']) ? (int) $_GET['reply_to'] : null;

// Проверяем, может ли обычный пользователь оставить корневой отзыв
$alreadyReviewed = false;
if (!$isAdmin && !$parentId) {
    $alreadyReviewed = !$reviewService->canUserReview($userId, $taskId);
}

// ---------- Обработка POST (сохранение отзыва или ответа) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating        = isset($_POST['rating']) ? (int) $_POST['rating'] : null;
    $text          = trim($_POST['review_text'] ?? '');
    $parentIdPost  = isset($_POST['parent_id']) ? (int) $_POST['parent_id'] : null;

    if ($text === '') {
        $message = 'Введите текст отзыва.';
    } elseif (!$isAdmin && !$parentIdPost && $alreadyReviewed) {
        $message = 'Вы уже оставляли отзыв на это задание.';
    } else {
        // Ответы может писать только администратор
        if ($parentIdPost && !$isAdmin) {
            die('Нет прав для ответа.');
        }
        $reviewService->saveReview($userId, $taskId, $parentIdPost, $rating, $text);
        $flash->add('review_saved', 'Отзыв добавлен!');
        redirect("review.php?id=$taskId");
    }
}

// Flash‑сообщение после редиректа
$savedMessages = $flash->get('review_saved');
if (!empty($savedMessages)) {
    $message = reset($savedMessages);
}

// Получаем дерево отзывов для отображения
$reviewsTree = $reviewService->getReviewTree($taskId);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="card">
    <h1>Отзывы о задании «<?= e($taskTitle) ?>»</h1>
    <?php if ($message): ?>
        <div class="success"><?= e($message) ?></div>
    <?php endif; ?>

    <!-- Кнопки действий -->
    <div style="margin-top: 15px; display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="/task.php?id=<?= $taskId ?>&restart=1" class="button">Пройти задание заново</a>
        <a href="/module.php?id=<?= $moduleId ?>" class="button button-secondary">Вернуться к модулю</a>
    </div>
</div>

<!-- Форма создания отзыва / ответа -->
<div class="card">
    <?php if ($parentId): ?>
        <!-- Администратор отвечает на конкретный отзыв -->
        <?php $parent = $reviewService->getParentReview($parentId); ?>
        <?php if ($parent && $isAdmin): ?>
            <h3>Ответ на отзыв <?= e($parent['nickname'] ?? $parent['email']) ?>:</h3>
            <blockquote style="background:#f8faff; padding:10px; border-left:3px solid #1f3c88;">
                <?= e($parent['review_text']) ?>
            </blockquote>
            <form method="post">
                <input type="hidden" name="parent_id" value="<?= $parentId ?>">
                <div class="form-group">
                    <label>Текст ответа</label>
                    <textarea name="review_text" rows="4" required></textarea>
                </div>
                <button type="submit" class="button">Отправить ответ</button>
            </form>
        <?php else: ?>
            <p>Нет прав для ответа.</p>
        <?php endif; ?>
    <?php elseif ($alreadyReviewed && !$isAdmin): ?>
        <!-- Пользователь уже оставил отзыв -->
        <h3>Вы уже оставляли отзыв</h3>
        <p>Спасибо! Вы можете просмотреть отзывы других пользователей ниже.</p>
    <?php else: ?>
        <!-- Форма нового корневого отзыва -->
        <h3>Оставить отзыв</h3>
        <form method="post">
            <div class="form-group">
                <label>Оценка (1-5)</label>
                <input type="number" name="rating" min="1" max="5" value="5">
            </div>
            <div class="form-group">
                <label>Текст отзыва</label>
                <textarea name="review_text" rows="4" required></textarea>
            </div>
            <button type="submit" class="button">Отправить</button>
        </form>
    <?php endif; ?>
</div>

<!-- Дерево всех отзывов -->
<div class="card">
    <h2>Все отзывы</h2>
    <?php if ($reviewsTree): ?>
        <?php foreach ($reviewsTree as $root): ?>
            <!-- Один корневой отзыв -->
            <div style="margin-bottom:20px; border-bottom:1px solid #e2e8f4; padding-bottom:15px;">
                <strong><?= e($root['nickname'] ?? $root['email']) ?></strong>
                <?php if ($root['rating']): ?>
                    <span>Оценка: <?= $root['rating'] ?>/5</span>
                <?php endif; ?>
                <p><?= nl2br(e($root['review_text'])) ?></p>
                <small><?= $root['created_at'] ?></small>
                <?php if ($isAdmin): ?>
                    — <a href="?id=<?= $taskId ?>&reply_to=<?= $root['id'] ?>">Ответить</a>
                <?php endif; ?>

                <!-- Ответы администратора -->
                <?php if (!empty($root['replies'])): ?>
                    <div style="margin-left:30px; margin-top:10px;">
                        <?php foreach ($root['replies'] as $reply): ?>
                            <div style="background:#f0f4ff; border-left:3px solid #1f3c88; padding:8px; margin-bottom:8px; border-radius:6px;">
                                <strong><?= e($reply['nickname'] ?? $reply['email']) ?></strong>
                                <?php if ($reply['rating']): ?>(оценка: <?= $reply['rating'] ?>/5)<?php endif; ?>
                                <p><?= nl2br(e($reply['review_text'])) ?></p>
                                <small><?= $reply['created_at'] ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>Пока нет отзывов.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>