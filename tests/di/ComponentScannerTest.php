<?php

declare(strict_types=1);

namespace kuiper\di;


use kuiper\di\attribute\Configuration;
use kuiper\TestCase;

class ComponentScannerTest extends TestCase
{
    public function testScan(): void
    {
        ComponentCollection::clear();
        $classLoader = require dirname(__DIR__, 2) .'/vendor/autoload.php';
        $scanner = new ComponentScanner($classLoader);
        $scanner->scan([__NAMESPACE__.'\\fixtures\\scan']);
        $components = ComponentCollection::getComponents(Configuration::class);
        $this->assertCount(1, $components);

    }
}
