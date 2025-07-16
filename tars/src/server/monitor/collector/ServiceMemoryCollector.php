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

namespace kuiper\tars\server\monitor\collector;

class ServiceMemoryCollector extends AbstractCollector
{
    public function getValues(): array
    {
        // Fix: Properly escape server name to prevent command injection
        $serverName = escapeshellarg($this->getServerName());
        exec("ps -e -ww -o 'rsz,cmd' | grep {$serverName} | grep -v grep | awk '{count += $1}; END {print count}'",
            $serverMemInfo);
        if (isset($serverMemInfo[0])) {
            return [
                'appMemoryUsage' => $serverMemInfo[0],
            ];
        }

        return [];
    }
}
