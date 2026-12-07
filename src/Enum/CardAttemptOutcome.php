<?php

declare(strict_types=1);

namespace TefIP\Enum;

enum CardAttemptOutcome: string
{
    case InFlight = 'inFlight';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Interrupted = 'interrupted';
}
