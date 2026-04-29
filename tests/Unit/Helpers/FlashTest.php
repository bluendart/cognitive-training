<?php

namespace Tests\Unit\Helpers;

use App\Core\Flash;
use PHPUnit\Framework\TestCase;

/**
 * Unit‑тесты для класса Flash (одноразовые сообщения).
 *
 * Проверяют, что:
 * - сообщения корректно добавляются в разные группы,
 * - после извлечения сообщения удаляются (одноразовость),
 * - метод get() без параметров возвращает все сообщения и очищает хранилище,
 * - метод has() правильно определяет наличие сообщений.
 *
 * Эти тесты гарантируют, что flash‑сообщения будут отображаться
 * ровно один раз и не "засоряют" последующие запросы.
 */
class FlashTest extends TestCase
{
    /**
     * Перед каждым тестом сбрасываем глобальную сессию,
     * чтобы эмулировать чистое состояние.
     */
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    /**
     * Проверяет добавление двух сообщений в одну группу
     * и их последующее извлечение.
     */
    public function testAddAndGetSingleType(): void
    {
        $flash = new Flash();
        $flash->add('success', 'Отлично!');
        $flash->add('success', 'Супер!');
        
        $messages = $flash->get('success');
        $this->assertCount(2, $messages);
        $this->assertEquals('Отлично!', $messages[0]);
        $this->assertEquals('Супер!', $messages[1]);
    }

    /**
     * Убеждаемся, что после вызова get() сообщения удаляются.
     */
    public function testGetRemovesMessages(): void
    {
        $flash = new Flash();
        $flash->add('error', 'Ошибка');
        $flash->get('error');
        
        $this->assertEmpty($flash->get('error'));
    }

    /**
     * Проверяет, что get() без параметров возвращает все сообщения
     * и полностью очищает flash‑хранилище.
     */
    public function testGetAllReturnsAllAndClears(): void
    {
        $flash = new Flash();
        $flash->add('info', 'Инфо');
        $flash->add('warning', 'Предупреждение');
        
        $all = $flash->get();
        $this->assertCount(2, $all);
        $this->assertArrayHasKey('info', $all);
        $this->assertArrayHasKey('warning', $all);
        
        // Повторный вызов должен вернуть пустой массив
        $this->assertEmpty($flash->get());
    }

    /**
     * Проверяет метод has() для существующих и отсутствующих групп.
     */
    public function testHasReturnsCorrectly(): void
    {
        $flash = new Flash();
        $this->assertFalse($flash->has('success'));
        
        $flash->add('success', 'Ок');
        $this->assertTrue($flash->has('success'));
        $this->assertFalse($flash->has('error'));
    }
}