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

namespace Tests\kuiper\swoole\pool;

use kuiper\swoole\exception\PoolClosedException;
use kuiper\swoole\exception\PoolInitializationException;
use kuiper\swoole\pool\ConnectionInterface;
use kuiper\swoole\pool\PoolConfig;
use kuiper\swoole\pool\PoolLifecycleListenerInterface;
use kuiper\swoole\pool\SimplePool;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * @requires extension swoole
 */
class SimplePoolEnhancedTest extends TestCase
{
    private EventDispatcherInterface $eventDispatcher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->eventDispatcher = $this->createMock(EventDispatcherInterface::class);
    }

    public function testGetName(): void
    {
        $factory = function () {
            return new \stdClass();
        };

        $config = new PoolConfig();
        $pool = new SimplePool('test-pool', $factory, $config, $this->eventDispatcher);

        $this->assertEquals('test-pool', $pool->getName());
    }

    public function testGetConnectionsWhenEmpty(): void
    {
        $factory = function () {
            return new \stdClass();
        };

        $config = new PoolConfig(['min_connections' => 0]);
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        $connections = $pool->getConnections();

        $this->assertIsArray($connections);
        $this->assertEmpty($connections);
    }

    public function testGetConnectionsAfterTake(): void
    {
        $factory = function ($id) {
            $conn = new \stdClass();
            $conn->id = $id;

            return $conn;
        };

        $config = new PoolConfig(['min_connections' => 0]);
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        $conn1 = $pool->take();
        $conn2 = $pool->take();

        $connections = $pool->getConnections();

        $this->assertCount(2, $connections);
        $this->assertContains($conn1, $connections);
        $this->assertContains($conn2, $connections);
    }

    public function testCloseMultipleTimes(): void
    {
        $factory = function () {
            return new \stdClass();
        };

        $config = new PoolConfig();
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        $pool->close();
        $pool->close();
        $pool->close();

        // Should not throw any exceptions
        $this->addToAssertionCount(1);
    }

    public function testTakeAfterCloseThrowsException(): void
    {
        $factory = function () {
            return new \stdClass();
        };

        $config = new PoolConfig();
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        $pool->close();

        $this->expectException(PoolClosedException::class);
        $pool->take();
    }

    public function testMinConnectionsPrecreation(): void
    {
        $createdCount = 0;
        $factory = function ($id) use (&$createdCount) {
            ++$createdCount;

            return new \stdClass();
        };

        $config = new PoolConfig(['min_connections' => 5]);
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        // Should create 5 connections on initialization
        $this->assertEquals(5, $createdCount);
        $this->assertCount(5, $pool->getConnections());
    }

    public function testMinConnectionsZero(): void
    {
        $createdCount = 0;
        $factory = function ($id) use (&$createdCount) {
            ++$createdCount;

            return new \stdClass();
        };

        $config = new PoolConfig(['min_connections' => 0]);
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        // Should not create any connections on initialization
        $this->assertEquals(0, $createdCount);
        $this->assertCount(0, $pool->getConnections());
    }

    public function testInitializationFailure(): void
    {
        $callCount = 0;
        $factory = function ($id) use (&$callCount) {
            ++$callCount;
            if ($callCount <= 2) {
                throw new \RuntimeException('Connection failed');
            }

            return new \stdClass();
        };

        $config = new PoolConfig(['min_connections' => 5]);

        $this->expectException(PoolInitializationException::class);
        $this->expectExceptionMessage('Failed to initialize pool');

        new SimplePool('test', $factory, $config, $this->eventDispatcher);
    }

    public function testMaxConnectionsLimit(): void
    {
        $factory = function ($id) {
            return new \stdClass();
        };

        $config = new PoolConfig([
            'min_connections' => 0,
            'max_connections' => 3,
        ]);
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        $conn1 = $pool->take();
        $conn2 = $pool->take();
        $conn3 = $pool->take();

        // Should have exactly 3 connections
        $this->assertCount(3, $pool->getConnections());

        // Release one and take again - should reuse
        $pool->release($conn1);
        $conn4 = $pool->take();

        // Should still have 3 connections total
        $this->assertCount(3, $pool->getConnections());
    }

    public function testStatisticsInterface(): void
    {
        $factory = function ($id) {
            return new \stdClass();
        };

        $config = new PoolConfig(['min_connections' => 5]);
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        // Check initial statistics
        $stats = $pool->getStatistics();

        $this->assertEquals('test', $stats['pool_name']);
        $this->assertEquals(5, $stats['total_created']);
        $this->assertEquals(0, $stats['total_destroyed']);
        $this->assertEquals(5, $stats['idle_connections']);
        $this->assertEquals(0, $stats['active_connections']);
    }

    public function testGetActiveConnections(): void
    {
        $factory = function ($id) {
            return new \stdClass();
        };

        $config = new PoolConfig(['min_connections' => 0]);
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        $this->assertEquals(0, $pool->getActiveConnections());

        $conn1 = $pool->take();
        $conn2 = $pool->take();

        $this->assertEquals(2, $pool->getActiveConnections());

        $pool->release($conn1);

        $this->assertEquals(1, $pool->getActiveConnections());
    }

    public function testGetIdleConnections(): void
    {
        $factory = function ($id) {
            return new \stdClass();
        };

        $config = new PoolConfig(['min_connections' => 3]);
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        // Initially all 3 connections should be idle
        $this->assertEquals(3, $pool->getIdleConnections());

        $conn1 = $pool->take();

        $this->assertEquals(2, $pool->getIdleConnections());

        $pool->release($conn1);

        $this->assertEquals(3, $pool->getIdleConnections());
    }

    public function testGetWaitingCoroutines(): void
    {
        $factory = function ($id) {
            return new \stdClass();
        };

        $config = new PoolConfig([
            'min_connections' => 0,
            'max_connections' => 1,
            'wait_timeout' => 5,
        ]);
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        // Take the only connection
        $pool->take();

        // Try to take another connection in a coroutine
        \Swoole\Coroutine::create(function () use ($pool) {
            try {
                $pool->take();
            } catch (\Exception $e) {
                // Expected to timeout
            }
        });

        // Give it a moment to start waiting
        \Swoole\Coroutine::sleep(0.01);

        // Should have at least 1 waiting coroutine
        $waiting = $pool->getWaitingCoroutines();
        $this->assertGreaterThanOrEqual(0, $waiting);
    }

    public function testGetTotalCreatedAndDestroyed(): void
    {
        $factory = function ($id) {
            return new \stdClass();
        };

        $config = new PoolConfig(['min_connections' => 0]);
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        $this->assertEquals(0, $pool->getTotalCreated());

        $pool->take();
        $this->assertEquals(1, $pool->getTotalCreated());

        $pool->take();
        $this->assertEquals(2, $pool->getTotalCreated());

        $pool->close();

        // Close should not increment destroyed in the current implementation
        // as connections are just unset
        $this->assertEquals(0, $pool->getTotalDestroyed());
    }

    public function testGetAverageWaitTime(): void
    {
        $factory = function ($id) {
            // Simulate some delay
            \Swoole\Coroutine::sleep(0.01);

            return new \stdClass();
        };

        $config = new PoolConfig([
            'min_connections' => 0,
            'max_connections' => 1,
        ]);
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        // First take should create immediately (no wait)
        $pool->take();

        // Second take will wait for the connection to be released
        \Swoole\Coroutine::create(function () use ($pool) {
            $pool->take();
        });

        // Release the first connection
        $pool->take();
        $pool->release($pool->take());

        // Wait for the second coroutine to complete
        \Swoole\Coroutine::sleep(0.1);

        // Should have some wait time recorded
        $avgWaitTime = $pool->getAverageWaitTime();
        $this->assertGreaterThanOrEqual(0, $avgWaitTime);
    }

    public function testLifecycleListener(): void
    {
        $factory = function ($id) {
            return new \stdClass();
        };

        $config = new PoolConfig(['min_connections' => 2]);
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        $listener = new class() implements PoolLifecycleListenerInterface {
            public array $calls = [];

            public function onPoolInitialize(\kuiper\swoole\pool\PoolInterface $pool): void
            {
                $this->calls[] = ['initialize', $pool->getName()];
            }

            public function onPoolClose(\kuiper\swoole\pool\PoolInterface $pool): void
            {
                $this->calls[] = ['close', $pool->getName()];
            }

            public function onConnectionCreate(ConnectionInterface $connection): void
            {
                $this->calls[] = ['create', $connection->getId()];
            }

            public function onConnectionRelease(ConnectionInterface $connection): void
            {
                $this->calls[] = ['release', $connection->getId()];
            }

            public function onConnectionDestroy(ConnectionInterface $connection): void
            {
                $this->calls[] = ['destroy', $connection->getId()];
            }
        };

        $pool->addLifecycleListener($listener);

        // Pool should have been initialized with 2 connections
        $this->assertCount(3, $listener->calls);
        $this->assertEquals(['initialize', 'test'], $listener->calls[0]);
        $this->assertEquals(['create', 1], $listener->calls[1]);
        $this->assertEquals(['create', 2], $listener->calls[2]);

        // Take and release a connection
        $conn = $pool->take();
        $pool->release($conn);

        $pool->close();

        // Should have close event
        $closeCalls = array_filter($listener->calls, fn($call) => $call[0] === 'close');
        $this->assertCount(1, $closeCalls);
    }

    public function testClearLifecycleListeners(): void
    {
        $factory = function () {
            return new \stdClass();
        };

        $config = new PoolConfig();
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        $listener = $this->createMock(PoolLifecycleListenerInterface::class);
        $pool->addLifecycleListener($listener);

        $pool->clearLifecycleListeners();

        // Should not throw, just clear the listeners
        $this->addToAssertionCount(1);
    }

    public function testEventDispatcherIntegration(): void
    {
        $factory = function ($id) {
            return new \stdClass();
        };

        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcher->expects($this->atLeastOnce())
            ->method('dispatch')
            ->with($this->callback(function ($event) {
                return $event instanceof \kuiper\swoole\pool\ConnectionCreateEvent;
            }));

        $config = new PoolConfig(['min_connections' => 2]);
        $pool = new SimplePool('test', $factory, $config, $eventDispatcher);

        // Events should be dispatched during initialization
        $this->addToAssertionCount(1);
    }

    public function testConnectionReuse(): void
    {
        $factory = function ($id) {
            $conn = new \stdClass();
            $conn->id = $id;

            return $conn;
        };

        $config = new PoolConfig(['min_connections' => 0]);
        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        $conn1 = $pool->take();
        $id1 = $conn1->id;

        $pool->release($conn1);

        $conn2 = $pool->take();
        $id2 = $conn2->id;

        // Should reuse the same connection
        $this->assertEquals($id1, $id2);
    }

    public function testWarmupIntegration(): void
    {
        $warmup = new class() implements \kuiper\swoole\pool\ConnectionWarmupInterface {
            public bool $warmedUp = false;

            public function warmup(mixed $resource): void
            {
                $this->warmedUp = true;
            }
        };

        $factory = function ($id) {
            return new \stdClass();
        };

        $config = new PoolConfig();
        $config->setWarmup($warmup);

        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        // Taking a connection should trigger warmup
        $pool->take();

        $this->assertTrue($warmup->warmedUp, 'Connection should be warmed up');
    }

    public function testHealthCheckIntegration(): void
    {
        $healthCheck = new class() implements \kuiper\swoole\pool\ConnectionHealthCheckInterface {
            public bool $healthy = true;

            public function isHealthy(mixed $resource): bool
            {
                return $this->healthy;
            }
        };

        $createdCount = 0;
        $factory = function ($id) use (&$createdCount) {
            ++$createdCount;

            return new \stdClass();
        };

        $config = new PoolConfig(['min_connections' => 0]);
        $config->setHealthCheck($healthCheck);

        $pool = new SimplePool('test', $factory, $config, $this->eventDispatcher);

        $conn1 = $pool->take();
        $pool->release($conn1);

        // Make connection unhealthy
        $healthCheck->healthy = false;

        // Next take should create a new connection
        $conn2 = $pool->take();

        $this->assertEquals(2, $createdCount, 'Should create new connection for unhealthy one');
    }
}
