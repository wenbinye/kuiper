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

namespace kuiper\web;

use DI\Attribute\Inject;

use function DI\autowire;
use function DI\factory;
use function DI\get;

use kuiper\di\attribute\Bean;
use kuiper\di\ComponentCollection;
use kuiper\di\DefinitionConfiguration;
use kuiper\helper\ConfigAwareInterface;
use kuiper\helper\ConfigAwareTrait;

use function kuiper\helper\env;

use kuiper\logger\LoggerConfiguration;
use kuiper\logger\LoggerFactoryInterface;
use kuiper\serializer\Serializer;
use kuiper\web\exception\RedirectException;
use kuiper\web\exception\UnauthorizedException;
use kuiper\web\handler\DefaultLoginUrlBuilder;
use kuiper\web\handler\ErrorHandler;
use kuiper\web\handler\HttpRedirectHandler;
use kuiper\web\handler\IncludeStacktrace;
use kuiper\web\handler\LogErrorRenderer;
use kuiper\web\handler\LoginUrlBuilderInterface;
use kuiper\web\handler\UnauthorizedErrorHandler;
use kuiper\web\http\MediaType;
use kuiper\web\logging\LogFormatterInterface;
use kuiper\web\logging\TextFormatter;
use kuiper\web\middleware\AccessLog;
use kuiper\web\middleware\HealthyStatus;
use kuiper\web\middleware\Session;
use kuiper\web\security\Acl;
use kuiper\web\security\AclInterface;
use kuiper\web\security\UserIdentityNormalizer;
use kuiper\web\security\UserIdentityNormalizerInterface;
use kuiper\web\session\CacheSessionHandler;
use kuiper\web\session\CacheStoreSessionFactory;
use kuiper\web\session\SessionFactoryInterface;
use kuiper\web\view\PhpView;
use kuiper\web\view\TwigView;
use kuiper\web\view\ViewInterface;
use Laminas\Diactoros\ResponseFactory;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\App;
use Slim\Error\Renderers\HtmlErrorRenderer;
use Slim\Error\Renderers\JsonErrorRenderer;
use Slim\Error\Renderers\PlainTextErrorRenderer;
use Slim\Error\Renderers\XmlErrorRenderer;
use Slim\Exception\HttpUnauthorizedException;
use Slim\Factory\AppFactory;
use Slim\Interfaces\ErrorHandlerInterface;
use Slim\Interfaces\ErrorRendererInterface;
use Slim\Interfaces\RouteCollectorProxyInterface;
use Slim\Middleware\BodyParsingMiddleware;
use Slim\Middleware\ErrorMiddleware;
use Twig\Environment as Twig;
use Twig\Loader\FilesystemLoader;
use kuiper\web\ratelimit\RateLimiterInterface;
use kuiper\web\ratelimit\Storage\CacheRateLimitStorage;
use kuiper\web\ratelimit\SlidingWindowRateLimiter;

class WebConfiguration implements DefinitionConfiguration, ConfigAwareInterface
{
    use ConfigAwareTrait;

    /**
     * 验证 Web 配置的有效性.
     *
     * @throws \InvalidArgumentException 如果配置无效
     */
    private function validateConfig(): void
    {
        $webConfig = $this->config->get('application.web');

        // 验证日志采样率
        if (isset($webConfig['log_sample_rate'])) {
            $sampleRate = (float) $webConfig['log_sample_rate'];
            if ($sampleRate < 0.0 || $sampleRate > 1.0) {
                throw new \InvalidArgumentException(\sprintf('配置项 application.web.log_sample_rate 必须在 0.0 到 1.0 之间,当前值: %f', $sampleRate));
            }
        }

        // 验证请求体大小限制
        if (isset($webConfig['log_max_body_size'])) {
            $maxBodySize = (int) $webConfig['log_max_body_size'];
            if ($maxBodySize < 0) {
                throw new \InvalidArgumentException(\sprintf('配置项 application.web.log_max_body_size 必须大于等于 0,当前值: %d', $maxBodySize));
            }
        }

        // 验证会话生命周期
        if (isset($webConfig['session']['cookie_lifetime'])) {
            $lifetime = (int) $webConfig['session']['cookie_lifetime'];
            if ($lifetime < 0) {
                throw new \InvalidArgumentException(\sprintf('配置项 application.web.session.cookie_lifetime 必须大于等于 0,当前值: %d', $lifetime));
            }
        }

        // 验证会话安全密钥
        $sessionConfig = $webConfig['session'] ?? [];
        if (isset($sessionConfig['encryption_key'])) {
            $key = $sessionConfig['encryption_key'];
            if (!is_string($key) || 32 !== strlen($key)) {
                throw new \InvalidArgumentException('配置项 application.web.session.encryption_key 必须是正好 32 字节的字符串');
            }
        }

        if (isset($sessionConfig['signing_key'])) {
            $key = $sessionConfig['signing_key'];
            if (!is_string($key) || strlen($key) < 32) {
                throw new \InvalidArgumentException('配置项 application.web.session.signing_key 必须至少 32 字节的字符串');
            }
        }
    }

    public function getDefinitions(): array
    {
        $this->config->mergeWhenAbsent([
            'application' => [
                'web' => [
                    'log_file' => env('WEB_LOG_FILE', '{application.logging.path}/access.log'),
                    'log_post_body' => 'true' === env('WEB_LOG_POST_BODY'),
                    'log_max_body_size' => (int) env('WEB_LOG_MAX_BODY_SIZE', '1024'), // 默认 1KB
                    'log_sample_rate' => (float) env('WEB_LOG_SAMPLE_RATE', '1.0'),
                    'namespace' => env('WEB_NAMESPACE'),
                    'context_url' => env('WEB_CONTEXT_URL', ''),
                    'health_check_enabled' => 'true' === env('WEB_HEALTH_CHECK_ENABLED'),
                    'access_log_enabled' => 'true' === env('WEB_ACCESS_LOG_ENABLED', 'true'),
                    'error' => [
                        'display' => 'true' === env('WEB_ERROR_DISPLAY'),
                        'logging' => 'true' === env('WEB_ERROR_LOGGING', 'true'),
                        'include_stacktrace' => env('WEB_ERROR_INCLUDE_STACKTRACE', 'on_trace_param'),
                        'handlers' => [
                            RedirectException::class => HttpRedirectHandler::class,
                            UnauthorizedException::class => UnauthorizedErrorHandler::class,
                            HttpUnauthorizedException::class => UnauthorizedErrorHandler::class,
                        ],
                    ],
                    'view' => [
                        'engine' => env('WEB_VIEW_ENGINE'),
                        'path' => env('WEB_VIEW_PATH', '{application.base_path}/resources/views'),
                    ],
                    'session' => [
                        'enabled' => 'true' === env('WEB_SESSION_ENABLED'),
                        'prefix' => env('WEB_SESSION_PREFIX'),
                        'cookie_name' => env('WEB_SESSION_COOKIE_NAME'),
                        'cookie_lifetime' => (int) env('WEB_SESSION_COOKIE_LIFETIME', '1800'),
                    ],
                ],
                'logging' => [
                    'loggers' => [
                        'AccessLogLogger' => LoggerConfiguration::createAccessLogger('{application.web.log_file}'),
                    ],
                    'logger' => [
                        AccessLog::class => 'AccessLogLogger',
                    ],
                ],
            ],
        ]);
        $this->validateConfig();
        $this->addMiddleware();

        $definitions = [
            ErrorRendererInterface::class => autowire(LogErrorRenderer::class),
            RouteCollectorProxyInterface::class => \DI\get(App::class),
            AclInterface::class => autowire(Acl::class),
            AttributeProcessorInterface::class => autowire(AttributeProcessor::class)
                ->constructorParameter('contextUrl', get('application.web.context_url'))
                ->constructorParameter('namespace', get('application.web.namespace')),
        ];
        if (class_exists(Twig::class) && 'twig' === $this->config->getString('application.web.view.engine', 'twig')) {
            $definitions[ViewInterface::class] = factory([$this, 'twigView'])
                ->parameter('options', get('application.web.view'));
        } else {
            $definitions[ViewInterface::class] = factory([$this, 'phpView'])
                ->parameter('options', get('application.web.view'));
        }
        $definitions += $this->psr7Factory();

        return $definitions;
    }

    #[Bean]
    public function slimApp(ContainerInterface $container): App
    {
        $app = AppFactory::createFromContainer($container);
        $app->getRouteCollector()->setDefaultInvocationStrategy(new ControllerInvocationStrategy());

        return $app;
    }

    #[Bean]
    public function requestHandler(ContainerInterface $container, App $app, AttributeProcessorInterface $annotationProcessor): RequestHandlerInterface
    {
        $annotationProcessor->process();
        $middlewares = $container->get('application.web.middleware');
        if (is_array($middlewares)) {
            // 数组前面的先运行
            ksort($middlewares);
            $middlewares = array_reverse($middlewares);
            foreach ($middlewares as $middleware) {
                $app->add(is_string($middleware) ? $container->get($middleware) : $middleware);
            }
        }

        return $app;
    }

    #[Bean]
    public function accessLog(
        LogFormatterInterface $logFormatter,
        LoggerFactoryInterface $loggerFactory,
        #[Inject('application.web.log_sample_rate')]
        float $sampleRate,
    ): AccessLog {
        $log = new AccessLog($logFormatter, null, $sampleRate);
        $log->setLogger($loggerFactory->create(AccessLog::class));

        return $log;
    }

    #[Bean]
    public function rateLimiter(CacheItemPoolInterface $cache): RateLimiterInterface
    {
        $storage = new CacheRateLimitStorage($cache);

        return new SlidingWindowRateLimiter($storage);
    }

    #[Bean]
    public function accessLogTextFormatter(#[Inject('application.web')] array $config): LogFormatterInterface
    {
        $extraFields = ['query'];
        // 只有在启用日志记录 POST 请求体时才添加 body 字段
        if (!empty($config['log_post_body'])) {
            $extraFields[] = 'body';
        }

        return new TextFormatter(
            extra: $extraFields,
            maxBodySize: $config['log_max_body_size'] ?? 1024 // 默认最大 1KB
        );
    }

    #[Bean]
    public function errorMiddleware(
        ContainerInterface $container,
        App $app,
        LoggerFactoryInterface $loggerFactory,
        ErrorHandlerInterface $defaultErrorHandler,
        #[Inject('application.web.error')]
        ?array $options,
    ): ErrorMiddleware {
        $errorMiddleware = new ErrorMiddleware(
            $app->getCallableResolver(),
            $app->getResponseFactory(),
            (bool) ($options['display'] ?? $options['display_error'] ?? false),
            (bool) ($options['logging'] ?? $options['log_error'] ?? true),
            false,
            $loggerFactory->create(ErrorMiddleware::class)
        );
        $errorHandlers = $options['handlers'] ?? [];
        foreach ($errorHandlers as $type => $errorHandler) {
            $errorMiddleware->setErrorHandler($type, $container->get($errorHandler));
        }
        foreach (ComponentCollection::getComponents(attribute\ErrorHandler::class) as $attribute) {
            $errorHandler = $container->get($attribute->getComponentClass()->getName());
            foreach ($attribute->getExceptions() as $type) {
                $errorMiddleware->setErrorHandler($type, $errorHandler);
            }
        }
        $errorMiddleware->setDefaultErrorHandler($defaultErrorHandler);

        return $errorMiddleware;
    }

    #[Bean('webErrorRenderers')]
    public function webErrorRenderers(ContainerInterface $container): array
    {
        return [
            MediaType::APPLICATION_JSON => $container->get(JsonErrorRenderer::class),
            MediaType::APPLICATION_XML => $container->get(XmlErrorRenderer::class),
            MediaType::TEXT_XML => $container->get(XmlErrorRenderer::class),
            MediaType::TEXT_HTML => $container->get(HtmlErrorRenderer::class),
            MediaType::TEXT_PLAIN => $container->get(PlainTextErrorRenderer::class),
        ];
    }

    #[Bean]
    public function defaultErrorHandler(
        ResponseFactoryInterface $responseFactory,
        LoggerFactoryInterface $loggerFactory,
        ErrorRendererInterface $logErrorRenderer,
        #[Inject('webErrorRenderers')]
        array $errorRenderers,
        #[Inject('application.web.error.include_stacktrace')]
        ?string $includeStacktrace,
    ): ErrorHandlerInterface {
        $logger = $loggerFactory->create(ErrorHandler::class);

        // 根据配置和环境确定堆栈跟踪策略
        $strategy = $this->determineIncludeStacktraceStrategy($includeStacktrace);

        return new ErrorHandler(
            $responseFactory,
            $errorRenderers,
            $logErrorRenderer,
            $logger,
            includeStacktraceStrategy: $strategy
        );
    }

    /**
     * 根据配置和环境确定堆栈跟踪显示策略.
     *
     * 安全注意事项:
     * - 生产环境强制使用 NEVER 策略，其他值会产生警告
     * - 开发环境允许使用任意策略
     *
     * @param string|null $configuredStrategy 配置的策略值
     *
     * @return string 最终的策略值
     */
    private function determineIncludeStacktraceStrategy(?string $configuredStrategy): string
    {
        // 如果已明确配置，验证安全性
        if (null !== $configuredStrategy) {
            // 生产环境安全检查
            if (!$this->isDevelopmentEnvironment() && IncludeStacktrace::NEVER !== $configuredStrategy) {
                @trigger_error(
                    \sprintf(
                        '生产环境不应该启用堆栈跟踪显示 (当前值: %s)。为了安全，建议设置为 "never"。',
                        $configuredStrategy
                    ),
                    E_USER_WARNING
                );
            }

            return $configuredStrategy;
        }

        // 未配置时，根据环境自动判断
        if ($this->isDevelopmentEnvironment()) {
            return IncludeStacktrace::ON_TRACE_PARAM;
        }

        return IncludeStacktrace::NEVER;
    }

    /**
     * 检查是否为开发环境.
     *
     * @return bool 如果为开发环境返回 true
     */
    private function isDevelopmentEnvironment(): bool
    {
        // 检查常见的开发环境标识
        $env = $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? 'production';
        $debug = $_ENV['APP_DEBUG'] ?? $_SERVER['APP_DEBUG'] ?? 'false';

        return in_array(strtolower($env), ['dev', 'development', 'local'], true)
            || 'true' === strtolower((string) $debug);
    }

    #[Bean]
    public function responseFactory(): ResponseFactoryInterface
    {
        return AppFactory::determineResponseFactory();
    }

    public function phpView(?array $options): ViewInterface
    {
        $basePath = $this->config->get('application.base_path');
        $viewPath = rtrim($options['path'] ?? $basePath ?? getcwd(), '/');

        return new PhpView($viewPath, $options['extension'] ?? '.php');
    }

    public function twigView(?array $options): ViewInterface
    {
        $basePath = $this->config->get('application.base_path');
        $loaderPath = $options['path'] ?? $basePath ?? getcwd();

        $loader = new FilesystemLoader($loaderPath);

        if (!empty($options['alias'])) {
            foreach ($options['alias'] as $alias => $path) {
                $loader->addPath($path, $alias);
            }
        }

        $twig = new Twig($loader, $options ?? []);
        if (!empty($options['globals'])) {
            foreach ($options['globals'] as $name => $value) {
                $twig->addGlobal($name, $value);
            }
        }

        return new TwigView($twig, $options['extension'] ?? null);
    }

    #[Bean]
    public function sessionFactory(
        CacheItemPoolInterface $cache,
        #[Inject('application.web.session')]
        ?array $sessionConfig,
    ): SessionFactoryInterface {
        $sessionConfig = ($sessionConfig ?? []) + [
            'auto_start' => true,
            'lifetime' => $sessionConfig['cookie_lifetime'] ?? null,
            // 从配置中读取密钥
            'signing_key' => $sessionConfig['signing_key'] ?? null,
            'encryption_key' => $sessionConfig['encryption_key'] ?? null,
        ];

        return new CacheStoreSessionFactory(new CacheSessionHandler($cache, $sessionConfig), $sessionConfig);
    }

    #[Bean]
    public function loginUrlBuilder(
        #[Inject('application.web.login.url')]
        ?string $loginUrl,
        #[Inject('application.web.login.redirect_param')]
        ?string $redirectParam,
    ): LoginUrlBuilderInterface {
        return new DefaultLoginUrlBuilder($loginUrl ?? '/login', $redirectParam ?? 'redirect');
    }

    private function addMiddleware(): void
    {
        $middlewares = $this->config->get('application.web.middleware', []);
        if ($this->config->getBool('application.web.health_check_enabled')
            && !in_array(HealthyStatus::class, $middlewares, true)) {
            $middlewares[] = HealthyStatus::class;
        }
        if (!in_array(ErrorMiddleware::class, $middlewares, true)) {
            $middlewares[] = ErrorMiddleware::class;
        }
        if (!in_array(AccessLog::class, $middlewares, true)
            && $this->config->getBool('application.web.access_log_enabled')) {
            if (in_array(HealthyStatus::class, $middlewares, true)) {
                $pos = array_search(HealthyStatus::class, $middlewares, true);
                array_splice($middlewares, $pos + 1, 0, AccessLog::class);
            } else {
                $pos = array_search(ErrorMiddleware::class, $middlewares, true);
                array_splice($middlewares, $pos, 0, AccessLog::class);
            }
        }
        if (!in_array(BodyParsingMiddleware::class, $middlewares, true)) {
            $middlewares[] = BodyParsingMiddleware::class;
        }
        if ($this->config->getBool('application.web.session.enabled')
            && !in_array(Session::class, $middlewares, true)) {
            $middlewares[] = Session::class;
        }
        $this->config->set('application.web.middleware', $middlewares);
    }

    private function psr7Factory(): array
    {
        $factories = [
            'slim' => [
                'class' => \Slim\Psr7\Factory\ResponseFactory::class,
                'separate' => true,
            ],
            'nyholm' => [
                'class' => \Nyholm\Psr7\Factory\Psr17Factory::class,
                'separate' => false,
            ],
            'laminas-diactoros' => [
                'class' => ResponseFactory::class,
                'separate' => true,
            ],
        ];

        $preferred = $this->config->getString('application.web.http_factory');

        // 如果没有指定偏好,尝试自动检测
        if (null === $preferred) {
            return $this->autoDetectPsr7Factory($factories);
        }

        return $this->useSpecificPsr7Factory($factories, $preferred);
    }

    /**
     * 自动检测可用的 PSR-7 工厂实现.
     *
     * @param array $factories 工厂配置数组
     *
     * @return array PSR-7 工厂定义
     *
     * @throws \InvalidArgumentException 如果没有找到任何可用的实现
     */
    private function autoDetectPsr7Factory(array $factories): array
    {
        foreach ($factories as $name => $config) {
            if (class_exists($config['class'])) {
                return $this->createFactoryDefinitions($config);
            }
        }

        throw new \InvalidArgumentException('Could not detect any PSR-7 factory implementations. Please install one of: slim/psr7, nyholm/psr7, or laminas/laminas-diactoros');
    }

    /**
     * 使用指定的 PSR-7 工厂实现.
     *
     * @param array  $factories 工厂配置数组
     * @param string $preferred 首选工厂名称
     *
     * @return array PSR-7 工厂定义
     *
     * @throws \InvalidArgumentException 如果指定的工厂不存在或类未安装
     */
    private function useSpecificPsr7Factory(array $factories, string $preferred): array
    {
        if (!isset($factories[$preferred])) {
            throw new \InvalidArgumentException("Unknown PSR-7 factory '{$preferred}'. Available options: ".implode(', ', array_keys($factories)));
        }

        $config = $factories[$preferred];
        if (!class_exists($config['class'])) {
            throw new \InvalidArgumentException("PSR-7 factory class '{$config['class']}' not found. Please install the required package for '{$preferred}'");
        }

        return $this->createFactoryDefinitions($config);
    }

    /**
     * 创建 PSR-7 工厂定义.
     *
     * @param array $config 工厂配置
     *
     * @return array 工厂定义数组
     */
    private function createFactoryDefinitions(array $config): array
    {
        if ($config['separate']) {
            // 每个接口有独立的工厂类
            $baseClass = $config['class'];
            $namespace = substr($baseClass, 0, strrpos($baseClass, '\\'));

            return [
                RequestFactoryInterface::class => get($namespace.'\RequestFactory'),
                ResponseFactoryInterface::class => get($namespace.'\ResponseFactory'),
                StreamFactoryInterface::class => get($namespace.'\StreamFactory'),
                UriFactoryInterface::class => get($namespace.'\UriFactory'),
                UploadedFileFactoryInterface::class => get($namespace.'\UploadedFileFactory'),
                ServerRequestFactoryInterface::class => get($namespace.'\ServerRequestFactory'),
            ];
        }

        // 单一工厂类实现所有接口
        $def = get($config['class']);

        return [
            RequestFactoryInterface::class => $def,
            ResponseFactoryInterface::class => $def,
            StreamFactoryInterface::class => $def,
            UriFactoryInterface::class => $def,
            UploadedFileFactoryInterface::class => $def,
            ServerRequestFactoryInterface::class => $def,
        ];
    }

    #[Bean]
    public function userIdentityNormalizer(Serializer $serializer): UserIdentityNormalizerInterface
    {
        return new UserIdentityNormalizer($serializer);
    }
}
