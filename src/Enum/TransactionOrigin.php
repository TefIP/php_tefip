<?php

declare(strict_types=1);

namespace TefIP\Enum;

enum TransactionOrigin: string
{
    case Api = 'api';
    case Terminal = 'terminal';
}
