<?php

declare(strict_types=1);

namespace TefIP\Testing\Fixture;

final class DeviceFixtures
{
    public const STATUS = ['status' => 'running', 'uptimeSeconds' => 1, 'startedAt' => '2026-01-01T00:00:00Z'];

    public const INFO = [
        'appName' => 'TEF IP',
        'version' => '1.0.0',
        'build' => '23',
        'platform' => 'android',
        'locale' => 'pt_BR',
        'timeZone' => 'America/Sao_Paulo',
        'mode' => 'production',
        'isActive' => true,
        'isBusy' => false,
    ];

    public const SUCCESS = ['message' => 'ok'];

    public const CONFLICT_ERROR = ['code' => 409, 'message' => 'Já existe uma venda ativa!'];

    public const REFUSED_ERROR = ['message' => 'recusado'];

    public const BUSY_ERROR = ['code' => 503, 'message' => 'Aplicativo ocupado realizando outra operação, tente mais tarde!'];

    public const USERNAME = 'user';

    public const PASSWORD = 'secret-çã';

    private function __construct() {}
}
