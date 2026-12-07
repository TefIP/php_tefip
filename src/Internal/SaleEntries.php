<?php

declare(strict_types=1);

namespace TefIP\Internal;

use JsonSerializable;
use TefIP\Model\Sale\SaleCoupon;
use TefIP\Transport\HttpMethod;

final readonly class SaleEntries
{
    public function __construct(
        private Requester $requester,
        private string $path,
    ) {}

    /**
     * @template T
     * @param callable(JsonObject): T $decode
     * @return T
     */
    public function post(string $id, JsonSerializable $entry, ?float $timeout, callable $decode): mixed
    {
        PathSegment::saleEntryId($id);

        return $this->entry(Call::json(HttpMethod::Post, $this->path, $entry), $timeout, $decode);
    }

    /**
     * @template T
     * @param callable(JsonObject): T $decode
     * @return T
     */
    public function patch(string $id, JsonSerializable $entry, ?float $timeout, callable $decode): mixed
    {
        return $this->entry(Call::json(HttpMethod::Patch, $this->pathOf($id), $entry), $timeout, $decode);
    }

    public function delete(string $id, ?float $timeout): SaleCoupon
    {
        return $this->coupon(new Call(HttpMethod::Delete, $this->pathOf($id)), $timeout);
    }

    public function cancel(string $id, ?float $timeout): SaleCoupon
    {
        return $this->coupon(new Call(HttpMethod::Post, $this->pathOf($id) . '/cancel'), $timeout);
    }

    public function clear(?float $timeout): SaleCoupon
    {
        return $this->coupon(new Call(HttpMethod::Delete, $this->path . '/clear'), $timeout);
    }

    private function pathOf(string $id): string
    {
        return $this->path . '/' . PathSegment::saleEntryId($id);
    }

    /**
     * @template T
     * @param callable(JsonObject): T $decode
     * @return T
     */
    private function entry(Call $call, ?float $timeout, callable $decode): mixed
    {
        return $this->requester->json($call, $timeout, static fn(mixed $json): mixed => $decode(JsonObject::from($json)));
    }

    private function coupon(Call $call, ?float $timeout): SaleCoupon
    {
        return $this->requester->json($call, $timeout, static fn(mixed $json): SaleCoupon => SaleCoupon::fromJson(JsonObject::from($json)));
    }
}
