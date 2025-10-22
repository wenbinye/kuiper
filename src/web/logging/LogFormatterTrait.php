<?php

declare(strict_types=1);

namespace kuiper\web\logging;

use kuiper\helper\Arrays;
use kuiper\helper\Text;
use kuiper\swoole\Coroutine;
use kuiper\web\middleware\RemoteAddress;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ServerRequestInterface;

trait LogFormatterTrait
{
    /**
     * @var DateFormatterInterface
     */
    private DateFormatterInterface $dateFormatter;

    /**
     * @var string[]
     */
    private array $extra = [];

    private int $bodyMaxSize = 4096;

    public static function createDateFormatter(string|DateFormatterInterface $dateFormatter): DateFormatterInterface
    {
        if ($dateFormatter instanceof DateFormatterInterface) {
            return $dateFormatter;
        }

        return new DateFormatter($dateFormatter);
    }

    /**
     * Extract message context.
     *
     * @param LogContextInterface $context
     *
     * @return array
     */
    private function createLogRecord(LogContextInterface $context): array
    {
        $request = $context->getRequest();

        return [
            'remote_addr' => $this->getRemoteAddress($request),
            'remote_user' => $this->getRemoteUser($request),
            'time_local' => $this->getTimeLocal($context),
            'request_method' => $request->getMethod(),
            'request_uri' => (string) $request->getUri(),
            'request' => $this->getRequestString($request),
            'status' => $this->getStatusCode($context),
            'body_bytes_sent' => $this->getResponseSize($context),
            'body_bytes_recv' => $request->getBody()->getSize(),
            'http_referer' => $request->getHeaderLine('Referer'),
            'http_user_agent' => $request->getHeaderLine('User-Agent'),
            'http_x_forwarded_for' => $this->getHttpXForwardedFor($request),
            'request_time' => $this->getRequestTime($context),
            'extra' => $this->getExtra($context),
        ];
    }

    private function getRemoteAddress(RequestInterface $request): string
    {
        if ($request instanceof ServerRequestInterface) {
            return RemoteAddress::getAll($request)[0] ?? '-';
        } else {
            return '-';
        }
    }

    private function getRemoteUser(RequestInterface $request): string
    {
        return $request->getUri()->getUserInfo();
    }

    private function getTimeLocal(LogContextInterface $context): string
    {
        return $this->dateFormatter->format($context->getStartTime());
    }

    private function getRequestString(RequestInterface $request): string
    {
        $method = strtoupper($request->getMethod());
        $host = $request->getUri()->getHost().($request->getUri()->getPort() > 0 ? ':'.$request->getUri()->getPort() : '');
        $path = $request->getUri()->getPath();
        $scheme = strtoupper('' !== $request->getUri()->getScheme() ? $request->getUri()->getScheme() : 'tcp');
        $protocolVersion = $request->getProtocolVersion();

        return "$method $host$path $scheme/$protocolVersion";
    }

    private function getHttpXForwardedFor(RequestInterface $request): string
    {
        if ($request instanceof ServerRequestInterface) {
            return RemoteAddress::getAll($request)[0] ?? '-';
        } else {
            return '-';
        }
    }

    private function getStatusCode(LogContextInterface $context): int
    {
        if ($context->hasError()) {
            return 500;
        } elseif ($context->hasResponse()) {
            return $context->getResponse()->getStatusCode();
        } else {
            return 503;
        }
    }

    private function getResponseSize(LogContextInterface $context): int
    {
        return $context->hasResponse() ? $context->getResponse()->getBody()->getSize() : 0;
    }

    private function getRequestTime(LogContextInterface $context): float
    {
        return round($context->getRequestTime() * 1000, 2);
    }

    private function getExtra(LogContextInterface $context): array
    {
        $extra = [];
        foreach ($this->extra as $name => $valueExtractor) {
            $value = $valueExtractor($context);
            if (isset($value)) {
                $extra[$name] = $value;
            }
        }

        return $extra;
    }

    private function setExtra(array $extra): void
    {
        $this->extra = Arrays::select([
            'query' => [$this, 'getQueryString'],
            'body' => [$this, 'getRequestBody'],
            'headers' => [$this, 'getRequestHeaders'],
            'cookies' => $this->getRequestHeaderLine('cookies'),
            'jwt' => [$this, 'getJwtPayload'],
            'pid' => [$this, 'getPid'],
        ], $extra);
        foreach ($extra as $name) {
            if (str_starts_with($name, 'header.')) {
                $this->extra[$name] = $this->getRequestHeaderLine(substr($name, 7));
            }
        }
    }

    private function getQueryString(LogContextInterface $context): ?string
    {
        if ($context->getRequest() instanceof ServerRequestInterface) {
            return http_build_query($context->getRequest()->getQueryParams());
        }

        return null;
    }

    private function getRequestBody(LogContextInterface $context): ?string
    {
        $request = $context->getRequest();
        $bodySize = $request->getBody()->getSize();
        if ($bodySize > $this->bodyMaxSize) {
            return 'body with '.$bodySize.' bytes';
        } else {
            $body = (string) $request->getBody();
            if (\mb_check_encoding($body, 'utf-8')) {
                return $body;
            } else {
                return 'binary data with '.$bodySize.'bytes';
            }
        }
    }

    private function getRequestHeaders(LogContextInterface $context): array
    {
        return $context->getRequest()->getHeaders();
    }

    private function getRequestHeaderLine(string $name): callable
    {
        return function (LogContextInterface $context) use ($name): string {
            return $context->getRequest()->getHeaderLine($name);
        };
    }

    private function getJwtPayload(LogContextInterface $context): ?array
    {
        $tokenHeader = $context->getRequest()->getHeaderLine('Authorization');
        if (Text::isNotEmpty($tokenHeader) && str_starts_with($tokenHeader, 'Bearer ')) {
            $parts = explode('.', substr($tokenHeader, 7));
            if (isset($parts[1])) {
                return json_decode(base64_decode($parts[1], true), true);
            }
        }

        return null;
    }

    private function getPid(LogContextInterface $context): array
    {
        if (Coroutine::isEnabled()) {
            return [
                'pid' => getmygid(),
                'cid' => Coroutine::getCoroutineId(),
            ];
        } else {
            return ['process_id' => getmygid()];
        }
    }
}
