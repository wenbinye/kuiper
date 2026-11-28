<?php

/*
 * kuiper OpenTelemetry 端到端示例（HTTP 入站 + DB + Redis + HTTP 出站）
 *
 * 启动本地观测栈与依赖服务（见 deploy/otel/docker-compose.yml）：
 *   docker compose -f deploy/otel/docker-compose.yml --profile deps up -d
 *
 * 启动示例服务（仓库根目录执行）：
 *   OTEL_ENABLED=true \
 *   OTEL_SERVICE_NAME=otel-demo \
 *   OTEL_EXPORTER_OTLP_ENDPOINT=http://127.0.0.1:4318 \
 *   DB_HOST=127.0.0.1 DB_PORT=13306 DB_NAME=kuiper_demo DB_USER=kuiper DB_PASSWORD=kuiper-demo \
 *   REDIS_HOST=127.0.0.1 REDIS_PORT=16379 \
 *   php -S 127.0.0.1:8090 examples/otel-demo/server.php
 *
 * 触发一次请求：
 *   curl -s http://127.0.0.1:8090/
 *
 * 验证 trace 与 metrics 落库的查询命令见 examples/otel-demo/README.md。
 */

declare(strict_types=1);

use GuzzleHttp\Psr7\HttpFactory;
use kuiper\cache\CacheConfiguration;
use kuiper\db\ConnectionInterface;
use kuiper\db\DbConfiguration;
use kuiper\db\QueryBuilderInterface;
use kuiper\di\ContainerBuilder;
use kuiper\event\EventConfiguration;
use kuiper\helper\Config;
use kuiper\http\client\HttpClientConfiguration;
use kuiper\logger\LoggerConfiguration;
use kuiper\otel\OtelConfiguration;
use kuiper\otel\middleware\TraceWebRequest;
use kuiper\swoole\PoolConfiguration;
use kuiper\web\WebConfiguration;
use Nyholm\Psr7Server\ServerRequestCreator;
use GuzzleHttp\ClientInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

require_once dirname(__DIR__, 2).'/vendor/autoload.php';

$classLoader = require dirname(__DIR__, 2).'/vendor/autoload.php';

$config = Config::create([
    'application' => [
        // HTTP 出站默认目标：本地 VictoriaMetrics 只读接口（不依赖外部服务）
        'http_client' => [
            'default' => [
                'timeout' => 5.0,
            ],
        ],
    ],
]);
$builder = new ContainerBuilder($classLoader, $config);
$builder
    ->addConfiguration(new LoggerConfiguration())
    ->addConfiguration(new EventConfiguration())
    ->addConfiguration(new PoolConfiguration()) // 连接池工厂（本机加载了 swoole 扩展时 DbConfiguration 需要）
    ->addConfiguration(new DbConfiguration())
    ->addConfiguration(new CacheConfiguration())
    ->addConfiguration(new HttpClientConfiguration())
    ->addConfiguration(new OtelConfiguration())
    ->addConfiguration(new WebConfiguration());
$container = $builder->build();

/**
 * 业务处理器：一次请求里依次触发 DB 查询、Redis 读写、HTTP 出站调用，
 * 三类 CLIENT span 都挂在 TraceWebRequest 生成的 SERVER span 之下.
 */
final class DemoHandler implements RequestHandlerInterface
{
    public function __construct(
        private readonly QueryBuilderInterface $queryBuilder,
        private readonly \Redis $redis,
        private readonly ClientInterface $httpClient,
        private readonly string $outboundUrl,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        // 1. DB 查询（StatementQueriedEvent -> CLIENT span + db.client.* 指标）
        $rows = $this->queryBuilder->from('otel_demo')->cols(['id', 'name'])->limit(1)->query()->fetchAll();

        // 2. Redis 读写（TracingRedis -> CLIENT span + db.client.* 指标）
        $this->redis->setex('otel:demo:last', 60, json_encode(['at' => date('c'), 'rows' => count($rows)]));
        $cached = $this->redis->get('otel:demo:last');
        $hits = $this->redis->incr('otel:demo:hits');

        // 3. HTTP 出站（TraceGuzzleRequest 注入 traceparent -> CLIENT span + http.client.* 指标）
        $outbound = $this->httpClient->send(
            new \GuzzleHttp\Psr7\Request('GET', $this->outboundUrl)
        );

        return new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode([
            'db_rows' => count($rows),
            'redis_cached' => is_string($cached) ? $cached : null,
            'redis_hits' => $hits,
            'outbound_status' => $outbound->getStatusCode(),
        ], JSON_THROW_ON_ERROR));
    }
}

// 首次建表（CREATE/INSERT 也走埋点，同样会产生 span）
try {
    /** @var ConnectionInterface $connection */
    $connection = $container->get(ConnectionInterface::class);
    $connection->exec('CREATE TABLE IF NOT EXISTS otel_demo (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(64) NOT NULL)');
    $connection->exec("INSERT IGNORE INTO otel_demo (name) VALUES ('hello')");
} catch (\Throwable $e) {
    error_log('[otel-demo] bootstrap failed: '.$e->getMessage());
    http_response_code(500);
    echo 'bootstrap failed: '.$e->getMessage();

    return;
}

$handler = new DemoHandler(
    $container->get(QueryBuilderInterface::class),
    $container->get(\Redis::class),
    $container->get(GuzzleHttp\ClientInterface::class),
    getenv('DEMO_OUTBOUND_URL') ?: 'http://127.0.0.1:8428/api/v1/status/buildinfo'
);

// HTTP 入站埋点：生产环境由 WebConfiguration 把 TraceWebRequest 挂进 Slim 中间件链；
// 示例为了独立运行，手动构造 PSR-15 链
$psr17Factory = new HttpFactory();
$creator = new ServerRequestCreator($psr17Factory, $psr17Factory, $psr17Factory, $psr17Factory);
$serverRequest = $creator->fromGlobals();

/** @var TraceWebRequest $middleware */
$middleware = $container->get(TraceWebRequest::class);
$response = $middleware->process($serverRequest, $handler);

http_response_code($response->getStatusCode());
foreach ($response->getHeaders() as $name => $values) {
    foreach ($values as $value) {
        header($name.': '.$value, false);
    }
}
echo $response->getBody();
