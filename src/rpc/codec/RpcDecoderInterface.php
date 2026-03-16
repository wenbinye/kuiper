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

/**
 * RPC 响应解码器接口.
 */
interface RpcDecoderInterface
{
    /**
     * 解码 RPC 响应数据.
     *
     * @param string               $data     响应数据字符串
     * @param RpcResponseInterface $response RPC 响应对象
     *
     * @return RpcResponseInterface 解码后的响应对象
     */
    public function decode(string $data, RpcResponseInterface $response): RpcResponseInterface;
}
