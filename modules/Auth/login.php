<?php
/**
 * Страница входа в систему.
 *
 * Позволяет пользователю авторизоваться, отправив email и пароль.
 * При успешной аутентификации записывает данные в сессию и перенаправляет
 * в личный кабинет.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

use App\Services\AuthService;

// Если пользователь уже вошёл, перенаправляем в профиль
if (isAuthenticated()) {
    redirect('/profile.php');
}

// Получаем сервисы из DI‑контейнера
$container   = require __DIR__ . '/../../config/container.php';
$authService = $container->get('authService');
$flash       = $container->get('flash');
$error       = '';

// Обработка отправки формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Проверяем, что поля не пусты
    if ($email === '' || $password === '') {
        $error = 'Введите email и пароль.';
    } else {
        // Попытка аутентификации через сервис
        $user = $authService->login($email, $password);
        if ($user) {
            // Сохраняем основные данные пользователя в сессии
            $_SESSION['user'] = [
                'id'           => $user['id'],
                'last_name'    => $user['last_name'],
                'first_name'   => $user['first_name'],
                'nickname'     => $user['nickname'],
                'email'        => $user['email'],
                'role'         => $user['role'],
                'coin_balance' => $user['coin_balance'],
            ];

            // Логируем факт входа
            logActivity($container->get('pdo'), $user['id'], 'login', 'user', $user['id'], 'Вход в систему');
            redirect('profile.php');
        } else {
            $error = 'Неверный email или пароль.';
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="card">
    <h1>Вход</h1>

    <?php if ($error): ?>
        <div class="error"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- Форма входа (novalidate – валидация происходит на сервере) -->
    <form method="post" novalidate>
        <div class="form-group">
            <label for="email">Email</label>
            <!-- Значение сохраняется после неудачной отправки -->
            <input type="email" id="email" name="email" required
                   value="<?= e($_POST['email'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit">Войти</button>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>