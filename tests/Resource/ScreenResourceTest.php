<?php

declare(strict_types=1);

namespace TefIP\Tests\Resource;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TefIP\Internal\JsonCodec;
use TefIP\Model\Device\SuccessResponse;
use TefIP\TefIP;
use TefIP\Testing\Fake\FakeTransport;
use TefIP\Testing\Fixture\DeviceFixtures;
use TefIP\Testing\Fixture\ScreenFixtures;
use TefIP\Testing\Subject;
use TefIP\Transport\HttpMethod;

final class ScreenResourceTest extends TestCase
{
    /**
     * @return iterable<string, array{string, ?string, Closure(TefIP): mixed}>
     */
    public static function jsonRoutes(): iterable
    {
        yield 'ask cancel' => ['/ask/cancel', null, static fn(TefIP $t): mixed => $t->askCancel->post()];
        yield 'display text' => [
            '/display/text',
            '{"content":[{"line":{"content":"TEF IP","customization":{"font_size":18,"alignment":1}}}],"backgroundColor":"white"}',
            static fn(TefIP $t): mixed => $t->displayText->post(ScreenFixtures::displayText()),
        ];
        yield 'display carousel' => [
            '/display/carousel',
            '{"images":["https://example.com/a.png"],"intervalMs":3000,"transition":"slide"}',
            static fn(TefIP $t): mixed => $t->displayCarousel->post(ScreenFixtures::displayCarousel()),
        ];
        yield 'display clear' => ['/display/clear', null, static fn(TefIP $t): mixed => $t->displayClear->post()];
        yield 'display pop' => ['/display/pop', null, static fn(TefIP $t): mixed => $t->displayPop->post()];
        yield 'display image source' => [
            '/display/image',
            '{"image":"https://example.com/a.png","showCloseButton":false}',
            static fn(TefIP $t): mixed => $t->displayImage->postSource(ScreenFixtures::displayImage()),
        ];
        yield 'print text' => [
            '/print/text',
            '[{"line":{"content":"TEF IP","customization":{"font_size":18,"alignment":1}}}]',
            static fn(TefIP $t): mixed => $t->printText->post(ScreenFixtures::TEXT_CONTENT),
        ];
        yield 'notification' => [
            '/notification',
            '{"title":"Pedido","message":"Novo pedido"}',
            static fn(TefIP $t): mixed => $t->notification->post(ScreenFixtures::notification()),
        ];
    }

    /**
     * @return iterable<string, array{string, string, string, Closure(TefIP): mixed}>
     */
    public static function rawRoutes(): iterable
    {
        yield 'display image' => ['/display/image', 'application/octet-stream', ScreenFixtures::IMAGE_BYTES, static fn(TefIP $t): mixed => $t->displayImage->post(ScreenFixtures::IMAGE_BYTES)];
        yield 'print image' => ['/print/image', 'application/octet-stream', ScreenFixtures::IMAGE_BYTES, static fn(TefIP $t): mixed => $t->printImage->post(ScreenFixtures::IMAGE_BYTES)];
        yield 'print xml' => ['/print/xml', 'application/text', ScreenFixtures::XML, static fn(TefIP $t): mixed => $t->printXml->post(ScreenFixtures::XML)];
        yield 'print acbr' => ['/print/acbr', 'text/plain', ScreenFixtures::ACBR, static fn(TefIP $t): mixed => $t->printAcbr->post(ScreenFixtures::ACBR)];
    }

    /**
     * @return iterable<string, array{Closure(TefIP): mixed, mixed}>
     */
    public static function questions(): iterable
    {
        yield 'ask' => [static fn(TefIP $t): mixed => $t->ask->post(ScreenFixtures::askRequest()), ScreenFixtures::ANSWER_WITH_DISPLAY_VALUE];
        yield 'ask form' => [static fn(TefIP $t): mixed => $t->askForm->post(ScreenFixtures::askFormRequest()), [ScreenFixtures::ANSWER_WITH_DISPLAY_VALUE]];
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('jsonRoutes')]
    public function postsTheJsonBodyAndReadsTheMessage(string $path, ?string $body, Closure $call): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::SUCCESS);

        $response = $call(Subject::tefip($transport));

        self::assertInstanceOf(SuccessResponse::class, $response);
        self::assertSame(DeviceFixtures::SUCCESS['message'], $response->message);
        self::assertSame(HttpMethod::Post, $transport->last()->method);
        self::assertSame(Subject::BASE_URL . $path, $transport->last()->url);
        self::assertSame($body, $transport->last()->body);
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('rawRoutes')]
    public function postsTheRawBodyWithItsContentType(string $path, string $contentType, string $body, Closure $call): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::SUCCESS);

        $call(Subject::tefip($transport));

        self::assertSame(Subject::BASE_URL . $path, $transport->last()->url);
        self::assertSame($contentType, $transport->last()->headers['Content-Type']);
        self::assertSame($body, $transport->last()->body);
    }

    #[Test]
    public function hidesTheCloseButtonOfABinaryImageThroughTheQuery(): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::SUCCESS);

        Subject::tefip($transport)->displayImage->post(ScreenFixtures::IMAGE_BYTES, showCloseButton: false);

        self::assertSame(Subject::BASE_URL . '/display/image?showCloseButton=false', $transport->last()->url);
    }

    #[Test]
    public function sendsTheWholeQuestion(): void
    {
        $transport = (new FakeTransport())->replyJson(ScreenFixtures::ANSWER_WITH_DISPLAY_VALUE);

        Subject::tefip($transport)->ask->post(ScreenFixtures::fullAskRequest());

        self::assertSame(
            '{"parameters":{"buttonText":"OK","showCancelButton":true,"successMessageInterval":1500},"question":{"id":1,"question":"Forma de entrega","type":"LIST","required":true,"options":[{"id":1,"name":"Balcão"},{"id":2,"name":"Delivery","value":"D"}]}}',
            $transport->last()->body,
        );
        self::assertSame(Subject::BASE_URL . '/ask', $transport->last()->url);
    }

    #[Test]
    public function fillsTheDisplayValueOfEachAnswerFromValue(): void
    {
        $transport = (new FakeTransport())->replyJson([ScreenFixtures::ANSWER_WITHOUT_DISPLAY_VALUE]);

        [$answer] = Subject::tefip($transport)->askForm->post(ScreenFixtures::askFormRequest());

        self::assertSame(1, $answer->id);
        self::assertSame('a', $answer->value);
        self::assertSame('a', $answer->displayValue);
        self::assertSame(Subject::BASE_URL . '/ask/form', $transport->last()->url);
        self::assertSame('{"parameters":{},"questions":[{"id":1,"type":"TEXT"}]}', $transport->last()->body);
    }

    #[Test]
    public function keepsTheDisplayValueSentByTheTerminal(): void
    {
        $transport = (new FakeTransport())->replyJson(ScreenFixtures::ANSWER_WITH_DISPLAY_VALUE);

        self::assertSame('Um', Subject::tefip($transport)->ask->post(ScreenFixtures::askRequest())->displayValue);
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('questions')]
    public function ignoresTheConfiguredTimeoutWhileWaitingForTheOperator(Closure $call, mixed $reply): void
    {
        $transport = (new FakeTransport())->replyJson($reply);

        $call(Subject::tefip($transport, timeout: 5.0));

        self::assertNull($transport->last()->timeout);
    }

    #[Test]
    public function usesTheTimeoutPassedToTheQuestion(): void
    {
        $transport = (new FakeTransport())->replyJson(ScreenFixtures::ANSWER_WITH_DISPLAY_VALUE);

        Subject::tefip($transport, timeout: 5.0)->ask->post(ScreenFixtures::askRequest(), timeout: 30.0);

        self::assertSame(30.0, $transport->last()->timeout);
    }

    #[Test]
    public function appliesTheConfiguredTimeoutToTheDisplay(): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::SUCCESS);

        Subject::tefip($transport, timeout: 5.0)->displayClear->post();

        self::assertSame(5.0, $transport->last()->timeout);
    }

    #[Test]
    public function encodesTheQuestionFormAsJson(): void
    {
        self::assertSame('{"parameters":{},"questions":[{"id":1,"type":"TEXT"}]}', JsonCodec::encode(ScreenFixtures::askFormRequest()));
    }
}
