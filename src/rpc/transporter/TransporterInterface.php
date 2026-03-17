<?php

/*
 * This file is part of the Kuiper package.
 *
 * (c) Ye Wenbin <wenbinye@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace kuiper\rpc\transporter;

use kuiper\rpc\exception\CommunicationException;
use kuiper\rpc\exception\InvalidRequestException;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

interface TransporterInterface extends Closable
{
    /**
     * 发送传输层请求并返回传输层响应.
     *
     * @throws CommunicationException
     * @throws InvalidRequestException
     */
    public function send(TransportRequestInterface $request): TransportResponseInterface;
}
