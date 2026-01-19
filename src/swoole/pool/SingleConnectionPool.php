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

use kuiper\logger\Logger;
use kuiper\swoole\concurrency\ConcurrencyFactory;
use kuiper\swoole\exception\ConnectionException;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;

class SingleConnectionPool implements PoolInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    protected const TAG = '['.__CLASS__.'] ';

    /**
     * @var callable
     */
    private $connectionFactory;

    private ?ConnectionInterface $connection = null;

    private ?\kuiper\swoole\concurrency\CounterInterface $connectionIdCounter = null;

    private ?\kuiper\swoole\concurrency\LockInterface $lock = null;

    /**
     * SingleConnectionPool constructor.
     */
    public function __construct(
        private readonly string $poolName,
        callable $connectionFactory,
        private readonly PoolConfig $poolConfig,
    ) {
        $this->connectionIdCounter = ConcurrencyFactory::createCounter(0);
        $this->lock = ConcurrencyFactory::createLock();
        $this->connectionFactory = $connectionFactory;
        $this->setLogger(Logger::nullLogger());
    }

    /**
     * {@inheritdoc}
     */
    public function take(): mixed
    {
        // First check: if connection exists and is not aged, return it
        if (isset($this->connection)) {
            if ($this->poolConfig->getAgedTimeout() > 0
                && $this->connection->getCreatedAt() + $this->poolConfig->getAgedTimeout() < time()) {
                $this->connection->close();
                unset($this->connection);
            } else {
                return $this->connection->getResource();
            }
        }

        // Use mutex lock to protect connection creation in coroutine environment
        $this->lock->lock();

        try {
            // Double-check: another coroutine might have created the connection
            if (isset($this->connection)) {
                if ($this->poolConfig->getAgedTimeout() > 0
                    && $this->connection->getCreatedAt() + $this->poolConfig->getAgedTimeout() < time()) {
                    $this->connection->close();
                    unset($this->connection);
                } else {
                    return $this->connection->getResource();
                }
            }

            // Check if pool is closed before creating connection
            if (!isset($this->connectionFactory)) {
                throw new ConnectionException("Connection pool '{$this->poolName}' is closed");
            }

            $this->logger->info(static::TAG."create $this->poolName connection");
            $conn = null;
            // Use atomic operation for thread-safe ID generation
            $id = $this->connectionIdCounter->add(1);
            $factory = $this->connectionFactory;
            $ret = \call_user_func_array($factory, [$id, &$conn]);
            if (null === $conn) {
                $conn = $ret;
            }

            if (null === $conn) {
                throw new ConnectionException("Connection factory returned null for pool '{$this->poolName}'");
            }

            $this->connection = new Connection($id, $conn);

            return $this->connection->getResource();
        } catch (\Exception $e) {
            throw ConnectionException::factoryFailed($this->poolName, 0, $e);
        } finally {
            $this->lock->unlock();
        }
    }

    public function release(mixed $connection): void
    {
    }

    public function getName(): string
    {
        return $this->poolName;
    }

    public function getConnections(): array
    {
        if (!isset($this->connection)) {
            return [];
        }

        return [$this->connection->getResource()];
    }

    public function close(): void
    {
        if (isset($this->connection)) {
            $this->connection->close();
        }
        unset($this->connectionFactory, $this->connection);
    }
}
