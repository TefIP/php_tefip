<?php

declare(strict_types=1);

namespace TefIP\Enum;

enum CarouselTransition: string
{
    case Fade = 'fade';
    case Slide = 'slide';
    case None = 'none';
}
