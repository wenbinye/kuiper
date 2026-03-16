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

namespace kuiper\rpc\message;

/**
 * RPC 响应接口，不依赖 PSR-7 HTTP Message.
 */
interface RpcResponseInterface
{
    /**
     * 获取 RPC 请求对象.
     */
    public function getRequest(): RpcRequestInterface;

    /**
     * 获取 RPC 调用结果.
     *
     * @return array
     */
    public function getResult(): array;

    /**
     * 返回带有指定结果的响应实例.
     */
    public function withResult(array $result): static;

    /**
     * 获取错误（如果有）.
     */
    public function getError(): ?\Throwable;

    /**
     * 返回带有指定错误的响应实例.
     */
    public function withError(\Throwable $error): static;

    /**
     * 序列化响应体为 JSON.
     */
    public function serialize(): string;
}
