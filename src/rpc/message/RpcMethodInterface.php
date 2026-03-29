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

interface RpcMethodInterface
{
    public function getTarget(): object|string;

    public function getTargetClass(): string;

    public function getServiceLocator(): ServiceLocatorInterface;

    public function getMethodName(): string;

    public function getArguments(): array;

    public function withArguments(array $args): static;

    public function getResult(): array;

    public function withResult(array $result): static;
}
