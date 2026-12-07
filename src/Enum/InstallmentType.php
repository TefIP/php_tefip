<?php

declare(strict_types=1);

namespace TefIP\Enum;

enum InstallmentType: string
{
    case Single = 'single';
    case Seller = 'seller';
    case Buyer = 'buyer';
}
