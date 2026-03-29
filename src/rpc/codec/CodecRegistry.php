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

class CodecRegistry
{
    /**
     * @param (RequestCodecInterface&ResponseCodecInterface)[] $codecs
     */
    public function __construct(
        private array $codecs = [],
    ) {
    }

    public function register(RequestCodecInterface&ResponseCodecInterface $codec): self
    {
        $this->codecs[] = $codec;

        return $this;
    }

    /**
     * @deprecated Use getRequestCodec or getResponseCodec instead
     */
    public function get(string $protocol, string $serialization): ?CodecInterface
    {
        return $this->getRequestCodec($protocol, $serialization);
    }

    /**
     * Returns a codec that implements both RequestCodecInterface and ResponseCodecInterface.
     *
     * @return CodecInterface|null
     */
    public function getRequestCodec(string $protocol, string $serialization): ?CodecInterface
    {
        foreach ($this->codecs as $codec) {
            if ($codec->supports($protocol, $serialization)) {
                return $codec; // @phpstan-ignore return.type
            }
        }

        return null;
    }

    public function getResponseCodec(string $protocol, string $serialization): ?ResponseCodecInterface
    {
        foreach ($this->codecs as $codec) {
            if ($codec->supports($protocol, $serialization)) {
                return $codec;
            }
        }

        return null;
    }
}
