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

interface ServiceLocatorInterface extends \Stringable
{
    /**
     * @return string
     */
    public function getName(): string;

    /**
     * @return string
     */
    public function getNamespace(): string;

    /**
     * @return string
     */
    public function getVersion(): string;

    /**
     * @param ServiceLocatorInterface $other
     *
     * @return bool
     */
    public function equals(ServiceLocatorInterface $other): bool;
}
