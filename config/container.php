<?php
/**
 * Конфигурация DI-контейнера.
 *
 * Создаёт экземпляр Container, регистрирует все основные зависимости
 * (PDO, Flash, модели, сервисы) и возвращает готовый контейнер.
 * TaskService не регистрируется, потому что требует передачи конкретного
 * обработчика задания, который определяется динамически в контроллерах.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Container;
use App\Core\Flash;
use App\Models\User;
use App\Models\Task;
use App\Models\TaskAttempt;
use App\Models\Review;
use App\Models\Poem;
use App\Models\AdminTask;
use App\Models\Module;
use App\Services\AuthService;
use App\Services\StatisticsService;
use App\Services\ReviewService;
use App\Services\PoemService;

// Подключаем файл, который возвращает готовый экземпляр PDO
$pdo = require __DIR__ . '/db.php';

// Создаём пустой контейнер
$container = new Container();

// ----- Базовые объекты -----

// Регистрируем PDO как разделяемый ресурс (singleton)
$container->set('pdo', function () use ($pdo) {
    return $pdo;
});

// Flash-сообщения – новый экземпляр при каждом запросе
$container->set('flash', function () {
    return new Flash();
});

// ----- Модели (каждая получает PDO через контейнер) -----

$container->set('userModel', function (Container $c) {
    return new User($c->get('pdo'));
});
$container->set('taskModel', function (Container $c) {
    return new Task($c->get('pdo'));
});
$container->set('taskAttemptModel', function (Container $c) {
    return new TaskAttempt($c->get('pdo'));
});
$container->set('reviewModel', function (Container $c) {
    return new Review($c->get('pdo'));
});
$container->set('poemModel', function (Container $c) {
    return new Poem($c->get('pdo'));
});
$container->set('adminTaskModel', function (Container $c) {
    return new AdminTask($c->get('pdo'));
});
$container->set('moduleModel', function (Container $c) {
    return new Module($c->get('pdo'));
});

// ----- Сервисы -----

$container->set('authService', function (Container $c) {
    return new AuthService($c->get('pdo'));
});
$container->set('statisticsService', function (Container $c) {
    return new StatisticsService($c->get('pdo'));
});
$container->set('reviewService', function (Container $c) {
    return new ReviewService($c->get('pdo'));
});
$container->set('poemService', function (Container $c) {
    return new PoemService($c->get('pdo'));
});

/*
 * TaskService не регистрируется в контейнере, потому что его конструктор
 * требует не только PDO, но и конкретный AbstractTaskHandler.
 * Контроллеры создают TaskService вручную, получая PDO из контейнера
 * и handler из реестра.
 */

// Возвращаем сконфигурированный контейнер
return $container;