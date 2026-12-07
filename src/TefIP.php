<?php

declare(strict_types=1);

namespace TefIP;

use TefIP\Exception\ValidationException;
use TefIP\Internal\BaseUrl;
use TefIP\Internal\Requester;
use TefIP\Internal\RequestHeaders;
use TefIP\Resource\AskFormResource;
use TefIP\Resource\AskResource;
use TefIP\Resource\CardResource;
use TefIP\Resource\DisplayCarouselResource;
use TefIP\Resource\DisplayImageResource;
use TefIP\Resource\DisplayTextResource;
use TefIP\Resource\InfoResource;
use TefIP\Resource\LogResource;
use TefIP\Resource\NotificationResource;
use TefIP\Resource\PrintTextResource;
use TefIP\Resource\RawResource;
use TefIP\Resource\RestartResource;
use TefIP\Resource\ReversalResource;
use TefIP\Resource\SaleAdjustmentResource;
use TefIP\Resource\SaleClosingResource;
use TefIP\Resource\SaleItemResource;
use TefIP\Resource\SalePaymentResource;
use TefIP\Resource\SaleResource;
use TefIP\Resource\StatusResource;
use TefIP\Resource\TransactionResource;
use TefIP\Resource\TriggerResource;
use TefIP\Transport\CurlTransport;
use TefIP\Transport\Transport;

final readonly class TefIP
{
    public const DEFAULT_BASE_URL = 'http://127.0.0.1:9050';

    public TransactionResource $transaction;
    public ReversalResource $reversal;
    public CardResource $card;
    public SaleResource $sale;
    public SaleItemResource $saleItem;
    public SalePaymentResource $salePayment;
    public SaleAdjustmentResource $saleDiscount;
    public SaleAdjustmentResource $saleAddition;
    public SaleClosingResource $saleFinalize;
    public SaleClosingResource $saleCancel;
    public AskResource $ask;
    public AskFormResource $askForm;
    public TriggerResource $askCancel;
    public DisplayImageResource $displayImage;
    public DisplayTextResource $displayText;
    public DisplayCarouselResource $displayCarousel;
    public TriggerResource $displayClear;
    public TriggerResource $displayPop;
    public RawResource $printImage;
    public PrintTextResource $printText;
    public RawResource $printXml;
    public RawResource $printAcbr;
    public LogResource $log;
    public NotificationResource $notification;
    public StatusResource $status;
    public InfoResource $info;
    public RestartResource $restart;

    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        string $baseUrl = self::DEFAULT_BASE_URL,
        ?string $username = null,
        #[\SensitiveParameter]
        ?string $password = null,
        #[\SensitiveParameter]
        array $headers = [],
        ?float $timeout = null,
        ?Transport $transport = null,
    ) {
        $requester = new Requester(
            BaseUrl::normalize($baseUrl),
            RequestHeaders::build($username, $password, $headers),
            self::checkTimeout($timeout),
            $transport ?? new CurlTransport(),
        );
        $this->transaction = new TransactionResource($requester);
        $this->reversal = new ReversalResource($requester);
        $this->card = new CardResource($requester);
        $this->sale = new SaleResource($requester);
        $this->saleItem = new SaleItemResource($requester);
        $this->salePayment = new SalePaymentResource($requester);
        $this->saleDiscount = new SaleAdjustmentResource($requester, '/sale/discount');
        $this->saleAddition = new SaleAdjustmentResource($requester, '/sale/addition');
        $this->saleFinalize = new SaleClosingResource($requester, '/sale/finalize');
        $this->saleCancel = new SaleClosingResource($requester, '/sale/cancel');
        $this->ask = new AskResource($requester);
        $this->askForm = new AskFormResource($requester);
        $this->askCancel = new TriggerResource($requester, '/ask/cancel');
        $this->displayImage = new DisplayImageResource($requester);
        $this->displayText = new DisplayTextResource($requester);
        $this->displayCarousel = new DisplayCarouselResource($requester);
        $this->displayClear = new TriggerResource($requester, '/display/clear');
        $this->displayPop = new TriggerResource($requester, '/display/pop');
        $this->printImage = new RawResource($requester, '/print/image', 'application/octet-stream');
        $this->printText = new PrintTextResource($requester);
        $this->printXml = new RawResource($requester, '/print/xml', 'application/text');
        $this->printAcbr = new RawResource($requester, '/print/acbr', 'text/plain');
        $this->log = new LogResource($requester);
        $this->notification = new NotificationResource($requester);
        $this->status = new StatusResource($requester);
        $this->info = new InfoResource($requester);
        $this->restart = new RestartResource($requester);
    }

    private static function checkTimeout(?float $timeout): ?float
    {
        if ($timeout === null || (is_finite($timeout) && $timeout > 0)) {
            return $timeout;
        }

        throw new ValidationException('timeout must be a positive number of seconds');
    }
}
