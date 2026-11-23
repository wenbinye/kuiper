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

namespace kuiper\rpc\attribute;

use kuiper\di\attribute\Component;
use kuiper\di\MetadataComponentInterface;

#[\Attribute(\Attribute::TARGET_CLASS)]
class RpcClient extends Component implements MetadataComponentInterface
{
    public function __construct(
        private readonly string $ns = '',
        private readonly string $service = '',
        private readonly string $version = '',
        private readonly string $serialization = 'jsonrpc',
        private readonly ?string $name = null,
    ) {
        parent::__construct($name);
    }

    public function getNs(): string
    {
        return $this->ns;
    }

    public function getService(): string
    {
        return $this->service;
    }

    public function getVersion(): string
    {
        return $this->version;
    }

    public function getSerialization(): string
    {
        return $this->serialization;
    }
}
