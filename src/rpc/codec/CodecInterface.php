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
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

/**
 * 统一的编解码器接口.
 *
 * 负责在 RPC 消息和传输层消息之间进行转换
 */
interface CodecInterface
{
    /**
     * 编码 RPC 请求为传输层请求.
     */
    public function encode(RpcRequestInterface $request): TransportRequestInterface;

    /**
     * 解码传输层响应为 RPC 响应.
     */
    public function decode(TransportResponseInterface $response, RpcResponseInterface $rpcResponse): RpcResponseInterface;
}
