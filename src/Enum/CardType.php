<?php

declare(strict_types=1);

namespace TefIP\Enum;

enum CardType: string
{
    case Payment = 'payment';
    case Reversal = 'reversal';
    case PrintText = 'print_text';
    case PrintImage = 'print_image';
    case PrintXml = 'print_xml';
    case PrintAcbr = 'print_acbr';
    case Ask = 'ask';
    case AskForm = 'ask_form';
    case Notification = 'notification';
    case DisplayText = 'display_text';
    case DisplayImage = 'display_image';
}
