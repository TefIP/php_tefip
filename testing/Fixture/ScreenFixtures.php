<?php

declare(strict_types=1);

namespace TefIP\Testing\Fixture;

use TefIP\Enum\CarouselTransition;
use TefIP\Enum\QuestionType;
use TefIP\Model\Ask\AskFormRequest;
use TefIP\Model\Ask\AskOption;
use TefIP\Model\Ask\AskParameters;
use TefIP\Model\Ask\AskQuestion;
use TefIP\Model\Ask\AskRequest;
use TefIP\Model\Display\DisplayCarouselRequest;
use TefIP\Model\Display\DisplayImageRequest;
use TefIP\Model\Display\DisplayTextRequest;
use TefIP\Model\Display\NotificationRequest;

final class ScreenFixtures
{
    public const TEXT_CONTENT = [['line' => ['content' => 'TEF IP', 'customization' => ['font_size' => 18, 'alignment' => 1]]]];

    public const IMAGE_BYTES = "\x89PNG\x01\x02\x03";

    public const IMAGE_URL = 'https://example.com/a.png';

    public const XML = '<a/>';

    public const ACBR = '<n>a</n>';

    public const ANSWER_WITHOUT_DISPLAY_VALUE = ['id' => 1, 'value' => 'a'];

    public const ANSWER_WITH_DISPLAY_VALUE = ['id' => 1, 'value' => '1', 'displayValue' => 'Um'];

    private function __construct() {}

    public static function askRequest(): AskRequest
    {
        return new AskRequest(new AskQuestion(type: QuestionType::Cpf));
    }

    public static function fullAskRequest(): AskRequest
    {
        return new AskRequest(
            new AskQuestion(
                id: 1,
                question: 'Forma de entrega',
                type: QuestionType::List,
                required: true,
                options: [new AskOption(1, 'Balcão'), new AskOption(2, 'Delivery', 'D')],
            ),
            new AskParameters(buttonText: 'OK', showCancelButton: true, successMessageInterval: 1500),
        );
    }

    public static function askFormRequest(): AskFormRequest
    {
        return new AskFormRequest([new AskQuestion(id: 1, type: QuestionType::Text)]);
    }

    public static function displayText(): DisplayTextRequest
    {
        return new DisplayTextRequest(self::TEXT_CONTENT, backgroundColor: 'white');
    }

    public static function displayCarousel(): DisplayCarouselRequest
    {
        return new DisplayCarouselRequest([self::IMAGE_URL], intervalMs: 3000, transition: CarouselTransition::Slide);
    }

    public static function displayImage(): DisplayImageRequest
    {
        return new DisplayImageRequest(self::IMAGE_URL, showCloseButton: false);
    }

    public static function notification(): NotificationRequest
    {
        return new NotificationRequest('Pedido', 'Novo pedido');
    }
}
