<?php

declare(strict_types=1);

namespace kuiper\jsonrpc\core;

use kuiper\serializer\BinaryString as BaseBinaryString;

/**
 * v0.8 兼容类型：TARS 生成器为二进制字段生成该类型.
 *
 * 序列化规则与 {@see BaseBinaryString} 一致（JSON 中为 base64 字符串）。
 */
class BinaryString extends BaseBinaryString
{
}
