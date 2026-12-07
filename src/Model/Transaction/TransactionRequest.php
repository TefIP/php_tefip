<?php

declare(strict_types=1);

namespace TefIP\Model\Transaction;

use JsonSerializable;
use stdClass;
use TefIP\Enum\InstallmentType;
use TefIP\Enum\TransactionType;
use TefIP\Exception\ValidationException;
use TefIP\Internal\JsonFields;
use TefIP\Internal\PathSegment;
use TefIP\Money;

final readonly class TransactionRequest implements JsonSerializable
{
    public float $amount;

    /**
     * @param array<string, mixed>|null $details
     */
    public function __construct(
        public TransactionType $tPag,
        float $amount,
        public ?string $referenceId = null,
        public int $installments = 1,
        public InstallmentType $installmentType = InstallmentType::Single,
        public ?array $details = null,
    ) {
        $this->amount = Money::toChargeAmount($amount, 'amount');
        if ($referenceId !== null) {
            PathSegment::plain($referenceId, 'referenceId');
        }
        if ($installments < 1) {
            throw new ValidationException('installments must be 1 or more');
        }
    }

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present([
            'tPag' => $this->tPag->value,
            'amount' => $this->amount,
            'installments' => $this->installments,
            'installmentType' => $this->installmentType->value,
            'referenceId' => $this->referenceId,
            'details' => JsonFields::map($this->details),
        ]);
    }
}
