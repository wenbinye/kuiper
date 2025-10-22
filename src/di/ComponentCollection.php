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

    public static function clear(?string $annotationClass = null): void
    {
        if (null === $annotationClass) {
            self::$COMPONENTS = [];
        } else {
            unset(self::$COMPONENTS[$annotationClass]);
        }
    }

    public static function register(Component $component): void
    {
        self::$COMPONENTS[get_class($component->getComponentAttribute())][$component->getComponentClass()->getName()] = $component;
    }

    /**
     * @return Component[] all annotation objects
     */
    public static function getComponents(string $componentClass, int $flags = 0): array
    {
        if (($flags & \ReflectionAttribute::IS_INSTANCEOF) !== 0) {
            $result = [];
            foreach (self::$COMPONENTS as $components) {
                foreach ($components as $component) {
                    if ($component->getComponentAttribute() instanceof $componentClass) {
                        $result[] = $component;
                    }
                }
            }

            return $result;
        }

        return array_values(self::$COMPONENTS[$componentClass] ?? []);
    }
}
