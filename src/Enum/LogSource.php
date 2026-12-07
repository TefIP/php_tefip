<?php

declare(strict_types=1);

namespace TefIP\Enum;

enum LogSource: string
{
    case App = 'app';
    case Router = 'router';
    case Http = 'http';
    case Relay = 'relay';
}
