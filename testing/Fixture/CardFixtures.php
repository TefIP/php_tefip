<?php

declare(strict_types=1);

namespace TefIP\Testing\Fixture;

use TefIP\Model\Card\CardRequest;

final class CardFixtures
{
    public const REFERENCE_ID = 'Mesa 12/A';

    public const ENCODED_REFERENCE_ID = 'Mesa%2012%2FA';

    public const RESPONSE = [
        'id' => 'c1',
        'referenceId' => 'Mesa 12/A',
        'type' => 'payment',
        'status' => 'completed',
        'description' => 'Jantar',
        'amount' => 150,
        'createdAt' => 1704067200,
        'updatedAt' => 1704067201,
        'lastAttempt' => ['attemptId' => 'a1', 'outcome' => 'succeeded', 'message' => null, 'finishedAt' => 1704067201],
        'result' => [
            'charge' => [
                'transactionReferenceId' => 'a1',
                'chargedTotal' => 150,
                'groupCardIds' => ['c1'],
                'groupReferenceIds' => ['Mesa 12/A'],
                'nsu' => '123',
                'cAut' => '456',
                'tBand' => '01',
                'tPag' => '03',
                'acquirer' => 'Getnet',
                'installments' => 1,
                'installmentType' => 'single',
            ],
        ],
    ];

    public const PENDING_RESPONSE = [
        'id' => 'c2',
        'referenceId' => 'P1',
        'type' => 'ask',
        'status' => 'pending',
        'createdAt' => 1704067200,
        'updatedAt' => 1704067200,
        'lastAttempt' => null,
    ];

    public const ANSWERED_RESPONSE = [
        'status' => 'completed',
        'result' => ['answers' => [['id' => 1, 'value' => '123']], 'resolvedExternally' => false],
    ] + self::PENDING_RESPONSE;

    public const REVERSED_RESPONSE = [
        'type' => 'reversal',
        'status' => 'completed',
        'result' => ['reversal' => ['transactionReferenceId' => 'a1', 'alreadyReversed' => true]],
    ] + self::PENDING_RESPONSE;

    private function __construct() {}

    public static function payment(): CardRequest
    {
        return CardRequest::payment(referenceId: 'P1', amount: 150);
    }
}
