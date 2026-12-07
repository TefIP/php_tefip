<?php

declare(strict_types=1);

namespace TefIP\Enum;

enum LogLevel: string
{
    case Fatal = 'fatal';
    case Error = 'error';
    case Warning = 'warning';
    case Info = 'info';
    case Trace = 'trace';
    case Path = 'path';
    case Debug = 'debug';
}
