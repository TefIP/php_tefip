<?php

declare(strict_types=1);

namespace TefIP\Model\Transaction;

use DateTimeImmutable;
use TefIP\Enum\InstallmentType;
use TefIP\Enum\PaymentMethod;
use TefIP\Enum\TransactionOrigin;
use TefIP\Enum\TransactionStatus;
use TefIP\Internal\JsonObject;

final readonly class Transaction
{
    /**
     * @param array<string, mixed>|null $paymentDetails
     * @param array<string, mixed>|null $reversalDetails
     */
    public function __construct(
        public ?string $referenceId,
        public PaymentMethod $type,
        public TransactionStatus $transactionStatus,
        public InstallmentType $installmentType,
        public float $amount,
        public int $installments,
        public ?string $nsu,
        public ?string $cnpj,
        public ?string $cAut,
        public ?string $tBand,
        public ?string $tPag,
        public ?string $txid,
        public ?string $acquirer,
        public ?DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $updatedAt,
        public ?DateTimeImmutable $cancelledAt,
        public ?TransactionOrigin $chargeOrigin,
        public ?string $chargeIdentification,
        public ?TransactionOrigin $reversalOrigin,
        public ?string $reversalIdentification,
        public ?array $paymentDetails,
        public ?array $reversalDetails,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self(
            referenceId: $json->nullableString('referenceId'),
            type: PaymentMethod::from($json->string('type')),
            transactionStatus: TransactionStatus::from($json->string('transactionStatus')),
            installmentType: InstallmentType::from($json->string('installmentType')),
            amount: $json->float('amount'),
            installments: $json->int('installments'),
            nsu: $json->nullableString('nsu'),
            cnpj: $json->nullableString('cnpj'),
            cAut: $json->nullableString('cAut'),
            tBand: $json->nullableString('tBand'),
            tPag: $json->nullableString('tPag'),
            txid: $json->nullableString('txid'),
            acquirer: $json->nullableString('acquirer'),
            createdAt: $json->nullableUnixTime('createdAt'),
            updatedAt: $json->nullableUnixTime('updatedAt'),
            cancelledAt: $json->nullableUnixTime('cancelledAt'),
            chargeOrigin: self::origin($json->nullableString('chargeOrigin')),
            chargeIdentification: $json->nullableString('chargeIdentification'),
            reversalOrigin: self::origin($json->nullableString('reversalOrigin')),
            reversalIdentification: $json->nullableString('reversalIdentification'),
            paymentDetails: $json->nullableDetails('paymentDetails'),
            reversalDetails: $json->nullableDetails('reversalDetails'),
        );
    }

    private static function origin(?string $value): ?TransactionOrigin
    {
        return $value === null ? null : TransactionOrigin::from($value);
    }
}
