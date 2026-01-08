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

namespace kuiper\di;

final class ComponentCollection
{
    /**
     * @var Component[][]
     */
    private static array $COMPONENTS;

    /**
     * Cache for instanceof queries to avoid repeated traversal.
     *
     * @var array<string, Component[]>
     */
    private static array $instanceOfCache = [];

    public static function clear(?string $annotationClass = null): void
    {
        if (null === $annotationClass) {
            self::$COMPONENTS = [];
            self::$instanceOfCache = [];
        } else {
            unset(self::$COMPONENTS[$annotationClass]);
            // Clear all instanceof cache when a specific class is cleared
            // as we don't know which cached entries might be affected
            self::$instanceOfCache = [];
        }
    }

    public static function register(Component $component): void
    {
        self::$COMPONENTS[get_class($component->getComponentAttribute())][$component->getComponentClass()->getName()] = $component;
        // Clear cache when a new component is registered
        self::$instanceOfCache = [];
    }

    /**
     * @return Component[] all annotation objects
     */
    public static function getComponents(string $componentClass, int $flags = 0): array
    {
        if (($flags & \ReflectionAttribute::IS_INSTANCEOF) !== 0) {
            // Use cache for instanceof queries
            if (!isset(self::$instanceOfCache[$componentClass])) {
                $result = [];
                foreach (self::$COMPONENTS as $components) {
                    foreach ($components as $component) {
                        if ($component->getComponentAttribute() instanceof $componentClass) {
                            $result[] = $component;
                        }
                    }
                }
                self::$instanceOfCache[$componentClass] = $result;
            }

            return self::$instanceOfCache[$componentClass];
        }

        return array_values(self::$COMPONENTS[$componentClass] ?? []);
    }
}
