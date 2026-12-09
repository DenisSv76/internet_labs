<?php

namespace App\Enum;

enum MessageStatus: string
{
    case New = 'new';
    case Moderated = 'moderated';
    case Notified = 'notified';
    case Rejected = 'rejected';
}
