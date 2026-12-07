<?php

declare(strict_types=1);

namespace TefIP\Enum;

enum TransactionStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    case Unknown = 'unknown';
}
