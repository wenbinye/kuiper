<?php

declare(strict_types=1);

namespace kuiper\rpc\transporter\message;

interface HttpTransportResponseInterface extends TransportResponseInterface
{
    public function getHttpResponse(): ResponseInterface;
}
