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

use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

/**
 * RPC 响应解码器接口.
 *
 * @deprecated 使用 CodecInterface 替代
 */
interface RpcDecoderInterface
{
    /**
     * 解码传输层响应为 RPC 响应.
     *
     * @param TransportResponseInterface $response    传输层响应对象
     * @param RpcResponseInterface       $rpcResponse RPC 响应对象
     *
     * @return RpcResponseInterface 解码后的响应对象
     */
    public function decode(TransportResponseInterface $response, RpcResponseInterface $rpcResponse): RpcResponseInterface;
}
