<?php

namespace App\Core;

/**
 * Управление одноразовыми flash‑сообщениями.
 *
 * Flash‑сообщения хранятся в сессии и автоматически удаляются
 * после первого чтения. Это позволяет передавать уведомления
 * между запросами (например, после редиректа).
 *
 * Каждое сообщение принадлежит определённой группе (success, error, task_result…),
 * что упрощает стилизацию и фильтрацию в шаблонах.
 */
class Flash
{
    /**
     * Ключ в массиве $_SESSION, под которым хранятся все flash‑сообщения.
     *
     * @var string
     */
    private string $key = '_flash';

    /**
     * Добавить сообщение в указанную группу.
     *
     * @param string $type    Группа сообщения (например 'success', 'error', 'task_result').
     * @param string $message Текст сообщения.
     */
    public function add(string $type, string $message): void
    {
        $_SESSION[$this->key][$type][] = $message;
    }

    /**
     * Получить сообщения заданной группы и сразу удалить их из сессии.
     *
     * Если тип не указан, возвращает все сообщения и полностью очищает flash‑хранилище.
     * Сообщения извлекаются только один раз — при следующем запросе их уже не будет.
     *
     * @param string|null $type Группа сообщений или null для извлечения всех сообщений.
     * @return array Массив сообщений (пустой, если нет сохранённых).
     */
    public function get(?string $type = null): array
    {
        $flash = $_SESSION[$this->key] ?? [];

        if ($type !== null) {
            // Извлекаем только сообщения конкретной группы
            $messages = $flash[$type] ?? [];
            unset($_SESSION[$this->key][$type]);
            // Если других групп не осталось, удаляем весь flash‑массив
            if (empty($_SESSION[$this->key])) {
                unset($_SESSION[$this->key]);
            }
            return $messages;
        }

        // Извлекаем все сообщения и полностью очищаем хранилище
        unset($_SESSION[$this->key]);
        return $flash;
    }

    /**
     * Проверить, есть ли сохранённые сообщения.
     *
     * Можно запросить проверку как всех сообщений, так и конкретной группы.
     *
     * @param string|null $type Группа для проверки или null для проверки всех.
     * @return bool true, если есть хотя бы одно сообщение.
     */
    public function has(?string $type = null): bool
    {
        $flash = $_SESSION[$this->key] ?? [];

        if ($type !== null) {
            return !empty($flash[$type]);
        }

        return !empty($flash);
    }
}