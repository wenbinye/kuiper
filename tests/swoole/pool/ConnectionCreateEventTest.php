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

use kuiper\swoole\pool\ConnectionCreateEvent;
use kuiper\swoole\pool\ConnectionInterface;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\StoppableEventInterface;

class ConnectionCreateEventTest extends TestCase
{
    public function testConstructorAndGetters(): void
    {
        $poolName = 'test-pool';
        $connection = $this->createMock(ConnectionInterface::class);

        $event = new ConnectionCreateEvent($poolName, $connection);

        $this->assertEquals($poolName, $event->getPoolName());
        $this->assertSame($connection, $event->getConnection());
    }

    public function testImplementsStoppableEventInterface(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $event = new ConnectionCreateEvent('test', $connection);

        $this->assertInstanceOf(StoppableEventInterface::class, $event);
    }

    public function testIsPropagationStoppedReturnsFalseByDefault(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $event = new ConnectionCreateEvent('test', $connection);

        $this->assertFalse($event->isPropagationStopped());
    }

    public function testStopPropagation(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $event = new ConnectionCreateEvent('test', $connection);

        $this->assertFalse($event->isPropagationStopped());

        $event->stopPropagation();

        $this->assertTrue($event->isPropagationStopped());
    }

    public function testGetPoolName(): void
    {
        $poolNames = ['db', 'cache', 'rpc', 'redis'];

        foreach ($poolNames as $poolName) {
            $connection = $this->createMock(ConnectionInterface::class);
            $event = new ConnectionCreateEvent($poolName, $connection);

            $this->assertEquals($poolName, $event->getPoolName());
        }
    }

    public function testGetConnection(): void
    {
        $connection1 = $this->createMock(ConnectionInterface::class);
        $connection2 = $this->createMock(ConnectionInterface::class);

        $event1 = new ConnectionCreateEvent('pool1', $connection1);
        $event2 = new ConnectionCreateEvent('pool2', $connection2);

        $this->assertSame($connection1, $event1->getConnection());
        $this->assertSame($connection2, $event2->getConnection());
    }

    public function testWithDifferentConnectionImplementations(): void
    {
        // Test with a mock connection that has additional methods
        $mockConnection = $this->createMock(ConnectionInterface::class);
        $mockConnection->method('getId')->willReturn(123);

        $event = new ConnectionCreateEvent('test-pool', $mockConnection);

        $this->assertSame($mockConnection, $event->getConnection());
        $this->assertEquals('test-pool', $event->getPoolName());
    }

    public function testMultipleEventInstancesAreIndependent(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);

        $event1 = new ConnectionCreateEvent('pool1', $connection);
        $event2 = new ConnectionCreateEvent('pool2', $connection);

        $this->assertEquals('pool1', $event1->getPoolName());
        $this->assertEquals('pool2', $event2->getPoolName());

        $event1->stopPropagation();

        $this->assertTrue($event1->isPropagationStopped());
        $this->assertFalse($event2->isPropagationStopped());
    }

    public function testEventWithEmptyPoolName(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $event = new ConnectionCreateEvent('', $connection);

        $this->assertEquals('', $event->getPoolName());
        $this->assertSame($connection, $event->getConnection());
    }

    public function testEventWithSpecialCharactersInPoolName(): void
    {
        $specialPoolNames = [
            'pool-with-dash',
            'pool_with_underscore',
            'pool.with.dot',
            'pool/with/slash',
            'pool:with:colon',
        ];

        $connection = $this->createMock(ConnectionInterface::class);

        foreach ($specialPoolNames as $poolName) {
            $event = new ConnectionCreateEvent($poolName, $connection);

            $this->assertEquals($poolName, $event->getPoolName());
        }
    }
}
