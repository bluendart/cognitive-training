<?php
/**
 * Пересчёт эффективности заданий.
 *
 * Запускает агрегацию статистики по всем заданиям и записывает результат в таблицу task_effectiveness.
 * Требует прав администратора.
 *
 * @uses \App\Services\StatisticsService::recalculateEffectiveness()
 */

require_once '../includes/auth.php';
require_once '../includes/functions.php';

$container     = require '../config/container.php';
// Получаем сервис для работы со статистикой
$statsService  = $container->get('statisticsService');
// Получаем объект flash-сообщений
$flash         = $container->get('flash');

// Только администратор может пересчитать эффективность
requireAdmin();

// Запускаем пересчёт (агрегирует данные из task_attempts в task_effectiveness)
$statsService->recalculateEffectiveness();

// Добавляем flash-сообщение об успешном завершении
$flash->add('recalculated', 'Эффективность заданий пересчитана');

// Возвращаемся на страницу отчётов
redirect('reports.php');