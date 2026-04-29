<?php
/**
 * Страница «Курсы».
 *
 * Показывает все активные категории и вложенные в них модули.
 * Использует модель ModuleModel для получения данных.
 */

require_once __DIR__ . '/../../includes/header.php';

$container   = require __DIR__ . '/../../config/container.php';
$moduleModel = $container->get('moduleModel');

// Получаем список всех категорий (память, внимание, мышление)
$categories = $moduleModel->getAllCategories();

/**
 * Возвращает путь к изображению категории по её slug.
 * Используется для визуального оформления карточек.
 */
function getCategoryImage(string $slug): string
{
    return match ($slug) {
        'memory'        => 'assets/images/category-memory.jpg',
        'attention'     => 'assets/images/category-attention.jpg',
        'thinking-logic'=> 'assets/images/category-thinking.jpg',
        default         => 'assets/images/category-memory.jpg',
    };
}
?>

<section class="page-hero">
    <div class="card page-hero-card">
        <h1>Курсы и направления тренировки</h1>
        <p>
            Здесь представлены основные направления развития когнитивных навыков.
            Каждый раздел содержит тематические модули и практические задания.
        </p>
    </div>
</section>

<section class="categories-grid-section">
    <div class="categories-grid">
        <?php foreach ($categories as $category): ?>
            <div class="category-card">
                <!-- Изображение категории подбирается по slug -->
                <div class="category-image">
                    <img src="<?= e(getCategoryImage($category['slug'])) ?>" alt="<?= e($category['title']) ?>">
                </div>

                <div class="category-content">
                    <h2><?= e($category['title']) ?></h2>
                    <p><?= e($category['description'] ?? '') ?></p>

                    <?php
                    // Для каждой категории получаем активные модули
                    $modulesStmt = $container->get('pdo')->prepare(
                        'SELECT * FROM modules WHERE category_id = ? AND is_active = 1 ORDER BY sort_order'
                    );
                    $modulesStmt->execute([$category['id']]);
                    $modules = $modulesStmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>

                    <?php if ($modules): ?>
                        <div class="category-modules">
                            <?php foreach ($modules as $module): ?>
                                <div class="mini-module-card">
                                    <h3><?= e($module['title']) ?></h3>
                                    <p><?= e($module['description'] ?? '') ?></p>
                                    <!-- Ссылка на отдельную страницу модуля -->
                                    <a class="button" href="module.php?id=<?= (int)$module['id'] ?>">Открыть модуль</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="empty-text">В этом разделе пока нет доступных модулей.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>