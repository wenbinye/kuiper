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

namespace kuiper\rpc\logging;

use kuiper\helper\Arrays;
use kuiper\web\logging\LogContextInterface;
use kuiper\web\logging\LogFormatterInterface;
use kuiper\web\logging\LogFormatterTrait;

class JsonFormatter implements LogFormatterInterface
{
    use LogFormatterTrait;

    public const SERVER = [
        'service', 'method', 'status', 'remote_addr', 'time_local',
        'referer', 'body_bytes_sent', 'body_bytes_recv', 'request_id', 'request_time', 'extra',
    ];

    public const CLIENT = [
        'service', 'method', 'status', 'server_addr', 'time_local',
        'callee_service', 'callee_method',
        'body_bytes_sent', 'body_bytes_recv', 'request_id', 'request_time', 'extra',
    ];

    public function __construct(
        private readonly array $fields = self::SERVER,
        array $extra = ['params', 'pid'],
        string|callable $dateFormat = 'Y-m-d\TH:i:s.v',
    ) {
        $this->setExtra($extra);
        $this->dateFormatter = self::createDateFormatter($dateFormat);
    }

    /**
     * {@inheritDoc}
     */
    public function format(LogContextInterface $context): array
    {
        $messageContext = $this->createLogRecord($context);

        return [\kuiper\web\logging\JsonFormatter::jsonEncode(Arrays::select($messageContext, $this->fields))];
    }
}
