<?php

namespace App\DTO;

final class ModerateMessageDto
{
    public function __construct(
        public bool $isAllowed,

        public string $explanation,
    ) {}
}
