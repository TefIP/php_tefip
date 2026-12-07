<?php

declare(strict_types=1);

namespace TefIP\Model\Transaction;

use TefIP\Internal\JsonObject;

final readonly class TransactionResponse
{
    /**
     * @param array<string, mixed>|null $details
     */
    public function __construct(
        public ?string $nsu,
        public ?string $cnpj,
        public ?string $txid,
        public ?string $cAut,
        public ?string $tBand,
        public ?string $tPag,
        public ?string $acquirer,
        public ?string $message,
        public ?array $details,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self(
            nsu: $json->nullableString('nsu'),
            cnpj: $json->nullableString('cnpj'),
            txid: $json->nullableString('txid'),
            cAut: $json->nullableString('cAut'),
            tBand: $json->nullableString('tBand'),
            tPag: $json->nullableString('tPag'),
            acquirer: $json->nullableString('acquirer'),
            message: $json->nullableString('message'),
            details: $json->nullableDetails('details'),
        );
    }
}
