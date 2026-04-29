<?php

namespace Tests\Unit\Models;

use App\Models\AdminTask;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Unit-тесты для модели AdminTask.
 *
 * Проверяют корректность работы CRUD-операций с заданиями:
 * - создание задания и его последующее получение,
 * - обновление полей задания,
 * - удаление задания и проверка, что оно действительно удалено.
 *
 * Все тесты используют тестовую БД, которая очищается перед каждым тестом,
 * что гарантирует изолированность и повторяемость результатов.
 */
class AdminTaskTest extends TestCase
{
    /** @var PDO Подключение к тестовой БД */
    private PDO $pdo;

    /** @var AdminTask Экземпляр модели */
    private AdminTask $model;

    /**
     * Подготовка окружения перед каждым тестом:
     * - очищает связанные таблицы,
     * - создаёт минимально необходимые записи-связки (категория, модуль, тип задания),
     * - инициализирует модель.
     */
    protected function setUp(): void
    {
        $this->pdo = require __DIR__ . '/../../../config/test_db.php';
        $this->pdo->exec("DELETE FROM tasks");
        $this->pdo->exec("DELETE FROM task_types");
        $this->pdo->exec("DELETE FROM modules");
        $this->pdo->exec("DELETE FROM skill_categories");

        $this->pdo->exec("INSERT INTO skill_categories (id, title, slug) VALUES (1, 'Cat', 'cat')");
        $this->pdo->exec("INSERT INTO modules (id, category_id, title, slug) VALUES (1, 1, 'Mod', 'mod')");
        $this->pdo->exec("INSERT INTO task_types (id, name, handler_class) VALUES (1, 'test', 'TestHandler')");

        $this->model = new AdminTask($this->pdo);
    }

    /**
     * Тест создания задания и получения списка всех заданий.
     *
     * Проверяет:
     * - метод create() возвращает положительный ID,
     * - созданное задание появляется в списке getAll().
     */
    public function testCreateAndGetAll()
    {
        $id = $this->model->create([
            'module_id'    => 1,
            'task_type_id' => 1,
            'title'        => 'Unit Task',
            'prompt'       => 'Prompt',
            'content'      => '{}',
            'reward_coins' => 5,
            'is_active'    => true,
        ]);
        $this->assertGreaterThan(0, $id);

        $tasks = $this->model->getAll();
        $this->assertCount(1, $tasks);
        $this->assertEquals('Unit Task', $tasks[0]['title']);
    }

    /**
     * Тест обновления задания.
     *
     * Проверяет, что после вызова update() поля title и is_active меняются
     * на переданные значения.
     */
    public function testUpdate()
    {
        $id = $this->model->create([
            'module_id'    => 1,
            'task_type_id' => 1,
            'title'        => 'Original',
            'prompt'       => 'p',
            'content'      => '{}',
            'reward_coins' => 1,
            'is_active'    => false,
        ]);
        $this->model->update($id, [
            'module_id'    => 1,
            'task_type_id' => 1,
            'title'        => 'Updated',
            'prompt'       => 'p2',
            'content'      => '{}',
            'reward_coins' => 2,
            'is_active'    => true,
        ]);
        $task = $this->model->getByIdWithType($id);
        $this->assertEquals('Updated', $task['title']);
        $this->assertEquals(1, $task['is_active']);
    }

    /**
     * Тест удаления задания.
     *
     * Проверяет, что после вызова delete() метод getByIdWithType()
     * возвращает null — задание действительно удалено.
     */
    public function testDelete()
    {
        $id = $this->model->create([
            'module_id'    => 1,
            'task_type_id' => 1,
            'title'        => 'ToDelete',
            'prompt'       => 'x',
            'content'      => '{}',
            'reward_coins' => 0,
            'is_active'    => false,
        ]);
        $this->model->delete($id);
        $this->assertNull($this->model->getByIdWithType($id));
    }

    /**
     * Очистка после каждого теста: удаляем все задания и связанные сущности.
     */
    protected function tearDown(): void
    {
        $this->pdo->exec("DELETE FROM tasks");
        $this->pdo->exec("DELETE FROM task_types");
        $this->pdo->exec("DELETE FROM modules");
        $this->pdo->exec("DELETE FROM skill_categories");
    }
}