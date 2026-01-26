<?php

declare(strict_types=1);

namespace tests\kuiper\reflection\analysis;

use kuiper\reflection\analysis\ClassNodeVisitor;
use kuiper\reflection\resolution\UseStatementMap;
use PhpParser\NodeTraverser;
use PhpParser\ParserFactory;
use PhpParser\PhpVersion;
use PHPUnit\Framework\TestCase;

class ClassNodeVisitorUseStatementTest extends TestCase
{
    private $parser;

    protected function setUp(): void
    {
        $factory = new ParserFactory();
        $this->parser = $factory->createForVersion(PhpVersion::fromComponents(8, 1));
    }

    private function parseCode(string $code, ?UseStatementMap $useStatementMap = null, string $fileName = ''): array
    {
        $stmts = $this->parser->parse($code);
        $traverser = new NodeTraverser();
        $visitor = new ClassNodeVisitor($fileName, $useStatementMap);
        $traverser->addVisitor($visitor);
        $traverser->traverse($stmts);

        return $visitor->getClasses();
    }

    public function testResolveAttributeWithUseStatement(): void
    {
        $code = <<<'PHP'
<?php
namespace App\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use kuiper\di\attribute\Component;

#[Component]
#[AsCommand(name: 'foo')]
class FooCommand
{
}
PHP;

        // 模拟从文件中解析的 use 语句
        $useStatementMap = new UseStatementMap(
            [
                'AsCommand' => 'Symfony\\Component\\Console\\Attribute\\AsCommand',
                'Component' => 'kuiper\\di\\attribute\\Component',
            ],
            [], // functions
            [], // constants
            'App\\Console' // namespace
        );

        $classes = $this->parseCode($code, $useStatementMap, '/path/to/FooCommand.php');

        $this->assertCount(1, $classes);
        $this->assertEquals('App\\Console\\FooCommand', $classes[0]->getClassName());

        $attributes = $classes[0]->getAttributes();
        $this->assertCount(2, $attributes);

        // 验证第一个属性是 Component
        $this->assertEquals('kuiper\\di\\attribute\\Component', $attributes[0]->getName());

        // 验证第二个属性是 AsCommand，并且是正确的完全限定名称
        $this->assertEquals('Symfony\\Component\\Console\\Attribute\\AsCommand', $attributes[1]->getName());
    }

    public function testResolveAttributeWithAliasedUseStatement(): void
    {
        $code = <<<'PHP'
<?php
namespace App\Console;

use Symfony\Component\Console\Attribute\AsCommand as Cmd;
use kuiper\di\attribute\Component;

#[Component]
#[Cmd(name: 'foo')]
class FooCommand
{
}
PHP;

        $useStatementMap = new UseStatementMap(
            [
                'Cmd' => 'Symfony\\Component\\Console\\Attribute\\AsCommand',
                'Component' => 'kuiper\\di\\attribute\\Component',
            ],
            [],
            [],
            'App\\Console'
        );

        $classes = $this->parseCode($code, $useStatementMap);

        $this->assertCount(1, $classes);

        $attributes = $classes[0]->getAttributes();
        $this->assertCount(2, $attributes);

        // 验证使用别名的 AsCommand 被正确解析
        $this->assertEquals('Symfony\\Component\\Console\\Attribute\\AsCommand', $attributes[1]->getName());
    }

    public function testResolveParentClassWithUseStatement(): void
    {
        $code = <<<'PHP'
<?php
namespace App\Models;

use App\Models\Base\BaseModel;

class User extends BaseModel
{
}
PHP;

        $useStatementMap = new UseStatementMap(
            [
                'BaseModel' => 'App\\Models\\Base\\BaseModel',
            ],
            [],
            [],
            'App\\Models'
        );

        $classes = $this->parseCode($code, $useStatementMap);

        $this->assertCount(1, $classes);
        $this->assertEquals('App\\Models\\Base\\BaseModel', $classes[0]->getParentClass());
    }

    public function testResolveInterfaceWithUseStatement(): void
    {
        $code = <<<'PHP'
<?php
namespace App\Models;

use App\Contracts\UserInterface;

class User implements UserInterface
{
}
PHP;

        $useStatementMap = new UseStatementMap(
            [
                'UserInterface' => 'App\\Contracts\\UserInterface',
            ],
            [],
            [],
            'App\\Models'
        );

        $classes = $this->parseCode($code, $useStatementMap);

        $this->assertCount(1, $classes);
        $this->assertEquals(['App\\Contracts\\UserInterface'], $classes[0]->getInterfaces());
    }

    public function testResolveTraitWithUseStatement(): void
    {
        $code = <<<'PHP'
<?php
namespace App\Models;

use App\Traits\Loggable;

class User
{
    use Loggable;
}
PHP;

        $useStatementMap = new UseStatementMap(
            [
                'Loggable' => 'App\\Traits\\Loggable',
            ],
            [],
            [],
            'App\\Models'
        );

        $classes = $this->parseCode($code, $useStatementMap);

        $this->assertCount(1, $classes);
        $this->assertEquals(['App\\Traits\\Loggable'], $classes[0]->getTraits());
    }

    public function testFullyQualifiedAttributeTakesPrecedence(): void
    {
        $code = <<<'PHP'
<?php
namespace App\Console;

use Symfony\Component\Console\Attribute\AsCommand;

#[\Symfony\Component\Console\Attribute\AsCommand(name: 'foo')]
class FooCommand
{
}
PHP;

        $useStatementMap = new UseStatementMap(
            [
                'AsCommand' => 'Some\\Other\\AsCommand',
            ],
            [],
            [],
            'App\\Console'
        );

        $classes = $this->parseCode($code, $useStatementMap);

        $this->assertCount(1, $classes);

        $attributes = $classes[0]->getAttributes();
        $this->assertCount(1, $attributes);

        // 完全限定名称应该优先于 use 语句
        $this->assertEquals('Symfony\\Component\\Console\\Attribute\\AsCommand', $attributes[0]->getName());
    }

    public function testResolveNamespacedAttributeWithUseStatement(): void
    {
        $code = <<<'PHP'
<?php
namespace App\Console;

use Symfony\Component\Console\Attribute as ConsoleAttrs;

#[ConsoleAttrs\AsCommand(name: 'foo')]
class FooCommand
{
}
PHP;

        $useStatementMap = new UseStatementMap(
            [
                'ConsoleAttrs' => 'Symfony\\Component\\Console\\Attribute',
            ],
            [],
            [],
            'App\\Console'
        );

        $classes = $this->parseCode($code, $useStatementMap);

        $this->assertCount(1, $classes);

        $attributes = $classes[0]->getAttributes();
        $this->assertCount(1, $attributes);

        // 应该正确解析为 Symfony\Component\Console\Attribute\AsCommand
        $this->assertEquals('Symfony\\Component\\Console\\Attribute\\AsCommand', $attributes[0]->getName());
    }

    public function testEmptyUseStatementMap(): void
    {
        $code = <<<'PHP'
<?php
namespace App\Console;

use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'foo')]
class FooCommand
{
}
PHP;

        // 空的 use 语句映射
        $useStatementMap = UseStatementMap::empty('App\\Console');

        $classes = $this->parseCode($code, $useStatementMap);

        $this->assertCount(1, $classes);

        $attributes = $classes[0]->getAttributes();
        $this->assertCount(1, $attributes);

        // 如果没有 use 语句映射，应该回退到当前命名空间
        $this->assertEquals('App\\Console\\AsCommand', $attributes[0]->getName());
    }

    public function testMultipleAttributesFromDifferentNamespaces(): void
    {
        $code = <<<'PHP'
<?php
namespace App\Services;

use Symfony\Component\Console\Attribute\AsCommand;
use kuiper\di\attribute\Component;
use Doctrine\ORM\Mapping as ORM;

#[Component]
#[AsCommand(name: 'import')]
#[ORM\Entity]
class ImportService
{
}
PHP;

        $useStatementMap = new UseStatementMap(
            [
                'AsCommand' => 'Symfony\\Component\\Console\\Attribute\\AsCommand',
                'Component' => 'kuiper\\di\\attribute\\Component',
                'ORM' => 'Doctrine\\ORM\\Mapping',
            ],
            [],
            [],
            'App\\Services'
        );

        $classes = $this->parseCode($code, $useStatementMap);

        $this->assertCount(1, $classes);

        $attributes = $classes[0]->getAttributes();
        $this->assertCount(3, $attributes);

        $attributeNames = array_map(fn ($attr) => $attr->getName(), $attributes);
        $this->assertContains('kuiper\\di\\attribute\\Component', $attributeNames);
        $this->assertContains('Symfony\\Component\\Console\\Attribute\\AsCommand', $attributeNames);
        $this->assertContains('Doctrine\\ORM\\Mapping\\Entity', $attributeNames);
    }

    public function testResolveClassInGlobalNamespace(): void
    {
        $code = <<<'PHP'
<?php

use stdClass;

#[\Attribute]
class MyAttribute
{
}
PHP;

        $useStatementMap = new UseStatementMap(
            [
                'stdClass' => 'stdClass',
            ],
            [],
            [],
            ''
        );

        $classes = $this->parseCode($code, $useStatementMap);

        $this->assertCount(1, $classes);
        $this->assertEquals('MyAttribute', $classes[0]->getClassName());
        $this->assertEquals('', $classes[0]->getNamespace());

        $attributes = $classes[0]->getAttributes();
        $this->assertCount(1, $attributes);
        $this->assertEquals('Attribute', $attributes[0]->getName());
    }

    public function testPreserveFullyQualifiedNames(): void
    {
        $code = <<<'PHP'
<?php
namespace App\Models;

use App\Models\BaseModel;

class User extends \App\Models\Base\BaseModel implements \Global\UserInterface
{
    use \Global\Loggable;
}
PHP;

        $useStatementMap = new UseStatementMap(
            [
                'BaseModel' => 'App\\Models\\BaseModel',
            ],
            [],
            [],
            'App\\Models'
        );

        $classes = $this->parseCode($code, $useStatementMap);

        $this->assertCount(1, $classes);
        $this->assertEquals('App\\Models\\Base\\BaseModel', $classes[0]->getParentClass());
        $this->assertEquals(['Global\\UserInterface'], $classes[0]->getInterfaces());
        $this->assertEquals(['Global\\Loggable'], $classes[0]->getTraits());
    }
}
