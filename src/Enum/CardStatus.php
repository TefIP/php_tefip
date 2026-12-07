<?php

declare(strict_types=1);

namespace TefIP\Enum;

enum CardStatus: string
{
    case Pending = 'pending';
    case Executing = 'executing';
    case Completed = 'completed';
    case Reversed = 'reversed';
    case Cancelled = 'cancelled';
}
