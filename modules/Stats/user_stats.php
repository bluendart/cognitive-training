<?php
/**
 * Страница личной статистики пользователя.
 *
 * Показывает:
 * - сводку (всего попыток, успешных, успешность, заработано монет),
 * - рейтинг среди всех пользователей (место и топ‑процентиль),
 * - график попыток за последние 7 дней (через Chart.js).
 *
 * Все данные извлекаются через StatisticsService.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

$container     = require __DIR__ . '/../../config/container.php';
$statsService  = $container->get('statisticsService');
$flash         = $container->get('flash');

requireAuth();

$userId = $_SESSION['user']['id'];

// Персональная сводка
$stats = $statsService->getPersonalStats($userId);

// Данные по дням за последние 7 дней для графика
$startDate     = date('Y-m-d', strtotime('-6 days'));
$endDate       = date('Y-m-d');
$attemptsByDay = $statsService->getAttemptsOverTime($userId, 'daily', $startDate, $endDate . ' 23:59:59');

// Подготавливаем массивы для подписей, общего числа попыток и успешных
$labels = $counts = $successCounts = [];
for ($d = strtotime($startDate); $d <= strtotime($endDate); $d += 86400) {
    $day     = date('Y-m-d', $d);
    $labels[] = date('d.m', $d);       // формат «ДД.ММ»
    $found   = false;
    // Ищем соответствующую запись в данных из БД
    foreach ($attemptsByDay as $row) {
        if ($row['period'] === $day) {
            $counts[]        = (int) $row['count'];
            $successCounts[] = (int) $row['successful'];
            $found = true;
            break;
        }
    }
    if (!$found) {
        // Если за день нет записей – ставим нули
        $counts[]        = 0;
        $successCounts[] = 0;
    }
}

// Рейтинги и процентили
$totalUsers         = $statsService->getTotalUsers();
$rankAttempts       = $statsService->getUserRankByAttempts($userId);
$rankSuccess        = $statsService->getUserRankBySuccess($userId);
$rankCoins          = $statsService->getUserRankByCoins($userId);
$percentileAttempts = $totalUsers > 0 ? round(($rankAttempts / $totalUsers) * 100) : 100;
$percentileSuccess  = $totalUsers > 0 ? round(($rankSuccess / $totalUsers) * 100) : 100;
$percentileCoins    = $totalUsers > 0 ? round(($rankCoins / $totalUsers) * 100) : 100;

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="card">
    <h1>Моя статистика</h1>
    <!-- Четыре ключевых показателя -->
    <div class="profile-stats-grid">
        <div class="card profile-stat-card">
            <h3>Всего попыток</h3>
            <div class="profile-stat-value"><?= $stats['total_attempts'] ?></div>
        </div>
        <div class="card profile-stat-card">
            <h3>Успешных</h3>
            <div class="profile-stat-value"><?= $stats['successful'] ?></div>
        </div>
        <div class="card profile-stat-card">
            <h3>Успешность</h3>
            <div class="profile-stat-value"><?= $stats['success_rate'] ?>%</div>
        </div>
        <div class="card profile-stat-card">
            <h3>Заработано монет</h3>
            <div class="profile-stat-value"><?= $stats['total_coins'] ?> <img src="/assets/images/money.png" alt="монеты" class="coin-icon"></div>
        </div>
    </div>
</div>

<div class="card">
    <h2>Ваше положение среди пользователей</h2>
    <!-- Три рейтинга с процентилями -->
    <div class="profile-stats-grid">
        <div class="card profile-stat-card">
            <h3>По попыткам</h3>
            <div class="profile-stat-value">#<?= $rankAttempts ?></div>
            <p>Вы входите в топ <?= $percentileAttempts ?>%</p>
        </div>
        <div class="card profile-stat-card">
            <h3>По успешным</h3>
            <div class="profile-stat-value">#<?= $rankSuccess ?></div>
            <p>Топ <?= $percentileSuccess ?>%</p>
        </div>
        <div class="card profile-stat-card">
            <h3>По монетам</h3>
            <div class="profile-stat-value">#<?= $rankCoins ?></div>
            <p>Топ <?= $percentileCoins ?>%</p>
        </div>
    </div>
    <p style="text-align:center; color:#667085;">Меньшее число места — выше рейтинг. Процент показывает, сколько пользователей вы опережаете.</p>
</div>

<div class="card">
    <h2>Попытки за последние 7 дней</h2>
    <?php if (array_sum($counts) > 0): ?>
        <!-- Холст для графика – заполняется через Chart.js -->
        <canvas id="attemptsChart" height="100"></canvas>
    <?php else: ?>
        <p>За последнюю неделю попыток не было.</p>
    <?php endif; ?>
</div>

<?php if (array_sum($counts) > 0): ?>
<!-- Подключаем библиотеку и строим столбчатый график -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    const ctx = document.getElementById('attemptsChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [
                {
                    label: 'Всего попыток',
                    data: <?= json_encode($counts) ?>,
                    backgroundColor: '#1f3c88'
                },
                {
                    label: 'Успешных',
                    data: <?= json_encode($successCounts) ?>,
                    backgroundColor: '#388e3c'
                }
            ]
        },
        options: {
            responsive: true,
            scales: { y: { beginAtZero: true, precision: 0 } }
        }
    });
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>