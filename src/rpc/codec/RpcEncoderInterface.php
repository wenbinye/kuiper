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

namespace kuiper\rpc\codec;

use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\transporter\message\TransportRequestInterface;

/**
 * RPC 请求编码器接口.
 *
 * @deprecated 使用 CodecInterface 替代
 */
interface RpcEncoderInterface
{
    /**
     * 编码 RPC 请求为传输层请求.
     */
    public function encode(RpcRequestInterface $request): TransportRequestInterface;
}
