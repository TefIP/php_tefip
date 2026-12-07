<?php

declare(strict_types=1);

namespace TefIP\Model\Card;

use TefIP\Enum\InstallmentType;
use TefIP\Internal\JsonObject;

final readonly class CardChargeResult
{
    /**
     * @param list<string> $groupCardIds
     * @param list<string> $groupReferenceIds
     */
    public function __construct(
        public string $transactionReferenceId,
        public float $chargedTotal,
        public array $groupCardIds,
        public array $groupReferenceIds,
        public ?string $nsu,
        public ?string $cAut,
        public ?string $tBand,
        public ?string $tPag,
        public ?string $acquirer,
        public int $installments,
        public InstallmentType $installmentType,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self(
            transactionReferenceId: $json->string('transactionReferenceId'),
            chargedTotal: $json->float('chargedTotal'),
            groupCardIds: $json->strings('groupCardIds'),
            groupReferenceIds: $json->strings('groupReferenceIds'),
            nsu: $json->nullableString('nsu'),
            cAut: $json->nullableString('cAut'),
            tBand: $json->nullableString('tBand'),
            tPag: $json->nullableString('tPag'),
            acquirer: $json->nullableString('acquirer'),
            installments: $json->int('installments'),
            installmentType: InstallmentType::from($json->string('installmentType')),
        );
    }
}
