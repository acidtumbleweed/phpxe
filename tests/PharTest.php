<?php

namespace Acidtumbleweed\Phpxe\Tests;

use Acidtumbleweed\Phpxe\Compiler\CompilerConfiguration;
use Acidtumbleweed\Phpxe\Compiler\Export\Files;
use Acidtumbleweed\Phpxe\Compiler\Plugin\PluginDiscovery;

/**
 * Compiling from code packed in a phar (phpxe-desktop's packed apps): realpath() is false there and nothing can be
 * written into it.
 */
final class PharTest extends TestCase
{
    private string $folder;
    private string $phar;

    protected function setUp(): void
    {
        parent::setUp();
        if (!class_exists(\Phar::class))
            $this->markTestSkipped('No phar extension.');
        $this->folder = sys_get_temp_dir() . '/phpxe-phar-' . bin2hex(random_bytes(4));
        $files = [
            'phpxe.json' => '{"componentDirectory": "components", "plugins": ["acme/plug"], "publicDirectory": "public"}',
            'components/note.html' => '<p class="note"><slot/></p>',
            'vendor/composer/installed.json' => '{"packages": [{"name": "acme/plug", "type": "phpxe-plugin", "install-path": "../acme/plug"}]}',
            'vendor/acme/plug/phpxe.json' => '{"prefix": "plug"}',
            'public/plugins/acme/plug/x.txt' => 'same',
        ];
        mkdir("$this->folder/src", 0700, true);
        foreach ($files as $name => $contents)
        {
            @mkdir(dirname("$this->folder/src/$name"), 0700, true);
            file_put_contents("$this->folder/src/$name", $contents);
        }
        $this->phar = "$this->folder/app.phar";
        // A script file started without a shell: `php -r "<code>"` is quoted differently by cmd.exe and sh.
        $script = "$this->folder/make.php";
        file_put_contents($script, sprintf('<?php $p = new Phar(%s); $p->buildFromDirectory(%s); $p->setStub("<?php __HALT_COMPILER();");',
            var_export($this->phar, true), var_export("$this->folder/src", true)));
        $proc = proc_open([PHP_BINARY, '-d', 'phar.readonly=0', $script], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $this->assertIsResource($proc);
        $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $this->assertSame(0, proc_close($proc), $out);
    }

    protected function tearDown(): void
    {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->folder, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST) as $file)
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        rmdir($this->folder);
    }

    public function testTheConfigurationAndPluginsResolveInsideAPhar(): void
    {
        $root = "phar://$this->phar";
        $this->assertSame(['acme/plug' => "$root/vendor/acme/plug"], PluginDiscovery::Find("$root/vendor"));
        $config = CompilerConfiguration::FromFile("$root/phpxe.json");
        $this->assertNotNull($config->Component('note'), 'components found relative to the phar');
        $this->assertSame("$root/public", $config->PublicDirectory());
    }

    public function testWritingTheSameBytesLeavesTheFileAlone(): void
    {
        $file = "phar://$this->phar/public/plugins/acme/plug/x.txt";
        Files::Write($file, 'same');   // phar.readonly is on: any write would throw
        $this->expectException(\Acidtumbleweed\Phpxe\Compiler\CompileException::class);
        @Files::Write($file, 'different');
    }
}
