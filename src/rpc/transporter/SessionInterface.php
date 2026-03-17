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

use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

/**
 * @deprecated 将在 2.0 版本移除，请直接使用 TransporterInterface::send()
 */
interface SessionInterface extends Closable
{
    /**
     * 发送传输层请求.
     */
    public function send(TransportRequestInterface $request): void;

    /**
     * 接收传输层响应.
     */
    public function recv(): TransportResponseInterface;
}
