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

use kuiper\rpc\transporter\Endpoint;

/**
 * RPC 请求接口，不依赖 PSR-7 HTTP Message.
 */
interface RpcRequestInterface
{
    /**
     * 获取 RPC 方法.
     */
    public function getRpcMethod(): RpcMethodInterface;

    /**
     * 返回带有指定 RPC 方法的请求实例.
     */
    public function withRpcMethod(RpcMethodInterface $rpcMethod): static;

    /**
     * 获取服务 endpoint.
     */
    public function getEndpoint(): ?Endpoint;

    /**
     * 返回带有指定 endpoint 的请求实例.
     */
    public function withEndpoint(Endpoint $endpoint): static;

    /**
     * 获取服务定位器.
     */
    public function getServiceLocator(): ServiceLocatorInterface;

    /**
     * 序列化请求体为 JSON.
     */
    public function serialize(): string;

    /**
     * 获取请求参数.
     */
    public function getParameters(): array;

    /**
     * Retrieve attributes derived from the request.
     *
     * The request "attributes" may be used to allow injection of any
     * parameters derived from the request: e.g., the results of path
     * match operations; the results of decrypting cookies; the results of
     * deserializing non-form-encoded message bodies; etc. Attributes
     * will be application and request specific, and CAN be mutable.
     *
     * @return array attributes derived from the request
     */
    public function getAttributes(): array;

    /**
     * Retrieve a single derived request attribute.
     *
     * Retrieves a single derived request attribute as described in
     * getAttributes(). If the attribute has not been previously set, returns
     * the default value as provided.
     *
     * This method obviates the need for a hasAttribute() method, as it allows
     * specifying a default value to return if the attribute is not found.
     *
     * @see getAttributes()
     *
     * @param string $name    the attribute name
     * @param mixed  $default default value to return if the attribute does not exist
     *
     * @return mixed
     */
    public function getAttribute(string $name, mixed $default = null): mixed;

    /**
     * Return an instance with the specified derived request attribute.
     *
     * This method allows setting a single derived request attribute as
     * described in getAttributes().
     *
     * This method MUST be implemented in such a way as to retain the
     * immutability of the message, and MUST return an instance that has the
     * updated attribute.
     *
     * @see getAttributes()
     *
     * @param string $name  the attribute name
     * @param mixed  $value the value of the attribute
     *
     * @return static
     */
    public function withAttribute(string $name, mixed $value): static;
}
