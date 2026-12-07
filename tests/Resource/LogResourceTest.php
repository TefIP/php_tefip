<?php

declare(strict_types=1);

namespace TefIP\Tests\Resource;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TefIP\Enum\LogLevel;
use TefIP\Enum\LogSource;
use TefIP\Exception\RequestException;
use TefIP\Exception\UnexpectedResponseException;
use TefIP\Model\Log\LogFilter;
use TefIP\Testing\Fake\FakeTransport;
use TefIP\Testing\Fixture\LogFixtures;
use TefIP\Testing\Subject;
use TefIP\Transport\TransportException;

final class LogResourceTest extends TestCase
{
    #[Test]
    public function sendsTheFiltersAsQueryParameters(): void
    {
        $transport = (new FakeTransport())->replyJson([LogFixtures::ROW]);
        $filter = new LogFilter(
            level: LogLevel::Error,
            source: LogSource::Http,
            dateFrom: new DateTimeImmutable('2026-01-01 00:00:00', new DateTimeZone('America/Sao_Paulo')),
            limit: 5,
        );

        $logs = Subject::tefip($transport)->log->getAll($filter, search: 'a b', includeDetails: false);

        self::assertSame(
            Subject::BASE_URL . '/logs?level=error&source=http&dateFrom=2026-01-01T03%3A00%3A00.000Z&limit=5&search=a%20b&includeDetails=false',
            $transport->last()->url,
        );
        self::assertSame(1, $logs[0]->id);
        self::assertSame(LogLevel::Error, $logs[0]->level);
        self::assertSame(LogSource::Http, $logs[0]->source);
        self::assertNull($logs[0]->details);
        self::assertEquals(new DateTimeImmutable('@1704067200'), $logs[0]->createdAt);
    }

    #[Test]
    public function sendsNoQueryWithoutFilters(): void
    {
        $transport = (new FakeTransport())->replyJson([]);

        self::assertSame([], Subject::tefip($transport)->log->getAll());
        self::assertSame(Subject::BASE_URL . '/logs', $transport->last()->url);
    }

    #[Test]
    public function downloadsTheZipAsBytes(): void
    {
        $transport = (new FakeTransport())->replyChunks(LogFixtures::ZIP_CHUNKS);

        $zip = Subject::tefip($transport)->log->downloadZip(new LogFilter(dateTo: new DateTimeImmutable('@1704067200')));

        self::assertSame("PK\x03\x04zip", $zip);
        self::assertSame(Subject::BASE_URL . '/logs/zip/download?dateTo=2024-01-01T00%3A00%3A00.000Z', $transport->last()->url);
    }

    #[Test]
    public function streamsEventsSplitAcrossChunksAndSkipsComments(): void
    {
        $transport = (new FakeTransport())->replyChunks(LogFixtures::SSE_CHUNKS);

        $ids = [];
        foreach (Subject::tefip($transport)->log->stream() as $entry) {
            $ids[] = $entry->id;
        }

        self::assertSame([1, 2], $ids);
        self::assertSame(Subject::BASE_URL . '/logs/stream', $transport->last()->url);
    }

    #[Test]
    public function appliesTheTimeoutOnlyUntilTheStreamStarts(): void
    {
        $transport = (new FakeTransport())->replyChunks(LogFixtures::SSE_CHUNKS);

        iterator_to_array(Subject::tefip($transport, timeout: 5.0)->log->stream());

        self::assertSame(5.0, $transport->last()->timeout);
        self::assertFalse($transport->last()->timeoutCoversBody);
    }

    #[Test]
    public function stopsWhenTheCallerBreaks(): void
    {
        $transport = (new FakeTransport())->replyChunks(LogFixtures::SSE_CHUNKS);

        foreach (Subject::tefip($transport)->log->stream() as $entry) {
            self::assertSame(1, $entry->id);
            break;
        }

        self::assertCount(1, $transport->requests);
    }

    #[Test]
    public function throwsRequestExceptionWhenTheStreamIsRefused(): void
    {
        $transport = (new FakeTransport())->replyText('Unauthorized', 401);

        $this->expectException(RequestException::class);

        Subject::tefip($transport)->log->stream()->current();
    }

    #[Test]
    public function throwsRequestExceptionWhenTheStreamDrops(): void
    {
        $transport = (new FakeTransport())->dropAfter([LogFixtures::SSE_LINE . "\n"], new TransportException('Connection reset'));

        $this->expectException(RequestException::class);

        iterator_to_array(Subject::tefip($transport)->log->stream());
    }

    #[Test]
    public function throwsUnexpectedResponseExceptionOnAMalformedEvent(): void
    {
        $transport = (new FakeTransport())->replyChunks(LogFixtures::MALFORMED_SSE_CHUNKS);

        $this->expectException(UnexpectedResponseException::class);

        Subject::tefip($transport)->log->stream()->current();
    }
}
