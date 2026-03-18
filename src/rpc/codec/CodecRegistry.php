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

/**
 * Codec 注册表.
 *
 * 管理不同协议的 Codec 实例
 */
class CodecRegistry
{
    /**
     * @var array<string, CodecInterface>
     */
    private array $codecs = [];

    /**
     * 注册 Codec.
     */
    public function register(string $protocol, CodecInterface $codec): void
    {
        $this->codecs[$protocol] = $codec;
    }

    /**
     * 获取 Codec.
     *
     * @throws \InvalidArgumentException 如果协议未注册
     */
    public function getCodec(string $protocol): CodecInterface
    {
        if (!isset($this->codecs[$protocol])) {
            throw new \InvalidArgumentException("Codec for protocol '{$protocol}' not registered");
        }

        return $this->codecs[$protocol];
    }

    /**
     * 检查协议是否已注册.
     */
    public function has(string $protocol): bool
    {
        return isset($this->codecs[$protocol]);
    }
}
