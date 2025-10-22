<?php

declare(strict_types=1);

namespace kuiper\di;

use Composer\Autoload\ClassLoader;
use DI\Container;
use DI\Definition\Source\AttributeBasedAutowiring;
use DI\Definition\Source\DefinitionArray;
use DI\Definition\Source\DefinitionFile;
use DI\Definition\Source\DefinitionSource;
use DI\Definition\Source\ReflectionBasedAutowiring;
use DI\Definition\Source\SourceChain;
use DI\Proxy\NativeProxyFactory;
use DI\Proxy\ProxyFactory;
use kuiper\di\attribute\Configuration;
use kuiper\helper\ConfigAwareInterface;
use kuiper\helper\ConfigInterface;
use Psr\Container\ContainerInterface;

/**
 * @psalm-template ContainerClass of Container
 */
class ContainerBuilder implements ContainerBuilderInterface
{
    /**
     * Name of the container class, used to create the container.
     *
     * @var class-string<Container>
     *
     * @psalm-var class-string<ContainerClass>
     */
    private string $containerClass;

    private bool $useAutowiring = true;

    private bool $useAttributes = true;

    private BeanAwareAutowiring $autowiring;

    /**
     * If PHP-DI is wrapped in another container, this references the wrapper.
     */
    private ?ContainerInterface $wrapperContainer = null;

    /**
     * @var DefinitionSource[]|string[]|array[]
     */
    private array $definitionSources = [];

    /**
     * @var string[]
     */
    private array $namespacesToScan = [];

    /**
     * @var string[]
     */
    private array $excludedNamespaces = [];

    /**
     * Whether the container has already been built.
     */
    private bool $locked = false;

    /**
     * If set, write the proxies to disk in this directory to improve performances.
     */
    private ?string $proxyDirectory = null;

    /**
     * Configuration objects.
     *
     * @var object[]
     */
    private array $configurations = [];

    /**
     * @param class-string<Container> $containerClass name of the container class, used to create the container
     *
     * @psalm-param class-string<ContainerClass> $containerClass
     */
    public function __construct(
        private readonly ClassLoader $classLoader,
        private readonly ConfigInterface $config,
        string $containerClass = Container::class,
    ) {
        $this->containerClass = $containerClass;
        $this->autowiring = new BeanAwareAutowiring();
    }

    /**
     * Enable or disable the use of autowiring to guess injections.
     *
     * Enabled by default.
     *
     * @return $this
     */
    public function useAutowiring(bool $bool): self
    {
        $this->ensureNotLocked();

        $this->useAutowiring = $bool;

        return $this;
    }

    /**
     * Enable or disable the use of PHP 8 attributes to configure injections.
     *
     * Disabled by default.
     *
     * @return $this
     */
    public function useAttributes(bool $bool): self
    {
        $this->ensureNotLocked();

        $this->useAttributes = $bool;

        return $this;
    }

    /**
     * Configure the proxy generation.
     *
     * For dev environment, use `writeProxiesToFile(false)` (default configuration)
     * For production environment, use `writeProxiesToFile(true, 'tmp/proxies')`
     *
     * @see https://php-di.org/doc/lazy-injection.html
     *
     * @param bool        $writeToFile    If true, write the proxies to disk to improve performances
     * @param string|null $proxyDirectory Directory where to write the proxies
     *
     * @return $this
     *
     * @throws \InvalidArgumentException when writeToFile is set to true and the proxy directory is null
     */
    public function writeProxiesToFile(bool $writeToFile, ?string $proxyDirectory = null): self
    {
        $this->ensureNotLocked();

        if ($writeToFile && null === $proxyDirectory) {
            throw new \InvalidArgumentException('The proxy directory must be specified if you want to write proxies on disk');
        }
        $this->proxyDirectory = $writeToFile ? $proxyDirectory : null;

        return $this;
    }

    /**
     * If PHP-DI's container is wrapped by another container, we can
     * set this so that PHP-DI will use the wrapper rather than itself for building objects.
     *
     * @return $this
     */
    public function wrapContainer(ContainerInterface $otherContainer): self
    {
        $this->ensureNotLocked();

        $this->wrapperContainer = $otherContainer;

        return $this;
    }

    /**
     * Add definitions to the container.
     *
     * @param string|array|DefinitionSource ...$definitions Can be an array of definitions, the
     *                                                      name of a file containing definitions
     *                                                      or a DefinitionSource object.
     *
     * @return $this
     */
    public function addDefinitions(string|array|DefinitionSource ...$definitions): self
    {
        $this->ensureNotLocked();

        foreach ($definitions as $definition) {
            $this->definitionSources[] = $definition;
        }

        return $this;
    }

    public function addBeanAwareInjection(BeanAwareInjection $injection): self
    {
        $this->autowiring->add($injection);

        return $this;
    }

    public function addConfiguration(object $configuration): self
    {
        if ($configuration instanceof ContainerBuilderAwareInterface) {
            $configuration->setContainerBuilder($this);
        }
        if ($configuration instanceof ConfigAwareInterface) {
            $configuration->setConfig($this->config);
        }
        $configurationClass = new \ReflectionClass($configuration);
        $configurationAttributes = $configurationClass->getAttributes(Configuration::class);
        if (!empty($configurationAttributes)) {
            foreach ($configurationAttributes as $reflectionAttribute) {
                /** @var Configuration $attribute */
                $attribute = $reflectionAttribute->newInstance();
                if (count($attribute->getDependsOn()) > 0) {
                    foreach ($attribute->getDependsOn() as $dependConfigurationClass) {
                        $this->addConfiguration(new $dependConfigurationClass());
                    }
                }
            }
        }
        $this->configurations[get_class($configuration)] = $configuration;

        return $this;
    }

    public function componentScan(array $namespaces): self
    {
        foreach ($namespaces as $namespace) {
            $this->namespacesToScan[$namespace] = true;
        }

        return $this;
    }

    public function componentScanExclude(string $namespace): self
    {
        $this->excludedNamespaces[$namespace] = true;

        return $this;
    }

    private function scanComponents(): void
    {
        $scanner = new ComponentScanner($this->classLoader);
        foreach ($this->excludedNamespaces as $excludedNamespace) {
            $scanner->exclude($excludedNamespace);
        }
        $scanner->scan(array_keys($this->namespacesToScan));
    }

    private function ensureNotLocked(): void
    {
        if ($this->locked) {
            throw new \LogicException('The ContainerBuilder cannot be modified after the container has been built');
        }
    }

    private function registerConfigurations(): void
    {
        foreach (ComponentCollection::getComponents(Configuration::class) as $configuration) {
            $this->addConfiguration($configuration->getComponentClass()->newInstance());
        }
        if (!empty($this->configurations)) {
            $definitionLoader = new ConfigurationDefinitionLoader();
            foreach ($this->configurations as $configuration) {
                $this->addDefinitions($definitionLoader->getDefinitions($configuration));
            }
        }
    }

    public function build(): ContainerInterface
    {
        $this->scanComponents();
        $this->registerConfigurations();
        $sources = array_reverse($this->definitionSources);

        if ($this->useAttributes) {
            $this->autowiring->setAutowiring(new AttributeBasedAutowiring());
            $sources[] = $this->autowiring;
        } elseif ($this->useAutowiring) {
            $this->autowiring->setAutowiring(new ReflectionBasedAutowiring());
            $sources[] = $this->autowiring;
        }

        $sources = array_map(function ($definitions) {
            if (is_string($definitions)) {
                // File
                return new DefinitionFile($definitions, $this->autowiring);
            }
            if (is_array($definitions)) {
                return new DefinitionArray($definitions, $this->autowiring);
            }

            return $definitions;
        }, $sources);
        $source = new SourceChain($sources);

        // Mutable definition source
        $source->setMutableDefinitionSource(new DefinitionArray([], $this->autowiring));

        $proxyFactory = (\PHP_VERSION_ID >= 80400)
            ? new NativeProxyFactory()
            : new ProxyFactory($this->proxyDirectory);

        $this->locked = true;

        $containerClass = $this->containerClass;

        return new $containerClass($source, $proxyFactory, $this->wrapperContainer);
    }
}
