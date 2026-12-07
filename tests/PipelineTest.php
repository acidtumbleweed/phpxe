<?php

namespace Acidtumbleweed\Phpxe\Tests;

use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Compiler\Compiler;
use Acidtumbleweed\Phpxe\Compiler\CompilerConfiguration;
use Acidtumbleweed\Phpxe\Compiler\Export\IAssemblyExporter;
use Acidtumbleweed\Phpxe\Compiler\Export\PhpExporter;
use Acidtumbleweed\Phpxe\Compiler\Export\SerializedExporter;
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
}
