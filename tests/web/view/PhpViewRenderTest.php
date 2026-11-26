<?php

declare(strict_types=1);

namespace kuiper\web\view;

use PHPUnit\Framework\TestCase;

class PhpViewRenderTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/kuiper-phpview-'.bin2hex(random_bytes(4));
        mkdir($this->dir, 0775, true);
        file_put_contents($this->dir.'/zero.php', '<?= 0 ?>');
        file_put_contents($this->dir.'/false.php', '<?= false ?>');
        file_put_contents($this->dir.'/greet.php', 'Hello <?= htmlspecialchars($who) ?>');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/*.php') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    public function testRendersZeroAsString(): void
    {
        $this->assertSame('0', (new PhpView($this->dir))->render('zero'));
    }

    public function testRendersFalsyOutputAsEmptyString(): void
    {
        $this->assertSame('', (new PhpView($this->dir))->render('false'));
    }

    public function testRendersContextVariables(): void
    {
        $this->assertSame('Hello &lt;b&gt;', (new PhpView($this->dir))->render('greet', ['who' => '<b>']));
    }
}
