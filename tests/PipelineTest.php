<?php

namespace Acidtumbleweed\Phpxe\Tests;

use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Compiler\Compiler;
use Acidtumbleweed\Phpxe\Compiler\CompilerConfiguration;
use Acidtumbleweed\Phpxe\Compiler\Export\IAssemblyExporter;
use Acidtumbleweed\Phpxe\Compiler\Export\PhpExporter;
use Acidtumbleweed\Phpxe\Compiler\Export\SerializedExporter;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\SerializedImporter;
use PHPUnit\Framework\Attributes\DataProvider;

final class PipelineTest extends TestCase
{
    public static function Exporters(): array
    {
        return ['serialized' => [new SerializedExporter()], 'php' => [new PhpExporter()]];
    }

    #[DataProvider('Exporters')]
    public function testBuildAndLoadSite(IAssemblyExporter $exporter): void
    {
        $pages = self::TempDir();
        $out = self::TempDir();
        mkdir("$pages/blog");
        file_put_contents("$pages/index.html", '<h1><{title}></h1><card title="{title}"><greeting name="{title}" /></card>');
        file_put_contents("$pages/blog/post.html", '<foreach collection="{posts}" as="p"><badge tone="{p[tone]}"><{p[title]}></badge></foreach>');

        // Card is exported to com/card; greeting and badge are embedded.
        $config = $this->Configuration();
        $config->AddComponent(\Acidtumbleweed\Phpxe\Compiler\Component\ComponentDefinition::FromTemplateFile('card', __DIR__ . '/Fixtures/components/card.html', false));
        $built = (new Compiler($config))->Build($pages, $out, $exporter);
        $this->assertSame(['blog/post', 'com/card', 'index'], $built);

        // From here on only the assembly package is used.
        $loader = new AssemblyLoader($out, $exporter->Importer());
        $html = $loader->Context('index')->Set('title', 'T')->Render();
        $this->assertSame("<h1>T</h1><section class=\"card \">\n  <h2>T</h2>\n  <p class=\"greeting\">Hello, T!</p>\n</section>", $html);

        $html = $loader->Context('blog/post')->Set('posts', [['tone' => 'new', 'title' => 'A']])->Render();
        $this->assertSame('<span class="badge new">A</span>', $html);
    }

    public function testBuildDirectoryCanMove(): void
    {
        $pages = self::TempDir();
        $out = self::TempDir();
        file_put_contents("$pages/index.html", '<card title="x">y</card>');
        $config = CompilerConfiguration::FromArray(['componentDirectory' => __DIR__ . '/Fixtures/components']);
        (new Compiler($config))->Build($pages, $out);

        $moved = $out . '-moved';
        rename($out, $moved);
        $this->assertStringContainsString('<h2>x</h2>', (new AssemblyLoader($moved))->Context('index')->Render());
    }

    /** A page deleted since the last build is removed from the build folder; files phpxe didn't write stay. */
    public function testBuildRemovesDeletedPages(): void
    {
        $pages = self::TempDir();
        $out = self::TempDir();
        mkdir("$pages/old");
        file_put_contents("$pages/index.html", '<p>i</p>');
        file_put_contents("$pages/old/page.html", '<p>o</p>');
        file_put_contents("$out/mine.php", '<?php // not ours');
        $config = CompilerConfiguration::FromArray(['componentDirectory' => __DIR__ . '/Fixtures/components']);
        (new Compiler($config))->Build($pages, $out);
        $this->assertFileExists("$out/old/page.php");

        unlink("$pages/old/page.html");
        rmdir("$pages/old");
        $this->assertSame(['index'], (new Compiler($config))->Build($pages, $out));
        $this->assertFileDoesNotExist("$out/old/page.php");
        $this->assertDirectoryDoesNotExist("$out/old");
        $this->assertFileExists("$out/index.php");
        $this->assertFileExists("$out/mine.php");
    }

    public function testMissingAssembly(): void
    {
        $this->expectException(AssemblyException::class);
        (new AssemblyLoader(self::TempDir()))->Load('nope');
    }

    public function testNonEmbeddedComponentWithoutLoader(): void
    {
        $compiler = new Compiler(CompilerConfiguration::FromArray(['componentDirectory' => __DIR__ . '/Fixtures/components']));
        $this->expectExceptionMessage("Component 'card' is not embedded and no AssemblyLoader was provided");
        $compiler->Compile('<card title="x" />')->CreateContext()->Render();
    }

    /** `phpxe check`: every page and component compiles, nothing is written, and the order never depends on the disk. */
    public function testCompileAllWritesNothing(): void
    {
        $pages = self::TempDir();
        mkdir("$pages/zed");
        file_put_contents("$pages/zed/last.html", '<p>z</p>');
        file_put_contents("$pages/index.html", '<card title="x">y</card>');
        file_put_contents("$pages/notes.txt", 'not a page');
        $compiler = new Compiler(CompilerConfiguration::FromArray(['componentDirectory' => __DIR__ . '/Fixtures/components']));
        $compiled = $compiler->CompileAll($pages);
        $this->assertSame(['index', 'zed/last'], array_keys($compiled));
        $this->assertArrayHasKey('card', $compiler->CompiledComponents());
        $this->assertSame(['index.html', 'notes.txt', 'zed'], array_values(array_diff(scandir($pages), ['.', '..'])));

        file_put_contents("$pages/broken.html", '<if cond="{a}">');
        $this->expectException(\Acidtumbleweed\Phpxe\Compiler\CompileException::class);
        $this->expectExceptionMessage('<if> is never closed (');
        $compiler->CompileAll($pages);
    }

    /** A key phpxe doesn't read is a warning that names the file and suggests the key that was meant. */
    public function testConfigurationWarnsAboutUnknownKeys(): void
    {
        $config = CompilerConfiguration::FromArray([
            '$schema' => 'ignored',
            '_comment' => 'ignored too',
            'componentDirectorie' => __DIR__ . '/Fixtures/components',
            'components' => ['x' => ['template' => __DIR__ . '/Fixtures/components/card.html', 'embedd' => true]],
            'embedComponents' => true,
        ]);
        $this->assertSame([
            'phpxe.json: unknown key "componentDirectorie" (did you mean "componentDirectory"?)',
            'phpxe.json: unknown key "embedd" in component "x" (did you mean "embed"?)',
        ], $config->Warnings());
        $this->assertSame([], CompilerConfiguration::FromArray(['componentDirectory' => __DIR__ . '/Fixtures/components'])->Warnings());
    }

    /** The command line tool: --help and --version answer, check compiles without writing, build writes. */
    public function testCommandLine(): void
    {
        $pages = self::TempDir();
        $out = self::TempDir();
        file_put_contents("$pages/index.html", '<p>{a}</p>');
        file_put_contents("$pages/phpxe.json", '{"componentDirectorie": "x"}');
        $bin = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../packages/compiler/bin/phpxe');
        $run = static function (string $arguments) use ($bin): array {
            exec("$bin $arguments 2>&1", $lines, $status);
            return [$status, implode("\n", $lines)];
        };

        [$status, $text] = $run('--help');
        $this->assertSame(0, $status);
        $this->assertStringContainsString('phpxe check <pages-dir>', $text);
        [$status, $text] = $run('--version');
        $this->assertSame(0, $status);
        $this->assertStringStartsWith('phpxe ', $text);
        [$status, $text] = $run('build ' . escapeshellarg($pages));
        $this->assertSame(2, $status, $text);
        [$status, $text] = $run('--format native build x y');
        $this->assertSame(2, $status);
        $this->assertStringContainsString("unknown option '--format'", $text);

        [$status, $text] = $run('check ' . escapeshellarg($pages) . ' --config=' . escapeshellarg("$pages/phpxe.json"));
        $this->assertSame(0, $status, $text);
        $this->assertStringContainsString('warning: phpxe.json: unknown key "componentDirectorie"', $text);
        $this->assertStringContainsString('Checked 1 page and 0 components (native code generated)', $text);
        $this->assertSame(['index.html', 'phpxe.json'], array_values(array_diff(scandir($pages), ['.', '..'])));

        [$status, $text] = $run('build ' . escapeshellarg($pages) . ' ' . escapeshellarg($out));
        $this->assertSame(0, $status, $text);
        $this->assertFileExists("$out/index.php");
        $this->assertStringContainsString('<p>hi</p>', (new AssemblyLoader($out))->Context('index')->Set('a', 'hi')->Render());

        [$status, $text] = $run('check ' . escapeshellarg($pages) . ' --json');
        $this->assertSame(0, $status, $text);
        $this->assertSame(['ok' => true, 'command' => 'check', 'pages' => ['index'], 'components' => [], 'format' => 'native', 'warnings' => []], array_diff_key(json_decode($text, true), ['ms' => 0]));
        [$status, $text] = $run('build ' . escapeshellarg($pages) . ' ' . escapeshellarg($out) . ' --json');
        $this->assertSame(0, $status, $text);
        $this->assertSame(['ok' => true, 'command' => 'build', 'built' => ['index'], 'out' => $out, 'format' => 'native', 'warnings' => []], array_diff_key(json_decode($text, true), ['ms' => 0]));

        file_put_contents("$pages/index.html", '<p>{a}');
        file_put_contents("$pages/bad.html", '</if>');
        [$status, $text] = $run('check ' . escapeshellarg($pages));
        $this->assertSame(1, $status);
        $this->assertStringContainsString('phpxe: </if> has no matching <if> (', $text);
        $this->assertStringContainsString('bad.html:1:1)', $text);
        [$status, $text] = $run('check ' . escapeshellarg($pages) . ' --json');
        $this->assertSame(1, $status);
        $error = json_decode($text, true);
        $this->assertSame(['ok' => false, 'command' => 'check', 'line' => 1, 'column' => 1, 'warnings' => []], array_diff_key($error, ['error' => 0, 'file' => 0]));
        $this->assertSame('bad.html', basename($error['file']));   // the full path, for an editor to open
        $this->assertStringStartsWith('</if> has no matching <if> (', $error['error']);
    }

    /** `--watch` builds again when a page changes, keeps watching after a compile error, and builds again once it's fixed. */
    public function testCommandLineWatchBuildsAgainOnChanges(): void
    {
        $pages = self::TempDir();
        $out = self::TempDir();
        $logs = self::TempDir();
        file_put_contents("$pages/index.html", '<p>one</p>');
        // The tool writes to files, not pipes: a pipe from proc_open can't be made non-blocking on Windows, so reading
        // one waits for an end that a watcher never gives (the job hung until GitHub's six-hour limit).
        $proc = proc_open([PHP_BINARY, __DIR__ . '/../packages/compiler/bin/phpxe', 'build', $pages, $out, '--watch', '--json'], [1 => ['file', "$logs/out", 'w'], 2 => ['file', "$logs/err", 'w']], $pipes);
        $this->assertIsResource($proc);
        // Waits until the tool has printed $count whole lines (runs), and returns the last one.
        $runs = function (int $count) use ($logs, $proc): array {
            $until = microtime(true) + 20;
            $output = '';
            while (microtime(true) < $until)
            {
                clearstatcache();
                $output = (string)@file_get_contents("$logs/out");
                $lines = explode("\n", $output);
                array_pop($lines);   // what follows the last newline: nothing, or a line still being written
                $lines = array_values(array_filter($lines, 'strlen'));
                if (count($lines) >= $count)
                    return json_decode($lines[$count - 1], true);
                if (!proc_get_status($proc)['running'])
                    break;
                usleep(100_000);
            }
            $this->fail("The watcher didn't print run $count in time. Output:\n$output\n" . @file_get_contents("$logs/err"));
        };

        try
        {
            $this->assertTrue($runs(1)['ok']);
            $this->assertSame('<p>one</p>', (new AssemblyLoader($out))->Context('index')->Render());

            file_put_contents("$pages/index.html", '<p>two!</p>');
            $this->assertTrue($runs(2)['ok']);
            $this->assertSame('<p>two!</p>', (new AssemblyLoader($out))->Context('index')->Render());

            file_put_contents("$pages/index.html", '</if>');
            $error = $runs(3);
            $this->assertFalse($error['ok']);
            $this->assertSame('index.html', basename($error['file']));

            file_put_contents("$pages/index.html", '<p>three</p>');
            $this->assertTrue($runs(4)['ok']);
            $this->assertSame('<p>three</p>', (new AssemblyLoader($out))->Context('index')->Render());
            $this->assertTrue(proc_get_status($proc)['running']);
        }
        finally
        {
            proc_terminate($proc);
            proc_close($proc);
        }
    }

    /**
     * An APCu entry follows its own file: a rebuild that changes a page in a sub-folder (which leaves the build
     * folder's own modification time alone) is never served stale.
     */
    public function testApcuEntriesFollowTheFile(): void
    {
        if (!function_exists('apcu_enabled') || !apcu_enabled())
            $this->markTestSkipped('APCu is not enabled (php -d apc.enable_cli=1).');

        $pages = self::TempDir();
        $out = self::TempDir();
        mkdir("$pages/blog");
        file_put_contents("$pages/blog/post.html", '<p>one</p>');
        $config = CompilerConfiguration::FromArray(['componentDirectory' => __DIR__ . '/Fixtures/components']);
        (new Compiler($config))->Build($pages, $out, new SerializedExporter());
        $prefix = 'phpxe-test-' . bin2hex(random_bytes(4)) . ':';
        $this->assertSame('<p>one</p>', (new AssemblyLoader($out, new SerializedImporter(), $prefix))->Context('blog/post')->Render());

        file_put_contents("$pages/blog/post.html", '<p>two</p>');
        (new Compiler($config))->Build($pages, $out, new SerializedExporter());
        touch("$out/blog/post.pxe", time() + 2);   // a rebuild within the same second still counts as newer
        $this->assertSame('<p>two</p>', (new AssemblyLoader($out, new SerializedImporter(), $prefix))->Context('blog/post')->Render());
    }
}
