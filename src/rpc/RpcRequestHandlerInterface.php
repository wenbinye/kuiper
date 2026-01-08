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

namespace kuiper\rpc;

use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;

interface RpcRequestHandlerInterface
{
    public function handle(RpcRequestInterface $request): RpcResponseInterface;
}
