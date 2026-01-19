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

namespace kuiper\swoole\pool;

use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\StoppableEventInterface;

class ConnectionReleaseEventTest extends TestCase
{
    public function testExtendsConnectionCreateEvent(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $event = new ConnectionReleaseEvent('test-pool', $connection);

        $this->assertInstanceOf(ConnectionCreateEvent::class, $event);
    }

    public function testConstructorAndGetters(): void
    {
        $poolName = 'test-pool';
        $connection = $this->createMock(ConnectionInterface::class);

        $event = new ConnectionReleaseEvent($poolName, $connection);

        $this->assertEquals($poolName, $event->getPoolName());
        $this->assertSame($connection, $event->getConnection());
    }

    public function testImplementsStoppableEventInterface(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $event = new ConnectionReleaseEvent('test', $connection);

        $this->assertInstanceOf(StoppableEventInterface::class, $event);
    }

    public function testIsPropagationStoppedReturnsFalseByDefault(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $event = new ConnectionReleaseEvent('test', $connection);

        $this->assertFalse($event->isPropagationStopped());
    }

    public function testStopPropagation(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $event = new ConnectionReleaseEvent('test', $connection);

        $this->assertFalse($event->isPropagationStopped());

        $event->stopPropagation();

        $this->assertTrue($event->isPropagationStopped());
    }

    public function testCanBeUsedInterchangeablyWithConnectionCreateEvent(): void
    {
        $poolName = 'db';
        $connection = $this->createMock(ConnectionInterface::class);

        $createEvent = new ConnectionCreateEvent($poolName, $connection);
        $releaseEvent = new ConnectionReleaseEvent($poolName, $connection);

        $this->assertEquals($createEvent->getPoolName(), $releaseEvent->getPoolName());
        $this->assertEquals($createEvent->getConnection(), $releaseEvent->getConnection());
    }

    public function testMultipleReleaseEventInstances(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);

        $releaseEvent1 = new ConnectionReleaseEvent('pool1', $connection);
        $releaseEvent2 = new ConnectionReleaseEvent('pool2', $connection);

        $this->assertEquals('pool1', $releaseEvent1->getPoolName());
        $this->assertEquals('pool2', $releaseEvent2->getPoolName());
    }

    public function testInheritsStoppableEventTrait(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $event = new ConnectionReleaseEvent('test', $connection);

        // Test that the trait methods are available
        $this->assertFalse($event->isPropagationStopped());

        $event->stopPropagation();

        $this->assertTrue($event->isPropagationStopped());
    }

    public function testEventTypeDifferentiation(): void
    {
        $poolName = 'test-pool';
        $connection = $this->createMock(ConnectionInterface::class);

        $createEvent = new ConnectionCreateEvent($poolName, $connection);
        $releaseEvent = new ConnectionReleaseEvent($poolName, $connection);

        // Both should have the same data
        $this->assertEquals($createEvent->getPoolName(), $releaseEvent->getPoolName());
        $this->assertSame($createEvent->getConnection(), $releaseEvent->getConnection());

        // But different types
        $this->assertInstanceOf(ConnectionCreateEvent::class, $createEvent);
        $this->assertInstanceOf(ConnectionReleaseEvent::class, $releaseEvent);
        $this->assertNotInstanceOf(ConnectionReleaseEvent::class, $createEvent);
    }

    public function testWithRealConnectionObject(): void
    {
        // Create a real connection object for testing
        $connection = new class(1, (object) ['data' => 'test']) implements ConnectionInterface {
            private int $id;
            private mixed $resource;
            private readonly float $createdAt;

            public function __construct(int $id, mixed $resource)
            {
                $this->id = $id;
                $this->resource = $resource;
                $this->createdAt = microtime(true);
            }

            public function getId(): int
            {
                return $this->id;
            }

            public function getResource(): mixed
            {
                return $this->resource;
            }

            public function getCreatedAt(): float
            {
                return $this->createdAt;
            }

            public function getPoolName(): string
            {
                return 'test';
            }

            public function close(): void
            {
                // Close connection
            }
        };

        $event = new ConnectionReleaseEvent('db-pool', $connection);

        $this->assertEquals('db-pool', $event->getPoolName());
        $this->assertSame($connection, $event->getConnection());
        $this->assertEquals(1, $event->getConnection()->getId());
    }
}
