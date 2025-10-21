<?php

declare(strict_types=1);

namespace kuiper\di;

use kuiper\helper\ComposerJson;
use Psr\Container\ContainerInterface;

class ContainerFactory implements ContainerFactoryInterface
{
    public function __construct(private readonly string $basePath)
    {
    }

    public function create(): ContainerInterface
    {
        if (!file_exists($this->basePath.'/vendor/autoload.php')
            || !file_exists($this->basePath.'/composer.json')) {
            throw new \InvalidArgumentException("Cannot find composer.json in project '$this->basePath'");
        }
        $this->classLoader = require $this->basePath.'/vendor/autoload.php';
        $composerJson = ComposerJson::read($this->basePath.'/composer.json');
        $configFile = $this->basePath.'/'.$composerJson->getString('extra.kuiper.config-file', 'config/container.php');
        if (file_exists($configFile)) {
            $config = require $configFile;

            if (!empty($config['configuration'])) {
                foreach ($config['configuration'] as $configurationBean) {
                    if (is_string($configurationBean)) {
                        $configurationBean = new $configurationBean();
                    }
                    $this->addConfiguration($configurationBean);
                }
            }
            if (!empty($config['component_scan'])) {
                $this->componentScan($config['component_scan']);
            }
        }

        return $builder;
    }
}
