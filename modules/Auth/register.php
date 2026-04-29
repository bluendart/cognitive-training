<?php
/**
 * Страница регистрации нового пользователя.
 *
 * Принимает данные формы, валидирует их через AuthService,
 * создаёт учётную запись и отображает сообщение об успехе.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

use App\Services\AuthService;

// Если уже авторизованы – в личный кабинет
if (isAuthenticated()) {
    redirect('/profile.php');
}

$container   = require __DIR__ . '/../../config/container.php';
$authService = $container->get('authService');
$flash       = $container->get('flash');
$errors      = [];
$success     = '';

// Обработка POST‑запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'last_name'  => trim($_POST['last_name'] ?? ''),
        'first_name' => trim($_POST['first_name'] ?? ''),
        'nickname'   => trim($_POST['nickname'] ?? ''),
        'email'      => trim($_POST['email'] ?? ''),
        'password'   => $_POST['password'] ?? '',
    ];

    // Валидация данных через сервис
    $errors = $authService->validateRegistrationData($data);

    // Если ошибок нет – создаём пользователя
    if (empty($errors)) {
        $authService->register($data);
        $flash->add('success', 'Регистрация прошла успешно. Теперь войдите в систему.');
        redirect('login.php');
    }
}

require_once __DIR__ . '/../../includes/header.php';

// Flash‑сообщение об успехе показывается после редиректа (если есть)
$success = $flash->get('success');
if ($success) {
    echo '<div class="success">' . e(reset($success)) . '</div>';
}
?>

<div class="card">
    <h1>Регистрация</h1>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" novalidate>
        <div class="form-group">
            <label for="last_name">Фамилия</label>
            <input type="text" id="last_name" name="last_name" required
                   value="<?= e($_POST['last_name'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label for="first_name">Имя</label>
            <input type="text" id="first_name" name="first_name" required
                   value="<?= e($_POST['first_name'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label for="nickname">Псевдоним (необязательно)</label>
            <input type="text" id="nickname" name="nickname"
                   value="<?= e($_POST['nickname'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required
                   value="<?= e($_POST['email'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" required
                   placeholder="Минимум 8 символов, буквы, цифры, спецсимволы">
        </div>

        <button type="submit">Зарегистрироваться</button>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>