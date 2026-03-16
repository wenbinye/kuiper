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
 * Codec 注册表，管理协议的编码器和解码器.
 */
class CodecRegistry
{
    /**
     * @var array<string, RpcEncoderInterface>
     */
    private array $encoders = [];

    /**
     * @var array<string, RpcDecoderInterface>
     */
    private array $decoders = [];

    /**
     * 注册指定协议的编码器和解码器.
     */
    public function register(string $protocolId, RpcEncoderInterface $encoder, RpcDecoderInterface $decoder): void
    {
        $this->encoders[$protocolId] = $encoder;
        $this->decoders[$protocolId] = $decoder;
    }

    /**
     * 获取指定协议的编码器.
     *
     * @throws \InvalidArgumentException 如果协议未注册
     */
    public function getEncoder(string $protocolId): RpcEncoderInterface
    {
        if (!isset($this->encoders[$protocolId])) {
            throw new \InvalidArgumentException("Encoder not found for protocol: {$protocolId}");
        }

        return $this->encoders[$protocolId];
    }

    /**
     * 获取指定协议的解码器.
     *
     * @throws \InvalidArgumentException 如果协议未注册
     */
    public function getDecoder(string $protocolId): RpcDecoderInterface
    {
        if (!isset($this->decoders[$protocolId])) {
            throw new \InvalidArgumentException("Decoder not found for protocol: {$protocolId}");
        }

        return $this->decoders[$protocolId];
    }

    /**
     * 检查指定协议的编码器是否已注册.
     */
    public function hasEncoder(string $protocolId): bool
    {
        return isset($this->encoders[$protocolId]);
    }

    /**
     * 检查指定协议的解码器是否已注册.
     */
    public function hasDecoder(string $protocolId): bool
    {
        return isset($this->decoders[$protocolId]);
    }
}
