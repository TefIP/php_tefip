<?php

declare(strict_types=1);

namespace TefIP\Transport;

interface Transport
{
    /**
     * @throws TransportException
     */
    public function send(TransportRequest $request): TransportResponse;
}
