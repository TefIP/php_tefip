<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Call;
use TefIP\Internal\JsonObject;
use TefIP\Internal\Requester;
use TefIP\Model\Sale\SaleCoupon;
use TefIP\Model\Sale\SaleData;
use TefIP\Transport\HttpMethod;

final readonly class SaleResource
{
    public function __construct(private Requester $requester) {}

    public function get(?float $timeout = null): SaleCoupon
    {
        return $this->send(new Call(HttpMethod::Get, '/sale'), $timeout);
    }

    public function post(SaleData $sale = new SaleData(), ?float $timeout = null): SaleCoupon
    {
        return $this->send(Call::json(HttpMethod::Post, '/sale', $sale), $timeout);
    }

    public function patch(SaleData $sale, ?float $timeout = null): SaleCoupon
    {
        return $this->send(Call::json(HttpMethod::Patch, '/sale', $sale), $timeout);
    }

    public function clear(?float $timeout = null): SaleCoupon
    {
        return $this->send(new Call(HttpMethod::Delete, '/sale/clear'), $timeout);
    }

    private function send(Call $call, ?float $timeout): SaleCoupon
    {
        return $this->requester->json($call, $timeout, static fn(mixed $json): SaleCoupon => SaleCoupon::fromJson(JsonObject::from($json)));
    }
}
