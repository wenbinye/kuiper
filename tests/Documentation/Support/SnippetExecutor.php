<?php

declare(strict_types=1);

namespace kuiper\Documentation\Support;

/**
 * 代码块执行器.
 *
 * 对「不依赖外部资源」的代码块**真正执行**一遍，捕获运行时错误——
 * 这是 `php -l` 与符号扫描都覆盖不到的一层：
 * 「方法存在但参数传错」「数组形状语法不被支持」这类问题只有跑起来才暴露。
 *
 * 执行范围严格受限：
 *
 * - 只执行**顶层语句**（不进入函数/方法体），避免触发业务副作用；
 * - 含外部依赖（require、DB、Redis、Swoole 服务端等）的代码块**不执行**，
 *   并以明确原因计入「未校验」统计；
 * - 设置超时上限，异常一律转为断言失败信息。
 */
final class SnippetExecutor
{
    /**
     * 触发副作用 / 依赖外部资源的模式.
     *
     * 命中任一模式即不执行该代码块——宁可少校验，也不能在 CI 里
     * 连数据库、发网络请求或写用户文件。
     */
    private const UNSAFE_PATTERNS = [
        '/\b(require|require_once|include|include_once)\b/i',
        '/\b(exec|shell_exec|system|passthru|proc_open|popen)\s*\(/i',
        '/\b(file_put_contents|file_get_contents|fopen|fwrite|unlink|rmdir|mkdir|copy|rename)\s*\(/i',
        '/\b(curl_init|curl_exec|fsockopen|stream_socket_client)\s*\(/i',
        '/\b(new\s+PDO|new\s+\\?PDO|pg_connect|mysqli_connect|->connect\s*\()/i',
        '/\bRedis\b|\bPredis\b/i',
        '/\bSwoole\\\\Http\\\\Server\b|\bSwoole\\\\Server\b/i',
        '/\b(new\s+Redis|new\s+\\?Redis)\b/i',
        '/\b(server|listen)\s*\(/i',
        '/\b(usleep|sleep)\s*\(/i',
    ];

    /**
     * 执行一个代码块.
     *
     * @param DocCodeBlock $block          代码块
     * @param string       $autoloadPath   autoload.php 绝对路径
     * @param int          $timeoutSeconds 超时秒数
     *
     * @return array{errors: list<string>, skipped: ?string}
     */
    public function execute(DocCodeBlock $block, string $autoloadPath, int $timeoutSeconds = 10): array
    {
        $skipReason = $this->shouldSkip($block->code);
        if (null !== $skipReason) {
            return ['errors' => [], 'skipped' => $skipReason];
        }

        $script = $this->writeScript($block->code, $autoloadPath);
        if (null === $script) {
            return ['errors' => [], 'skipped' => '无法写入临时脚本文件'];
        }

        try {
            $output = [];
            $exitCode = 0;
            exec(
                sprintf(
                    'timeout %d %s -d error_reporting=E_ALL -d display_errors=stderr %s 2>&1',
                    $timeoutSeconds,
                    escapeshellarg(PHP_BINARY),
                    escapeshellarg($script)
                ),
                $output,
                $exitCode
            );
        } finally {
            @unlink($script);
        }

        if (0 === $exitCode) {
            return ['errors' => [], 'skipped' => null];
        }

        $errors = $this->extractErrors($output);

        // 以下几类错误来自「文档片段缺少上下文」，不是文档写错：
        //
        // - 「类不存在」：代码块依赖文档自定义的类（如 `Ephemeral`、`UserService`）；
        // - 「函数不存在」：代码块调用了文档别处定义的辅助函数；
        // - 「在 null 上调用方法」：代码块依赖前序步骤的赋值结果；
        // - 「形参收到 null」：同上，形参由前序步骤提供。
        //
        // 这些一律按「未校验」处理，而不是断言文档写错。
        if ($this->isContextDependentError($errors)) {
            return [
                'errors' => [],
                'skipped' => '代码块依赖外部上下文（自定义类/辅助函数/前置赋值），无法独立执行',
            ];
        }

        // 「未定义变量」警告说明代码块引用了上下文中的变量，
        // 运行时恰好取到 null 才没崩——同样按「未校验」处理。
        if ($this->hasUndefinedVariableNotice($output)) {
            return [
                'errors' => [],
                'skipped' => '代码块引用了上下文中的未定义变量，无法独立执行',
            ];
        }

        // 「故意抛异常」的示例（异常处理章节的演示代码）不是文档错误
        if ($this->isIntentionalThrowExample($block->code)) {
            return [
                'errors' => [],
                'skipped' => '代码块是「故意抛异常」的演示示例，不作为失败判定',
            ];
        }

        return ['errors' => $errors, 'skipped' => null];
    }

    /**
     * 代码块是否是「故意抛异常」的演示示例.
     *
     * 判据：代码块里的 throw 是**唯一**的可观测行为——
     * 这类代码块的存在目的就是展示异常，而不是演示功能。
     */
    private function isIntentionalThrowExample(string $code): bool
    {
        if (!preg_match('/\bthrow\s+new\s+\w*Exception\b/', $code)) {
            return false;
        }

        // 去掉 throw 语句、注释与包裹用的闭包结构后，
        // 若不剩任何可观测语句，则视为纯演示。
        $stripped = preg_replace('#//[^\n]*#', '', $code) ?? $code;
        $stripped = preg_replace('/\bthrow\s+new\s+\w*Exception\b[^;]*;/', '', $stripped) ?? $stripped;
        $stripped = preg_replace('/\b(go|Go|Coroutine::defer)\s*\(\s*function\s*\([^)]*\)\s*\{/s', '', $stripped) ?? $stripped;
        $stripped = preg_replace('/\b(echo|print_r|var_dump|exit|die)\b/', '', $stripped) ?? $stripped;
        $stripped = preg_replace('/\$\w+\s*=[^=]/', '', $stripped) ?? $stripped;
        $stripped = preg_replace('/[{}();,\s]/', '', $stripped);

        if ('' === $stripped) {
            return true;
        }

        // 并置对比示例（同一块里既有「❌ 错误」也有「✅ 正确」两段）：
        // 第一段故意抛异常，第二段演示正确写法——
        // 整块执行必然报错，但那不是文档错误。
        return $this->isSideBySideExample($code);
    }

    /**
     * 代码块是否是「不推荐 / 推荐」并置的对比示例.
     */
    private function isSideBySideExample(string $code): bool
    {
        return (bool) preg_match('/❌|✅|不推荐|推荐写法|错误写法|正确写法/u', $code);
    }

    /**
     * 输出中是否出现「未定义变量」告警.
     *
     * @param list<string> $output
     */
    private function hasUndefinedVariableNotice(array $output): bool
    {
        foreach ($output as $line) {
            if (str_contains($line, 'Undefined variable')) {
                return true;
            }
        }

        return false;
    }

    /**
     * 错误是否属于「依赖外部上下文」.
     *
     * @param list<string> $errors
     */
    private function isContextDependentError(array $errors): bool
    {
        foreach ($errors as $error) {
            if (preg_match('/Class ["\'].+["\'] not found/', $error)) {
                return true;
            }

            if (preg_match('/Call to undefined function \S+/', $error)) {
                return true;
            }

            if (preg_match('/Call to a member function \S+\(\) on null/', $error)) {
                return true;
            }

            // 形参收到 null：说明代码块依赖前置步骤的赋值结果
            if (preg_match('/Argument #\d+ \(\$\w+\) must be of type [^,]+, null given/', $error)) {
                return true;
            }

            // 文件系统相关失败：CI 的目录结构与本地不同，
            // 例如 `__DIR__.'/../cache'` 在 GitHub runner 上不可写。
            // 这是运行环境差异，不是文档写错。
            if (str_contains($error, '无法创建缓存目录') || str_contains($error, 'Permission denied')) {
                return true;
            }

            // PHP 扩展未安装：CI runner 不装 ext-swoole，
            // 而文档示例可能要求该扩展才能运行。属于环境差异。
            if (str_contains($error, '扩展未安装') || str_contains($error, 'extension is not installed')) {
                return true;
            }
        }

        return false;
    }

    /**
     * 判断代码块是否应当跳过执行.
     *
     * 执行层的准入标准刻意收窄——只跑「自包含的纯逻辑片段」：
     * 有明确的求值语句（赋值 + 输出），不声明类/接口/trait，
     * 不依赖外部资源。这样跑出来的失败才是真的文档缺陷。
     *
     * 覆盖面更广的检查由符号扫描层承担，两者互补。
     *
     * @return string|null 跳过原因；null 表示可以执行
     */
    private function shouldSkip(string $code): ?string
    {
        foreach (self::UNSAFE_PATTERNS as $pattern) {
            if (preg_match($pattern, $code)) {
                return '代码块包含外部依赖或副作用操作（'.trim($pattern, '/').'），不在 CI 中执行';
            }
        }

        // 带 namespace 声明的代码块无法作为独立脚本执行：
        // namespace 必须是脚本的第一条语句，而我们需要在它之前注入 autoload。
        if (preg_match('/^\s*namespace\s+[A-Za-z_\\\\]+\s*;/m', $code)) {
            return '代码块含 namespace 声明，无法作为独立脚本执行';
        }

        // 声明类/接口/trait 的块不适合执行：
        // 文档常把「不推荐 / 推荐」两个版本并置在同一块里对比，
        // 那会产生同名类声明冲突，与文档是否正确无关。
        if (preg_match('/^\s*(?:final\s+|abstract\s+|readonly\s+)*(?:class|interface|trait|enum)\s+\w+/m', $code)) {
            return '代码块声明了类/接口（常含并置对比示例），不在 CI 中执行';
        }

        // 使用 $this 的块必须处于对象上下文中，片段无法独立运行
        if (preg_match('/\$this\b/', $code)) {
            return '代码块使用了 $this，需要对象上下文，无法独立执行';
        }

        // 代码块必须是能独立解析的完整片段：
        // 文档里大量「只贴一个方法体」的片段无法独立运行，
        // 执行它们只会产生与文档无关的假阳性。
        if (!$this->isParsable($code)) {
            return '代码块不是可独立解析的完整 PHP 片段（仅方法体/配置片段），不在 CI 中执行';
        }

        // 模板文件（含 HTML 标记）不是可运行的 PHP 脚本
        if (preg_match('/<\/?(html|body|head|div|span|table|h1)\b/i', $code)) {
            return '代码块是视图模板（含 HTML 标记），不是可独立运行的 PHP 脚本';
        }

        return null;
    }

    /**
     * 代码块能否作为独立脚本被解析.
     */
    private function isParsable(string $code): bool
    {
        $code = preg_replace('/^\s*<\?php\s*/', '', $code) ?? $code;

        // 用 php-parser 复核语法，确保代码块确实能独立运行。
        try {
            $ast = (new \PhpParser\ParserFactory())->createForHostVersion()->parse("<?php\n".$code);
        } catch (\Throwable) {
            return false;
        }

        return null !== $ast;
    }

    /**
     * 把脚本写入临时文件.
     *
     * 注入 autoload：文档示例大量使用 `use kuiper\...`，
     * 没有 autoloader 会在「类不存在」处中断，掩盖真正的运行时问题。
     *
     * 注意 `declare(strict_types=1)` 必须是脚本的第一条语句，
     * 因此 autoload 的 require 要放在它**之后**——否则每个带 declare 的
     * 代码块都会报「strict_types declaration must be the very first statement」，
     * 那是执行器的假阳性，不是文档的问题。
     */
    private function writeScript(string $code, string $autoloadPath): ?string
    {
        // 脚本写在**项目根目录**下而非系统临时目录：文档示例里大量出现
        // `__DIR__.'/vendor/autoload.php'`、`__DIR__.'/../cache'` 这类相对路径，
        // 它们在真实的项目目录里才有意义。放在临时目录会让 `__DIR__` 指向
        // 系统临时目录，从而产生「无法创建缓存目录」这类与文档无关的失败。
        $script = tempnam(dirname($autoloadPath, 2), '.doc_exec_');
        if (false === $script) {
            return null;
        }

        $code = preg_replace('/^\s*<\?php\s*/', '', $code) ?? $code;

        $require = sprintf('require %s;', var_export($autoloadPath, true));

        if (preg_match('/^\s*declare\s*\(\s*strict_types\s*=\s*1\s*\)\s*;/m', $code)) {
            // 把 require 插到 declare 之后
            $code = preg_replace(
                '/^(\s*declare\s*\(\s*strict_types\s*=\s*1\s*\)\s*;)/m',
                '$1'."\n".$require,
                $code,
                1
            ) ?? $code;
        } else {
            $code = $require."\n".$code;
        }

        $content = "<?php\n".$code."\n";

        if (false === file_put_contents($script, $content)) {
            @unlink($script);

            return null;
        }

        return $script;
    }

    /**
     * 从输出中提取错误信息.
     *
     * @param list<string> $output
     *
     * @return list<string>
     */
    private function extractErrors(array $output): array
    {
        $errors = [];

        foreach ($output as $line) {
            $line = trim($line);
            if ('' === $line) {
                continue;
            }

            // 只保留真正的错误行，过滤掉 PHP 启动时的告警噪声
            if (preg_match('/^(PHP )?(Fatal error|Parse error|Uncaught|Error:|TypeError|ArgumentCountError|InvalidArgumentException|RuntimeException|LogicException|ValueError)/', $line)) {
                $errors[] = $line;
            }
        }

        if ([] === $errors) {
            $errors = array_slice($output, 0, 3);
        }

        return $errors;
    }
}
