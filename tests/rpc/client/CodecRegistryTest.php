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

namespace kuiper\rpc\client;

use kuiper\rpc\codec\CodecInterface;
use kuiper\rpc\codec\CodecRegistry;
use kuiper\rpc\codec\TcpJsonRpcCodec;
use PHPUnit\Framework\TestCase;

class CodecRegistryTest extends TestCase
{
    public function testRegistry(): void
    {
        $registry = new CodecRegistry();
        $codec = new TcpJsonRpcCodec();

        $registry->register('jsonrpc', $codec);

        $this->assertSame($codec, $registry->getCodec('jsonrpc'));
        $this->assertTrue($registry->has('jsonrpc'));
    }

    public function testHasReturnsFalseForUnregistered(): void
    {
        $registry = new CodecRegistry();

        $this->assertFalse($registry->has('unknown'));
    }

    public function testGetCodecThrowsException(): void
    {
        $registry = new CodecRegistry();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Codec for protocol 'unknown' not registered");
        $registry->getCodec('unknown');
    }

    public function testCodecInterfaceMock(): void
    {
        $codec = $this->createMock(CodecInterface::class);
        $this->assertInstanceOf(CodecInterface::class, $codec);
    }
}
