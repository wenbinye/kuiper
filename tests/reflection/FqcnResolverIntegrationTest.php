<?php

declare(strict_types=1);

namespace tests\kuiper\reflection;

use kuiper\reflection\resolution\FqcnResolver;
use kuiper\reflection\resolution\UseStatementCache;
use PHPUnit\Framework\TestCase;

class FqcnResolverIntegrationTest extends TestCase
{
    private string $tempDir;
    private UseStatementCache $cache;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/kuiper-fqcn-test-'.uniqid();
        mkdir($this->tempDir, 0777, true);
        $this->cache = new UseStatementCache();
    }

    protected function tearDown(): void
    {
        $files = glob($this->tempDir.'/*');
        foreach ($files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        @rmdir($this->tempDir);
    }

    public function testResolvePhpDocTypeWithUseStatements(): void
    {
        // Create test file with use statements
        $code = '<?php
        namespace App\Services;

        use App\Models\User;
        use App\Models\Product as ProductModel;

        /**
         * @param User $user
         * @param ProductModel $product
         * @return User|null
         */
        function process(User $user, ProductModel $product): ?User {
            return $user;
        }';

        $file = $this->createTestFile('TestService.php', $code);

        // Parse use statements
        $map = $this->cache->getUseStatements($file);
        $resolver = new FqcnResolver($map);

        // Test resolution
        $this->assertEquals('App\Models\User', $resolver->resolve('User'));
        $this->assertEquals('App\Models\Product', $resolver->resolve('ProductModel'));
    }

    public function testResolveArrayTypeWithUseStatements(): void
    {
        $code = '<?php
        namespace App\Repositories;

        use App\Models\User;

        /**
         * @return User[]
         */
        function findAll(): array {
            return [];
        }';

        $file = $this->createTestFile('UserRepository.php', $code);

        $map = $this->cache->getUseStatements($file);
        $resolver = new FqcnResolver($map);

        $this->assertEquals('App\Models\User', $resolver->resolve('User'));
    }

    public function testResolveGenericArrayTypeWithUseStatements(): void
    {
        $code = '<?php
        namespace App\Services;

        use App\Models\User;

        /**
         * @return array<string, User>
         */
        function getUserMap(): array {
            return [];
        }';

        $file = $this->createTestFile('UserService.php', $code);

        $map = $this->cache->getUseStatements($file);
        $resolver = new FqcnResolver($map);

        $this->assertEquals('App\Models\User', $resolver->resolve('User'));
    }

    public function testCacheHitsOnSecondAccess(): void
    {
        $code = '<?php
        namespace App;
        use App\Models\User;
        class Test {}';

        $file = $this->createTestFile('CachedTest.php', $code);

        // First access - parse file
        $map1 = $this->cache->getUseStatements($file);

        // Second access - should hit memory cache
        $map2 = $this->cache->getUseStatements($file);

        // Should be same instance
        $this->assertSame($map1, $map2);
    }

    public function testResolvesGroupedUseStatements(): void
    {
        $code = '<?php
        namespace App;
        use App\Models\{User, Product, Order as OrderModel};

        class Shop {
            public function getUser(User $user) {}
            public function getProduct(Product $product) {}
            public function getOrder(OrderModel $order) {}
        }';

        $file = $this->createTestFile('Shop.php', $code);

        $map = $this->cache->getUseStatements($file);
        $resolver = new FqcnResolver($map);

        $this->assertEquals('App\Models\User', $resolver->resolve('User'));
        $this->assertEquals('App\Models\Product', $resolver->resolve('Product'));
        $this->assertEquals('App\Models\Order', $resolver->resolve('OrderModel'));
    }

    public function testHandlesNonExistentFile(): void
    {
        $map = $this->cache->getUseStatements('/non/existent/file.php');

        $this->assertEquals('', $map->getNamespace());
        $this->assertEmpty($map->getClassAliases());
    }

    public function testHandlesInvalidPhpFile(): void
    {
        $invalidCode = '<?php
        class Broken {
            // Missing closing brace
        ';

        $file = $this->createTestFile('Broken.php', $invalidCode);

        $map = $this->cache->getUseStatements($file);

        // Should return empty map, not throw exception
        $this->assertIsObject($map);
    }

    public function testClearMemoryCache(): void
    {
        $code = '<?php
        namespace App;
        use App\Models\User;
        class Test {}';

        $file = $this->createTestFile('CacheClearTest.php', $code);

        // First access
        $map1 = $this->cache->getUseStatements($file);

        // Clear cache
        $this->cache->clearMemoryCache();

        // Second access - should parse again (different instance)
        $map2 = $this->cache->getUseStatements($file);

        // Should be different instances
        $this->assertNotSame($map1, $map2);
    }

    public function testResolvesMixedImports(): void
    {
        $code = '<?php
        namespace App\Services;

        use App\Models\User;
        use App\Models\Product as ProductModel;
        use App\Repositories\UserRepository;
        use function App\Helpers\array_get;
        use const App\Config\DEBUG;

        class UserService {
            public function get(User $user, ProductModel $product) {}
        }';

        $file = $this->createTestFile('MixedImportTest.php', $code);

        $map = $this->cache->getUseStatements($file);
        $resolver = new FqcnResolver($map);

        $this->assertEquals('App\Models\User', $resolver->resolve('User'));
        $this->assertEquals('App\Models\Product', $resolver->resolve('ProductModel'));
        $this->assertEquals('App\Repositories\UserRepository', $resolver->resolve('UserRepository'));
    }

    private function createTestFile(string $name, string $content): string
    {
        $path = $this->tempDir.'/'.$name;
        file_put_contents($path, $content);

        return $path;
    }
}
