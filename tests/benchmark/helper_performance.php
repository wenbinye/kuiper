<?php

/*
 * Helper Component Performance Benchmark Test
 * 测试关键性能瓶颈
 */

require_once __DIR__.'/../../vendor/autoload.php';

use kuiper\helper\Arrays;
use kuiper\helper\Text;
use kuiper\helper\Config;

echo "=== Kuiper Helper Component 性能基准测试 ===\n\n";

// 测试 1: Arrays::flatten() 大数组性能
echo "测试 1: Arrays::flatten() 大数组性能\n";
echo str_repeat("-", 50)."\n";

$smallArray = [[1, 2], [3, 4]];
$mediumArray = array_fill(0, 1000, range(1, 100));
$largeArray = array_fill(0, 10000, range(1, 100));

$start = microtime(true);
$result = Arrays::flatten($smallArray);
$time = microtime(true) - $start;
echo "小数组 (2x2): ".round($time * 1000, 4)." ms\n";
echo "结果: ".implode(', ', $result)."\n\n";

$start = microtime(true);
$result = Arrays::flatten($mediumArray);
$time = microtime(true) - $start;
echo "中等数组 (1000x100): ".round($time * 1000, 4)." ms\n";
echo "结果数组大小: ".count($result)."\n\n";

$start = microtime(true);
$result = Arrays::flatten($largeArray);
$time = microtime(true) - $start;
echo "大数组 (10000x100): ".round($time * 1000, 4)." ms\n";
echo "结果数组大小: ".count($result)."\n\n";

// 测试 2: Text::truncate() 多字节字符处理
echo "测试 2: Text::truncate() 多字节字符处理\n";
echo str_repeat("-", 50)."\n";

$shortText = "Hello World";
$longEnglish = str_repeat("Hello World ", 100);
$longChinese = str_repeat("测试文本", 1000);

$start = microtime(true);
$result = Text::truncate($shortText, 5);
$time = microtime(true) - $start;
echo "短英文文本: ".round($time * 1000, 4)." ms\n";
echo "结果: '$result'\n";
echo "问题: 使用 strlen() 会导致多字节字符错误截断\n\n";

$start = microtime(true);
$result = Text::truncate($longChinese, 100);
$time = microtime(true) - $start;
echo "长中文文本 (1000字): ".round($time * 1000, 4)." ms\n";
echo "结果: '$result'\n";
echo "预期长度: 100 字符，实际长度: ".strlen($result)." 字节 (".mb_strlen($result)." 字符)\n\n";

// 测试 3: Text::camelCase() 性能
echo "测试 3: Text::camelCase() 性能\n";
echo str_repeat("-", 50)."\n";

$iterations = 10000;
$start = microtime(true);
for ($i = 0; $i < $iterations; ++$i) {
    Text::camelCase('user_profile_name');
}
$time = microtime(true) - $start;
echo "camelCase() {$iterations} 次调用: ".round($time * 1000, 4)." ms (".round($time / $iterations * 1000000, 2)." μs/次)\n\n";

// 测试 4: Config 合并性能
echo "测试 4: Config 合并性能 (isIndexBasedArray)\n";
echo str_repeat("-", 50)."\n";

$config = Config::create(['middleware' => array_fill(0, 100, 'handler')]);
$start = microtime(true);
for ($i = 0; $i < 1000; ++$i) {
    $testConfig = Config::create(['middleware' => ['new_handler']]);
    $config->merge(['middleware' => $testConfig['middleware']]);
}
$time = microtime(true) - $start;
echo "合并 1000 次配置 (100元素数组): ".round($time * 1000, 4)." ms (".round($time * 1000 / 1000, 4)." ms/次)\n\n";

// 测试 5: Arrays::groupBy() 性能
echo "测试 5: Arrays::groupBy() 性能\n";
echo str_repeat("-", 50)."\n";

$users = array_fill(0, 10000, ['id' => 1, 'name' => 'Test']);
$start = microtime(true);
$result = Arrays::groupBy($users, 'id');
$time = microtime(true) - $start;
echo "groupBy() 10000 条记录: ".round($time * 1000, 4)." ms\n";
echo "结果分组数: ".count($result)."\n\n";

echo "=== 性能测试完成 ===\n";
echo "\n建议:\n";
echo "1. flatten() 对大数组性能较差，考虑使用迭代版本\n";
echo "2. truncate() 应该使用 mb_strlen() 和 mb_substr() 处理多字节字符\n";
echo "3. camelCase() 可以优化为单次正则替换\n";
echo "4. isIndexBasedArray() 应该优化为 O(1) 检查\n";
