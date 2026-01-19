<?php

declare(strict_types=1);

namespace tests\kuiper\reflection;

use kuiper\reflection\resolution\FqcnResolver;
use kuiper\reflection\resolution\UseStatementMap;
use PHPUnit\Framework\TestCase;

class FqcnResolverTest extends TestCase
{
    public function testResolveSimpleClassName(): void
    {
        $map = new UseStatementMap(
            ['User' => 'App\Models\User'],
            [],
            [],
            'App\Controllers'
        );

        $resolver = new FqcnResolver($map);

        $this->assertEquals('App\Models\User', $resolver->resolve('User'));
        $this->assertEquals('App\Models\User', $resolver->resolve('User', 'App\Services'));
    }

    public function testResolveAliasedClassName(): void
    {
        $map = new UseStatementMap(
            ['UserModel' => 'App\Models\User'],
            [],
            [],
            'App\Controllers'
        );

        $resolver = new FqcnResolver($map);

        $this->assertEquals('App\Models\User', $resolver->resolve('UserModel'));
    }

    public function testResolveFullyQualifiedName(): void
    {
        $map = UseStatementMap::empty('App\Controllers');
        $resolver = new FqcnResolver($map);

        $this->assertEquals(
            'App\Models\User',
            $resolver->resolve('\\App\\Models\\User')
        );
    }

    public function testResolveSpecialKeywords(): void
    {
        $map = UseStatementMap::empty('App\Models');
        $resolver = new FqcnResolver($map);

        $this->assertEquals('self', $resolver->resolve('self'));
        $this->assertEquals('static', $resolver->resolve('static'));
        $this->assertEquals('$this', $resolver->resolve('$this'));
    }

    public function testResolveWithoutUseStatements(): void
    {
        $map = UseStatementMap::empty('App\\Models');
        $resolver = new FqcnResolver($map);

        // Should prepend namespace
        $this->assertEquals(
            'App\\Models\\User',
            $resolver->resolve('User', 'App\\Models')
        );
    }

    public function testResolveWithUseStatementMap(): void
    {
        $map = new UseStatementMap(
            ['User' => 'App\Models\User', 'Product' => 'App\Models\Product'],
            [],
            [],
            'App'
        );

        $resolver = new FqcnResolver($map);

        $this->assertEquals('App\Models\User', $resolver->resolve('User'));
        $this->assertEquals('App\Models\Product', $resolver->resolve('Product'));
    }

    public function testResolveAll(): void
    {
        $map = new UseStatementMap(
            ['User' => 'App\Models\User', 'Product' => 'App\Models\Product'],
            [],
            [],
            'App'
        );

        $resolver = new FqcnResolver($map);

        $resolved = $resolver->resolveAll(['User', 'Product', 'Order'], 'App\\Models');

        $this->assertEquals('App\Models\User', $resolved[0]);
        $this->assertEquals('App\Models\Product', $resolved[1]);
        $this->assertEquals('App\\Models\\Order', $resolved[2]);
    }

    public function testResolveNamespacedAlias(): void
    {
        $map = new UseStatementMap(
            ['Models' => 'App\Models'],
            [],
            [],
            'App'
        );

        $resolver = new FqcnResolver($map);

        $this->assertEquals('App\Models\User', $resolver->resolve('Models\\User'));
    }

    public function testResolvePreservesLeadingBackslash(): void
    {
        $map = UseStatementMap::empty('App');
        $resolver = new FqcnResolver($map);

        // Leading backslash should be removed
        $this->assertEquals('stdClass', $resolver->resolve('\\stdClass'));
    }

    public function testGetUseStatementMap(): void
    {
        $map = new UseStatementMap(
            ['User' => 'App\Models\User'],
            [],
            [],
            'App'
        );

        $resolver = new FqcnResolver($map);

        $this->assertSame($map, $resolver->getUseStatementMap());
    }

    public function testResolveInGlobalNamespace(): void
    {
        $map = UseStatementMap::empty('');
        $resolver = new FqcnResolver($map);

        // No namespace to prepend
        $this->assertEquals('User', $resolver->resolve('User'));
    }

    public function testResolveWithFallbackNamespace(): void
    {
        $map = UseStatementMap::empty('App');
        $resolver = new FqcnResolver($map);

        // When use statement map doesn't have it, use provided namespace
        $this->assertEquals('App\Services\UserService', $resolver->resolve('UserService', 'App\\Services'));
    }
}
