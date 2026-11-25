<?php

declare(strict_types=1);

namespace kuiper\jsonrpc\attribute;

use kuiper\di\MetadataComponentInterface;
use kuiper\rpc\attribute\RpcService;

/**
 * v0.8 兼容属性：TARS 生成器产出的接口上使用该注解.
 *
 * 标记为元数据组件，组件扫描不会尝试实例化该接口；服务实现通过
 * `#[Service]` 注册，服务名在 `application.rpc.server.services` 中声明。
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class JsonRpcService extends RpcService implements MetadataComponentInterface
{
}
