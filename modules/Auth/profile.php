<?php
/**
 * Личный кабинет пользователя.
 *
 * Показывает основную информацию о пользователе, статистику,
 * прогресс по модулям и последние выполненные задания.
 * Администратор видит дополнительные ссылки на управление заданиями и модулями.
 *
 * Требует авторизации.
 */

require_once __DIR__ . '/../../config/db.php'; // для прямых запросов (в будущем заменим на контейнер)
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

$container = require __DIR__ . '/../../config/container.php';
$flash     = $container->get('flash');

// Доступ только для авторизованных пользователей
requireAuth();

$userId = $_SESSION['user']['id'];

// Получаем актуальные данные пользователя из базы
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Считаем количество попыток пользователя
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM task_attempts WHERE user_id = ?');
$countStmt->execute([$userId]);
$completedTasksCount = (int)$countStmt->fetchColumn();

// Последние 10 попыток с названиями заданий
$attemptsStmt = $pdo->prepare('
    SELECT ta.*, t.title
    FROM task_attempts ta
    JOIN tasks t ON t.id = ta.task_id
    WHERE ta.user_id = ?
    ORDER BY ta.created_at DESC
    LIMIT 10
');
$attemptsStmt->execute([$userId]);
$attempts = $attemptsStmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
?>

<!-- Hero‑секция профиля -->
<section class="profile-hero">
    <div class="profile-hero-card">
        <div class="profile-avatar">
            <!-- Берём первую букву имени для аватара -->
            <?= mb_strtoupper(mb_substr($user['first_name'], 0, 1)) ?>
        </div>

        <div class="profile-main-info">
            <h1><?= e($user['first_name'] . ' ' . $user['last_name']) ?></h1>
            <p class="profile-subtitle">
                Личный кабинет пользователя системы когнитивной тренировки
            </p>

            <div class="profile-badges">
                <span class="profile-badge">Роль: <?= e($user['role']) ?></span>
                <span class="profile-badge">Псевдоним: <?= e($user['nickname'] ?: 'не указан') ?></span>
            </div>
        </div>
    </div>
</section>

<!-- Блок административных ссылок – виден только администраторам -->
<?php if (isAdmin()): ?>
<section class="landing-section">
    <div class="card">
        <h2>Администрирование</h2>
        <div class="cta-actions" style="justify-content: flex-start;">
            <a href="admin/tasks.php" class="button">Управление заданиями</a>
            <a href="admin/modules.php" class="button button-secondary">Управление модулями</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Кнопка перехода к статистике -->
<section class="landing-section">
    <div class="card" style="text-align:center;">
        <a href="/user_stats.php" class="button">Моя статистика</a>
    </div>
</section>

<!-- Три карточки с основными показателями -->
<section class="profile-stats-grid">
    <div class="card profile-stat-card">
        <h3>Игровая валюта</h3>
        <div class="profile-stat-value">
            <span><?= (int)$user['coin_balance'] ?> <img src="/assets/images/money.png" alt="монеты" class="coin-icon"></span>
        </div>
        <p>Количество монет, полученных за прохождение заданий.</p>
    </div>

    <div class="card profile-stat-card">
        <h3>Пройдено заданий</h3>
        <div class="profile-stat-value"><?= $completedTasksCount ?></div>
        <p>Количество сохранённых прохождений в системе.</p>
    </div>

    <div class="card profile-stat-card">
        <h3>Email</h3>
        <div class="profile-stat-small"><?= e($user['email']) ?></div>
        <p>Контактные данные пользователя.</p>
    </div>
</section>

<!-- Блок с подробными данными пользователя -->
<section class="landing-section">
    <div class="card">
        <h2>Данные пользователя</h2>
        <div class="profile-info-grid">
            <div class="profile-info-item">
                <span>Имя</span>
                <strong><?= e($user['first_name']) ?></strong>
            </div>
            <div class="profile-info-item">
                <span>Фамилия</span>
                <strong><?= e($user['last_name']) ?></strong>
            </div>
            <div class="profile-info-item">
                <span>Псевдоним</span>
                <strong><?= e($user['nickname'] ?: '—') ?></strong>
            </div>
            <div class="profile-info-item">
                <span>Email</span>
                <strong><?= e($user['email']) ?></strong>
            </div>
        </div>
    </div>
</section>

<!-- Прогресс по модулям (вычисляется как сумма достигнутых уровней к сумме максимальных) -->
<section class="landing-section">
    <div class="card">
        <h2>Прогресс по модулям</h2>
        <?php
        // 1) Получаем все активные модули с названиями категорий
        $modulesStmt = $pdo->prepare('
            SELECT m.id, m.title, c.title AS category
            FROM modules m
            JOIN skill_categories c ON m.category_id = c.id
            WHERE m.is_active = 1
            ORDER BY c.sort_order, m.sort_order
        ');
        $modulesStmt->execute();
        $modules = $modulesStmt->fetchAll(PDO::FETCH_ASSOC);

        // 2) Подготавливаем запросы для заданий модуля и уровня пользователя
        $tasksStmt = $pdo->prepare('
            SELECT id, content FROM tasks WHERE module_id = ? AND is_active = 1
        ');
        $userLevelStmt = $pdo->prepare('
            SELECT current_level FROM user_task_settings WHERE user_id = ? AND task_id = ?
        ');

        $progressRows = [];

        // Проходим по каждому модулю
        foreach ($modules as $module) {
            $tasksStmt->execute([$module['id']]);
            $tasks = $tasksStmt->fetchAll(PDO::FETCH_ASSOC);

            $totalMaxLevel = 0;    // сумма максимальных уровней всех заданий модуля
            $userTotalLevel = 0;   // сумма достигнутых уровней пользователя

            foreach ($tasks as $task) {
                $content = json_decode($task['content'], true);
                $maxLevel = (int)($content['max_level'] ?? 0);
                if ($maxLevel === 0) {
                    // Задания без max_level не влияют на прогресс
                    continue;
                }
                $totalMaxLevel += $maxLevel;

                // Текущий уровень пользователя по этому заданию
                $userLevelStmt->execute([$userId, $task['id']]);
                $userLevel = (int)$userLevelStmt->fetchColumn();
                $userTotalLevel += min($userLevel, $maxLevel);
            }

            // Вычисляем процент прогресса
            $percent = ($totalMaxLevel > 0) ? round($userTotalLevel / $totalMaxLevel * 100) : 0;
            $progressRows[] = [
                'category' => $module['category'],
                'title'    => $module['title'],
                'user'     => $userTotalLevel,
                'max'      => $totalMaxLevel,
                'percent'  => $percent,
            ];
        }
        ?>

        <?php if (!empty($progressRows)): ?>
            <table class="admin-table" style="width:100%;">
                <thead>
                    <tr><th>Категория</th><th>Модуль</th><th>Прогресс</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($progressRows as $row): ?>
                        <tr>
                            <td><?= e($row['category']) ?></td>
                            <td><?= e($row['title']) ?></td>
                            <td>
                                <!-- Визуальная полоса прогресса -->
                                <div style="background:#e2e8f4; border-radius:10px; overflow:hidden;">
                                    <div style="width:<?= $row['percent'] ?>%; background:#1f3c88; color:#fff; text-align:center; padding:4px 0; font-size:13px;">
                                        <?= $row['user'] ?>/<?= $row['max'] ?> (<?= $row['percent'] ?>%)
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Пока нет данных о прогрессе.</p>
        <?php endif; ?>
    </div>
</section>

<!-- Последние 10 выполненных заданий -->
<section class="landing-section">
    <div class="card">
        <h2>Последние выполненные задания</h2>

        <?php if ($attempts): ?>
            <div class="attempts-list">
                <?php foreach ($attempts as $attempt): ?>
                    <div class="attempt-item">
                        <div class="attempt-item-left">
                            <h3><?= e($attempt['title']) ?></h3>
                            <p>Дата выполнения: <?= e($attempt['created_at']) ?></p>
                        </div>

                        <div class="attempt-item-right">
                            <span class="attempt-coins">
                                +<?= (int)$attempt['earned_coins'] ?> <img src="/assets/images/money.png" alt="монеты" class="coin-icon">
                            </span>
                            <span class="attempt-status <?= (int)$attempt['is_correct'] === 1 ? 'status-success' : 'status-warning' ?>">
                                <?= (int)$attempt['is_correct'] === 1 ? 'Выполнено успешно' : 'Есть ошибки' ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>Пока нет сохранённых прохождений.</p>
        <?php endif; ?>
    </div>
</section>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>