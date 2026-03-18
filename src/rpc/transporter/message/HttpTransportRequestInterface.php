<?php

declare(strict_types=1);

namespace kuiper\rpc\transporter\message;

use Psr\Http\Message\RequestInterface;

interface HttpTransportRequestInterface extends TransportRequestInterface
{
    public function getHttpRequest(): RequestInterface;
}
