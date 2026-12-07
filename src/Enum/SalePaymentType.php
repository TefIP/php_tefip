<?php

declare(strict_types=1);

namespace TefIP\Enum;

enum SalePaymentType: string
{
    case Money = '01';
    case Credit = '03';
    case Debit = '04';
    case Gift = '05';
    case VoucherFood = '10';
    case VoucherMeal = '11';
    case VoucherFuel = '13';
    case Pix = '17';
    case Unknown = '99';
}
