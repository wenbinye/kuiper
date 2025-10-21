<?php

declare(strict_types=1);

namespace kuiper\helper;

interface ConfigInterface
{
    /**
     * Finds an entry.
     *
     * @param string $key     identifier of the entry to look for
     * @param mixed  $default the default value
     *
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * Returns true if the entry exists.
     * Returns false otherwise.
     *
     * @param string $key identifier of the entry to look for
     */
    public function has(string $key): bool;

    /**
     * Merge other config, overwrite existing keys.
     */
    public function replace(array $other): void;

    /**
     * Merge other config, keep existing keys.
     *
     * @param array $other
     */
    public function merge(array $other): void;

    /**
     * Merge other config when key not exists.
     *
     * @param array $other
     */
    public function mergeWhenAbsent(array $other): void;
}
