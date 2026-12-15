<?php

namespace App\Service;

use App\DTO\ModerateMessageDto;

interface ModerationServiceInterface
{
    /**
     * Проверяет текст и возвращает результат модерации.
     *
     * @throws \Exception
     */
    public function moderateMessage(string $text): ModerateMessageDto;
}
