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

namespace kuiper\web\view;

class PhpView implements ViewInterface
{
    public function __construct(
        private readonly string $baseDir,
        private readonly string $extension = '.php',
        private readonly bool $autoEscape = false,
        private readonly bool $includeHelpers = true,
    ) {
    }

    public function render(string $name, array $context = []): string
    {
        $context = $this->prepareContext($context);

        extract($context, EXTR_SKIP);
        ob_start();
        include $this->baseDir.'/'.$name.$this->extension;

        $content = ob_get_clean();

        return false === $content ? '' : $content;
    }

    /**
     * 准备视图上下文.
     *
     * - 如果启用自动转义，转义所有标量值
     * - 如果启用，注入 ViewHelpers
     *
     * @param array<mixed> $context
     *
     * @return array<mixed>
     */
    private function prepareContext(array $context): array
    {
        if ($this->autoEscape) {
            $escaped = $this->escapeContext($context);
            $context = is_array($escaped) ? $escaped : [];
        }

        if ($this->includeHelpers) {
            $context['__helpers'] = new ViewHelpers();
        }

        return $context;
    }

    /**
     * 递归转义上下文中的所有值.
     *
     * @param mixed $context
     *
     * @return mixed
     */
    private function escapeContext(mixed $context): mixed
    {
        if (is_scalar($context) || $context instanceof \Stringable) {
            return htmlspecialchars(
                (string) $context,
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            );
        }

        if (is_array($context)) {
            return array_map([$this, 'escapeContext'], $context);
        }

        return $context;
    }
}
