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

/**
 * RPC 请求编码器接口.
 */
interface RpcEncoderInterface
{
    /**
     * 编码 RPC 请求为字符串.
     */
    public function encode(RpcRequestInterface $request): string;
}
