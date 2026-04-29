<?php

namespace App\Models;

use PDO;

/**
 * Модель для работы с категориями и модулями.
 *
 * Содержит методы для CRUD‑операций над skill_categories и modules,
 * а также выборки данных для административных и публичных страниц.
 */
class Module
{
    /** @var PDO Активное соединение с базой данных */
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Получить все модули (id и title) для выпадающих списков.
     *
     * @return array Массив модулей
     */
    public function getAll(): array
    {
        return $this->pdo->query("SELECT id, title FROM modules ORDER BY sort_order")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Получить все активные категории навыков.
     *
     * @return array Массив категорий
     */
    public function getAllCategories(): array
    {
        return $this->pdo->query("SELECT * FROM skill_categories ORDER BY sort_order")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Получить все модули с присоединением названий категорий.
     *
     * @return array Массив модулей с ключом cat_title
     */
    public function getAllWithCategory(): array
    {
        return $this->pdo->query(
            "SELECT m.*, c.title as cat_title
             FROM modules m
             JOIN skill_categories c ON m.category_id = c.id
             ORDER BY c.sort_order, m.sort_order"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Удалить модуль по ID.
     *
     * @param int $id ID модуля
     */
    public function deleteModule(int $id): void
    {
        $this->pdo->prepare("DELETE FROM modules WHERE id = ?")->execute([$id]);
    }

    /**
     * Удалить категорию по ID.
     *
     * @param int $id ID категории
     */
    public function deleteCategory(int $id): void
    {
        $this->pdo->prepare("DELETE FROM skill_categories WHERE id = ?")->execute([$id]);
    }

    /**
     * Получить категорию по ID.
     *
     * @param int $id ID категории
     * @return array|null Данные категории или null
     */
    public function getCategoryById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM skill_categories WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Создать новую категорию.
     *
     * @param string $title       Название
     * @param string $slug        Slug (уникальный идентификатор)
     * @param string $description Описание
     * @param int    $sortOrder   Порядковый номер
     * @return int ID созданной категории
     */
    public function createCategory(string $title, string $slug, string $description, int $sortOrder): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO skill_categories (title, slug, description, sort_order) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$title, $slug, $description, $sortOrder]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Обновить категорию.
     *
     * @param int    $id          ID категории
     * @param string $title       Новое название
     * @param string $slug        Новый slug
     * @param string $description Новое описание
     * @param int    $sortOrder   Новый порядок
     */
    public function updateCategory(int $id, string $title, string $slug, string $description, int $sortOrder): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE skill_categories SET title=?, slug=?, description=?, sort_order=? WHERE id=?"
        );
        $stmt->execute([$title, $slug, $description, $sortOrder, $id]);
    }

    /**
     * Получить модуль по ID.
     *
     * @param int $id ID модуля
     * @return array|null Данные модуля или null
     */
    public function getModuleById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM modules WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Создать новый модуль.
     *
     * @param int    $categoryId ID категории
     * @param string $title      Название модуля
     * @param string $slug       Уникальный slug
     * @param string $description Описание
     * @param string $difficulty  Уровень сложности (easy, medium, hard)
     * @param int    $sortOrder  Порядковый номер
     * @return int ID созданного модуля
     */
    public function createModule(int $categoryId, string $title, string $slug, string $description, string $difficulty, int $sortOrder): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO modules (category_id, title, slug, description, difficulty_level, sort_order) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$categoryId, $title, $slug, $description, $difficulty, $sortOrder]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Обновить модуль.
     *
     * @param int    $id          ID модуля
     * @param int    $categoryId  ID категории
     * @param string $title       Новое название
     * @param string $slug        Новый slug
     * @param string $description Новое описание
     * @param string $difficulty  Новая сложность
     * @param int    $sortOrder   Новый порядок
     */
    public function updateModule(int $id, int $categoryId, string $title, string $slug, string $description, string $difficulty, int $sortOrder): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE modules SET category_id=?, title=?, slug=?, description=?, difficulty_level=?, sort_order=? WHERE id=?"
        );
        $stmt->execute([$categoryId, $title, $slug, $description, $difficulty, $sortOrder, $id]);
    }

    /**
     * Получить модуль с названиями категории (title и slug) для страницы модуля.
     *
     * @param int $id ID модуля
     * @return array|null Данные модуля с полями category_title и category_slug, или null
     */
    public function getModuleWithCategory(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.*, sc.title AS category_title, sc.slug AS category_slug
             FROM modules m
             JOIN skill_categories sc ON sc.id = m.category_id
             WHERE m.id = ? AND m.is_active = 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}