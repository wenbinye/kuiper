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
use kuiper\swoole\coroutine\Channel;
use kuiper\swoole\coroutine\ChannelInterface;
use kuiper\swoole\coroutine\Coroutine;
use kuiper\swoole\coroutine\SplQueueChannel;
use kuiper\swoole\exception\ConnectionException;
use kuiper\swoole\exception\PoolClosedException;
use kuiper\swoole\exception\PoolInitializationException;
use kuiper\swoole\exception\PoolTimeoutException;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;

class SimplePool implements PoolInterface, PoolStatisticsInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    protected const TAG = '['.__CLASS__.'] ';

    /**
     * @var callable|null
     */
    private $connectionFactory;

    private readonly ChannelInterface $channel;

    /**
     * @var ConnectionInterface[]
     */
    private array $connections = [];

    /**
     * @var ConnectionInterface[][]
     */
    private array $coroutineConnections = [];

    private int $nextConnectionId = 0;

    private int $totalCreated = 0;

    private int $totalDestroyed = 0;

    private float $totalWaitTime = 0.0;

    private int $waitCount = 0;

    /**
     * @var PoolLifecycleListenerInterface[]
     */
    private array $lifecycleListeners = [];

    /**
     * Pool constructor.
     */
    public function __construct(
        private readonly string $poolName,
        callable $connectionFactory,
        private readonly PoolConfig $poolConfig,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
        $this->connectionFactory = $connectionFactory;
        // Use SplQueueChannel for non-coroutine environment, Channel for coroutine environment
        if (Coroutine::isEnabled()) {
            $this->channel = new Channel($this->poolConfig->getMaxConnections());
        } else {
            $this->channel = new SplQueueChannel();
        }
        $this->setLogger(Logger::nullLogger());

        // Pre-create minimum connections
        $this->initializeConnections();
    }

    public function close(): void
    {
        $connectionCount = count($this->connections);

        // Close all active connections
        foreach ($this->connections as $connection) {
            try {
                $connection->close();
            } catch (\Exception $e) {
                $this->logger->warning(self::TAG.sprintf('Failed to close connection: %s', $e->getMessage()), [
                    'pool' => $this->poolName,
                    'connection_id' => $connection->getId(),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->connections = [];
        unset($this->connectionFactory);

        $this->logger->info(self::TAG.sprintf('Pool closed, released %d connections', $connectionCount));

        // Notify lifecycle listeners
        $this->notifyPoolClose();
    }

    /**
     * {@inheritDoc}
     */
    public function take(): mixed
    {
        if (!isset($this->connectionFactory)) {
            throw new PoolClosedException();
        }

        // Check for potential connection leak
        $totalConnections = count($this->connections);
        if ($totalConnections > $this->poolConfig->getMaxConnections() * 1.5) {
            $this->logger->warning(self::TAG.'Potential connection leak detected', [
                'pool' => $this->poolName,
                'current_connections' => $totalConnections,
                'max_connections' => $this->poolConfig->getMaxConnections(),
                'active_connections' => $this->getActiveConnections(),
                'idle_connections' => $this->getIdleConnections(),
            ]);
        }

        $num = $this->channel->size();

        if (0 === $num && count($this->connections) < $this->poolConfig->getMaxConnections()) {
            return $this->deferReleaseConnection($this->createConnection());
        }

        $startTime = microtime(true);

        /** @var ConnectionInterface|false $connection */
        $connection = $this->channel->pop($this->poolConfig->getWaitTimeout());

        $waitTime = microtime(true) - $startTime;
        $this->totalWaitTime += $waitTime;
        ++$this->waitCount;

        if (false === $connection) {
            $this->logger->warning(self::TAG.'Connection pool timeout', [
                'pool' => $this->poolName,
                'max_connections' => $this->poolConfig->getMaxConnections(),
                'active_connections' => $this->getActiveConnections(),
                'idle_connections' => $this->getIdleConnections(),
                'waiting_coroutines' => $this->getWaitingCoroutines(),
                'wait_timeout' => $this->poolConfig->getWaitTimeout(),
                'average_wait_time' => $this->getAverageWaitTime(),
            ]);

            throw new PoolTimeoutException($this, $this->poolConfig->getWaitTimeout());
        }

        // Check if connection is aged
        if ($this->poolConfig->getAgedTimeout() > 0
            && $connection->getCreatedAt() + $this->poolConfig->getAgedTimeout() < time()) {
            $connection->close();
            $connection = $this->createConnection($connection->getId());
        }

        // Perform health check if configured
        $healthCheck = $this->poolConfig->getHealthCheck();
        if (null !== $healthCheck) {
            if (!$healthCheck->isHealthy($connection->getResource())) {
                $this->logger->info(self::TAG.sprintf(
                    'Unhealthy connection detected, creating new one %s#%d',
                    $this->poolName,
                    $connection->getId()
                ));

                $connection->close();
                $connection = $this->createConnection();
            }
        }

        return $this->deferReleaseConnection($connection);
    }

    /**
     * {@inheritDoc}
     */
    public function release(mixed $connection): void
    {
        $coroutineId = $this->getCoroutineId();
        if (isset($this->coroutineConnections[$coroutineId])) {
            foreach ($this->coroutineConnections[$coroutineId] as $i => $conn) {
                if ($conn->getResource() === $connection) {
                    unset($this->coroutineConnections[$coroutineId][$i]);
                    $this->channel->push($conn);

                    return;
                }
            }
        }
    }

    public function getConnections(): array
    {
        $list = [];
        foreach ($this->connections as $conn) {
            $list[] = $conn->getResource();
        }

        return $list;
    }

    private function deferReleaseConnection(ConnectionInterface $connection): mixed
    {
        $coroutineId = $this->getCoroutineId();
        if (!isset($this->coroutineConnections[$coroutineId])) {
            Coroutine::defer(function () use ($coroutineId): void {
                if (!empty($this->coroutineConnections[$coroutineId])) {
                    foreach ($this->coroutineConnections[$coroutineId] as $conn) {
                        $this->channel->push($conn);
                    }
                }
                unset($this->coroutineConnections[$coroutineId]);
            });
        }
        $this->coroutineConnections[$coroutineId][] = $connection;

        return $connection->getResource();
    }

    /**
     * {@inheritDoc}
     */
    public function getName(): string
    {
        return $this->poolName;
    }

    private function createConnection(?int $id = null): Connection
    {
        // 1. Use atomic counter for unique ID generation
        if (!isset($id)) {
            $id = $this->getNextConnectionId();
        }

        $resource = null;
        try {
            $this->logger->debug(self::TAG.sprintf('Creating connection %s#%d', $this->poolName, $id));

            $ret = call_user_func_array($this->connectionFactory, [$id, &$resource]);
            if (!isset($resource)) {
                $resource = $ret;
            }

            // 2. Validate resource有效性
            if (!isset($resource)) {
                throw new \RuntimeException('Connection factory returned null resource');
            }

            $connection = new Connection($id, $resource);
            $this->connections[$id] = $connection;
            $this->eventDispatcher->dispatch(new ConnectionCreateEvent($this->poolName, $connection));

            ++$this->totalCreated;

            $this->logger->info(self::TAG.sprintf(
                'Connection created %s#%d, total: %d',
                $this->poolName,
                $id,
                count($this->connections)
            ));

            // Perform warmup if configured
            $warmup = $this->poolConfig->getWarmup();
            if (null !== $warmup) {
                try {
                    $warmup->warmup($connection->getResource());

                    $this->logger->debug(self::TAG.sprintf(
                        'Connection warmed up %s#%d',
                        $this->poolName,
                        $id
                    ));
                } catch (\Exception $e) {
                    $this->logger->warning(self::TAG.sprintf(
                        'Failed to warm up connection %s#%d: %s',
                        $this->poolName,
                        $id,
                        $e->getMessage()
                    ), [
                        'pool' => $this->poolName,
                        'connection_id' => $id,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);

                    // Warmup failure is not critical, log and continue
                }
            }

            // Notify lifecycle listeners
            $this->notifyConnectionCreate($connection);

            return $connection;
        } catch (\Exception $e) {
            // 3. Cleanup failed resource
            if (isset($resource) && is_object($resource)) {
                try {
                    if (method_exists($resource, 'close')) {
                        $resource->close();
                    }
                } catch (\Exception $cleanupError) {
                    $this->logger->warning(self::TAG.sprintf(
                        'Failed to cleanup resource after creation failure: %s',
                        $cleanupError->getMessage()
                    ), [
                        'pool' => $this->poolName,
                        'connection_id' => $id,
                        'error' => $cleanupError->getMessage(),
                    ]);
                }
            }

            // 4. Throw with context
            throw ConnectionException::factoryFailed($this->poolName, $id, $e);
        }
    }

    private function getNextConnectionId(): int
    {
        return ++$this->nextConnectionId;
    }

    /**
     * Initialize the pool with minimum connections.
     * This method is called in the constructor to pre-create connections.
     */
    private function initializeConnections(): void
    {
        $min = $this->poolConfig->getMinConnections();

        if ($min <= 0) {
            return;
        }

        $this->logger->info(self::TAG.sprintf(
            'Initializing pool %s with %d connections',
            $this->poolName,
            $min
        ));

        for ($i = 0; $i < $min; ++$i) {
            try {
                $connection = $this->createConnection();
                $this->channel->push($connection);

                $this->logger->debug(self::TAG.sprintf(
                    'Pre-created connection %s#%d',
                    $this->poolName,
                    $connection->getId()
                ));
            } catch (\Exception $e) {
                $this->logger->error(self::TAG.sprintf(
                    'Failed to pre-create connection %s#%d: %s',
                    $this->poolName,
                    $i,
                    $e->getMessage()
                ), [
                    'pool' => $this->poolName,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);

                // Re-throw to prevent pool initialization with insufficient connections
                throw new PoolInitializationException(sprintf('Failed to initialize pool "%s": %s', $this->poolName, $e->getMessage()), previous: $e);
            }
        }

        $this->logger->info(self::TAG.sprintf(
            'Pool %s initialized with %d connections',
            $this->poolName,
            $min
        ));

        // Notify lifecycle listeners
        $this->notifyPoolInitialize();
    }

    private function cleanupConnection(ConnectionInterface $connection): void
    {
        $id = $connection->getId();
        unset($this->connections[$id]);

        ++$this->totalDestroyed;

        $this->logger->debug(self::TAG.'Connection cleaned up', [
            'pool' => $this->poolName,
            'connection_id' => $id,
            'active_connections' => count($this->connections),
        ]);

        // Notify lifecycle listeners
        $this->notifyConnectionDestroy($connection);
    }

    private function getCoroutineId(): int
    {
        return Coroutine::isEnabled() ? Coroutine::getCoroutineId() : (int) getmypid();
    }

    /**
     * {@inheritdoc}
     */
    public function getActiveConnections(): int
    {
        // Count connections taken but not yet returned to channel
        $active = 0;
        foreach ($this->coroutineConnections as $connections) {
            $active += count($connections);
        }

        return $active;
    }

    /**
     * {@inheritdoc}
     */
    public function getIdleConnections(): int
    {
        return $this->channel->size();
    }

    /**
     * {@inheritdoc}
     */
    public function getWaitingCoroutines(): int
    {
        // Only Swoole Channel has stats() method
        if ($this->channel instanceof Channel) {
            $stats = $this->channel->stats();

            return $stats['consumer_num'] ?? 0;
        }

        // For SplQueueChannel, return 0 as there's no waiting mechanism
        return 0;
    }

    /**
     * {@inheritdoc}
     */
    public function getTotalCreated(): int
    {
        return $this->totalCreated;
    }

    /**
     * {@inheritdoc}
     */
    public function getTotalDestroyed(): int
    {
        return $this->totalDestroyed;
    }

    /**
     * {@inheritdoc}
     */
    public function getAverageWaitTime(): float
    {
        return $this->waitCount > 0
            ? $this->totalWaitTime / $this->waitCount
            : 0.0;
    }

    /**
     * {@inheritdoc}
     */
    public function getStatistics(): array
    {
        return [
            'pool_name' => $this->poolName,
            'active_connections' => $this->getActiveConnections(),
            'idle_connections' => $this->getIdleConnections(),
            'waiting_coroutines' => $this->getWaitingCoroutines(),
            'total_connections' => count($this->connections),
            'total_created' => $this->totalCreated,
            'total_destroyed' => $this->totalDestroyed,
            'average_wait_time' => $this->getAverageWaitTime(),
            'wait_count' => $this->waitCount,
            'max_connections' => $this->poolConfig->getMaxConnections(),
            'min_connections' => $this->poolConfig->getMinConnections(),
        ];
    }

    /**
     * Adds a lifecycle listener to the pool.
     */
    public function addLifecycleListener(PoolLifecycleListenerInterface $listener): void
    {
        $this->lifecycleListeners[] = $listener;
    }

    /**
     * Removes all lifecycle listeners from the pool.
     */
    public function clearLifecycleListeners(): void
    {
        $this->lifecycleListeners = [];
    }

    /**
     * Notifies listeners that the pool has been initialized.
     */
    private function notifyPoolInitialize(): void
    {
        foreach ($this->lifecycleListeners as $listener) {
            try {
                $listener->onPoolInitialize($this);
            } catch (\Exception $e) {
                $this->logger->error(self::TAG.'Lifecycle listener error in onPoolInitialize', [
                    'pool' => $this->poolName,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }
    }

    /**
     * Notifies listeners that the pool is closing.
     */
    private function notifyPoolClose(): void
    {
        foreach ($this->lifecycleListeners as $listener) {
            try {
                $listener->onPoolClose($this);
            } catch (\Exception $e) {
                $this->logger->error(self::TAG.'Lifecycle listener error in onPoolClose', [
                    'pool' => $this->poolName,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }
    }

    /**
     * Notifies listeners that a connection has been created.
     */
    private function notifyConnectionCreate(ConnectionInterface $connection): void
    {
        foreach ($this->lifecycleListeners as $listener) {
            try {
                $listener->onConnectionCreate($connection);
            } catch (\Exception $e) {
                $this->logger->error(self::TAG.'Lifecycle listener error in onConnectionCreate', [
                    'pool' => $this->poolName,
                    'connection_id' => $connection->getId(),
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }
    }

    /**
     * Notifies listeners that a connection is about to be released.
     */
    private function notifyConnectionRelease(ConnectionInterface $connection): void
    {
        foreach ($this->lifecycleListeners as $listener) {
            try {
                $listener->onConnectionRelease($connection);
            } catch (\Exception $e) {
                $this->logger->error(self::TAG.'Lifecycle listener error in onConnectionRelease', [
                    'pool' => $this->poolName,
                    'connection_id' => $connection->getId(),
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }
    }

    /**
     * Notifies listeners that a connection is about to be destroyed.
     */
    private function notifyConnectionDestroy(ConnectionInterface $connection): void
    {
        foreach ($this->lifecycleListeners as $listener) {
            try {
                $listener->onConnectionDestroy($connection);
            } catch (\Exception $e) {
                $this->logger->error(self::TAG.'Lifecycle listener error in onConnectionDestroy', [
                    'pool' => $this->poolName,
                    'connection_id' => $connection->getId(),
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }
    }
}
