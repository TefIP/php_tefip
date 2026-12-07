<?php

declare(strict_types=1);

namespace TefIP\Enum;

enum PaymentMethod: string
{
    case Credit = 'credit';
    case Debit = 'debit';
    case Pix = 'pix';
    case Money = 'money';
    case VoucherFood = 'voucherFood';
    case VoucherMeal = 'voucherMeal';
    case VoucherFuel = 'voucherFuel';
    case Gift = 'gift';
    case VeroWallet = 'veroWallet';
    case Unknown = 'unknown';
    case Adm = 'adm';
    case Cancel = 'cancel';
    case CancelDigitalWallet = 'cancelDigitalWallet';
}
