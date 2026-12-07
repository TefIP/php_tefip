<?php

declare(strict_types=1);

namespace TefIP\Model\Card;

use JsonSerializable;
use stdClass;
use TefIP\Enum\CardPaymentType;
use TefIP\Enum\CardType;
use TefIP\Enum\InstallmentType;
use TefIP\Exception\ValidationException;
use TefIP\Internal\JsonFields;
use TefIP\Internal\PathSegment;
use TefIP\Internal\PrintContent;
use TefIP\Model\Ask\AskFormRequest;
use TefIP\Model\Ask\AskRequest;
use TefIP\Model\Display\DisplayImageRequest;
use TefIP\Model\Display\DisplayTextRequest;
use TefIP\Model\Display\NotificationRequest;
use TefIP\Money;

final readonly class CardRequest implements JsonSerializable
{
    private function __construct(
        public string $referenceId,
        public CardType $type,
        public JsonSerializable|stdClass $payload,
        public ?string $description,
    ) {
        PathSegment::encoded($referenceId, 'referenceId');
    }

    /**
     * @param array<string, mixed>|null $details
     */
    public static function payment(
        string $referenceId,
        float $amount,
        ?CardPaymentType $tPag = null,
        int $installments = 1,
        InstallmentType $installmentType = InstallmentType::Single,
        ?array $details = null,
        ?string $description = null,
    ): self {
        if ($installmentType !== InstallmentType::Single && $tPag === null) {
            throw new ValidationException(\sprintf('tPag is required when installmentType is %s', $installmentType->value));
        }
        $payload = JsonFields::present([
            'amount' => Money::toChargeAmount($amount, 'payload.amount'),
            'tPag' => $tPag?->value,
            'installments' => $installments,
            'installmentType' => $installmentType->value,
            'details' => JsonFields::map($details),
        ]);

        return new self($referenceId, CardType::Payment, $payload, $description);
    }

    public static function reversalByCard(string $referenceId, string $cardReferenceId, ?string $description = null): self
    {
        return new self($referenceId, CardType::Reversal, JsonFields::present(['cardReferenceId' => $cardReferenceId]), $description);
    }

    public static function reversalByTransaction(string $referenceId, string $transactionReferenceId, ?string $description = null): self
    {
        return new self($referenceId, CardType::Reversal, JsonFields::present(['transactionReferenceId' => $transactionReferenceId]), $description);
    }

    /**
     * @param list<array<string, mixed>> $content
     */
    public static function printText(string $referenceId, array $content, ?string $description = null): self
    {
        return new self($referenceId, CardType::PrintText, JsonFields::present(['content' => PrintContent::toJson($content)]), $description);
    }

    public static function printImage(string $referenceId, string $base64Image, ?string $description = null): self
    {
        return new self($referenceId, CardType::PrintImage, JsonFields::present(['image' => $base64Image]), $description);
    }

    public static function printXml(string $referenceId, string $xml, ?string $description = null): self
    {
        return new self($referenceId, CardType::PrintXml, JsonFields::present(['xml' => $xml]), $description);
    }

    public static function printAcbr(string $referenceId, string $content, ?string $description = null): self
    {
        return new self($referenceId, CardType::PrintAcbr, JsonFields::present(['content' => $content]), $description);
    }

    public static function ask(string $referenceId, AskRequest $request, ?string $description = null): self
    {
        return new self($referenceId, CardType::Ask, $request, $description);
    }

    public static function askForm(string $referenceId, AskFormRequest $form, ?string $description = null): self
    {
        return new self($referenceId, CardType::AskForm, $form, $description);
    }

    public static function notification(string $referenceId, NotificationRequest $notification, ?string $description = null): self
    {
        return new self($referenceId, CardType::Notification, $notification, $description);
    }

    public static function displayText(string $referenceId, DisplayTextRequest $text, ?string $description = null): self
    {
        return new self($referenceId, CardType::DisplayText, $text, $description);
    }

    public static function displayImage(string $referenceId, DisplayImageRequest $image, ?string $description = null): self
    {
        return new self($referenceId, CardType::DisplayImage, $image, $description);
    }

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present([
            'referenceId' => $this->referenceId,
            'type' => $this->type->value,
            'description' => $this->description,
            'payload' => $this->payload,
        ]);
    }
}
