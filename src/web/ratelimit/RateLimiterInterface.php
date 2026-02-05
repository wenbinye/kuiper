<?php

declare(strict_types=1);

/*
 * This file is part of the Kuiper package.
 *
 * (c) Ye Wenbin <wenbinye@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace kuiper\web\ratelimit;

use Psr\Http\Message\ServerRequestInterface;

/**
 * 速率限制器接口.
 */
interface RateLimiterInterface
{
    /**
     * 检查请求是否超过速率限制.
     *
     * @param ServerRequestInterface $request HTTP 请求
     * @param string                 $key     限制键（如 IP 地址、用户 ID）
     * @param int                    $limit   时间窗口内允许的最大请求数
     * @param int                    $window  时间窗口大小（秒）
     */
    public function limit(ServerRequestInterface $request, string $key, int $limit, int $window): RateLimitInfo;
}
