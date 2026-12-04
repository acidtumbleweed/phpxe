<?php

namespace Acidtumbleweed\Phpxe\Tests;

use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\PhpImporter;
use Acidtumbleweed\Phpxe\Compiler\Compiler;
use Acidtumbleweed\Phpxe\Compiler\CompilerConfiguration;
use Acidtumbleweed\Phpxe\Compiler\Export\NativeExporter;

/**
 * The native exporter. The rest of the suite also runs against generated code with PHPXE_NATIVE=1.
 */
final class NativeTest extends TestCase
{
    public function testSuiteModeReallyUsesGeneratedCode(): void
    {
        $assembly = $this->Context('<p>{a}</p>')->Assembly();
        $this->assertSame(self::Native(), $assembly->Native() !== null);
        $this->assertSame(self::Native(), $assembly->Instructions() === []);
    }

    public function testGeneratedCodeIsPlainPhp(): void
    {
        $source = NativeExporter::Source($this->compiler->Compile('<foreach collection="{posts}" as="post"><h2>{post[title]}</h2></foreach>'));
        $this->assertStringContainsString('foreach ($items1 as $k1 => $l1_post_', $source);
        $this->assertMatchesRegularExpression("/isset\\(\\\$t\\d+\\['title'\\]\\)/", $source);
        $this->assertStringContainsString('\\htmlspecialchars(', $source);
        $this->assertStringNotContainsString('Phpxe\\Compiler', $source);
    }

    /** Builds made before native ABI 2 (globals merged into $v) still run, alone and as components of new builds. */
    public function testOlderNativeBuildsStillRun(): void
    {
        $old = new \Acidtumbleweed\Phpxe\Assembly\Assembly([], new \Acidtumbleweed\Phpxe\Assembly\Component\ComponentRegistry(),
            static function (\Acidtumbleweed\Phpxe\Assembly\Context $ctx, array $v): void {
                echo $v['title'] ?? \Acidtumbleweed\Phpxe\Assembly\Native\Runtime::Var($v, 'title', false), '/', $v['site'];
            });
        $this->assertSame(1, $old->NativeAbi());
        $this->assertSame('/S', $old->CreateContext()->Set('site', 'S')->Render());

        $dir = self::TempDir();
        file_put_contents("$dir/old-card.html", 'replaced by the old build');
        $compiler = new Compiler((new CompilerConfiguration())->DiscoverComponents($dir, false));
        $page = NativeExporter::Load($compiler->Compile('<old-card title="T" />'));
        $this->assertSame(2, $page->NativeAbi());
        $loader = new AssemblyLoader(sys_get_temp_dir());
        $loader->Register('com/old-card', $old);
        $this->assertSame('T/S', $page->CreateContext($loader)->Set('site', 'S')->Render());
    }

    /** A loader with an APCu prefix serves native builds (a closure can't go into APCu: opcache keeps them). */
    public function testApcuPrefixWithNativeBuilds(): void
    {
        if (!function_exists('apcu_enabled') || !apcu_enabled())
            $this->markTestSkipped('APCu is not enabled (php -d apc.enable_cli=1).');

        $out = self::TempDir();
        $pages = self::TempDir();
        file_put_contents("$pages/index.html", '<p>{a}</p>');
        (new Compiler(new CompilerConfiguration()))->Build($pages, $out);
        foreach ([1, 2] as $_)
            $this->assertSame('<p>x</p>', (new AssemblyLoader($out, new PhpImporter(), 'test:'))->Context('index')->Set('a', 'x')->Render());
    }

    public function testBuildAndLoadNativeSite(): void
    {
        $pages = self::TempDir();
        $out = self::TempDir();
        file_put_contents("$pages/index.html", '<card title="{title}"><foreach collection="{tags}" as="t"><badge tone="{t}">#{t}</badge></foreach></card><greeting name="{title}" />');
        $config = CompilerConfiguration::FromArray(['componentDirectory' => __DIR__ . '/Fixtures/components', 'components' => ['greeting' => Fixtures\GreetingCompiler::class]]);
        (new Compiler($config))->Build($pages, $out, new NativeExporter());

        $loader = new AssemblyLoader($out, new PhpImporter());
        $this->assertNotNull($loader->Load('index')->Native());
        $this->assertNotNull($loader->Load('com/card')->Native());

        $html = $loader->Context('index')->Set('title', 'T')->Set('tags', ['a', 'b'])->Render();
        $this->assertStringContainsString('<h2>T</h2>', $html);
        $this->assertStringContainsString('<span class="badge a">#a</span><span class="badge b">#b</span>', $html);
        $this->assertStringContainsString('<p class="greeting">Hello, T!</p>', $html);
    }

    public function testInterpretedAndNativeComponentsMix(): void
    {
        // An interpreted page using natively compiled components, and the other way around.
        $this->WithComponents(['box' => '<div class="{kind}"><children /><children slot="foot" /></div>']);
        $page = $this->compiler->Compile('<foreach collection="{l}" as="x"><box kind="{x}"><b>{x}</b><slot name="foot">!</slot></box></foreach>');
        $box = $this->compiler->CompiledComponents()['box'];

        foreach ([[$page, NativeExporter::Load($box)], [NativeExporter::Load($page), $box]] as [$p, $c])
        {
            $loader = new AssemblyLoader(sys_get_temp_dir());
            $loader->Register('com/box', $c);
            $this->assertSame('<div class="1"><b>1</b>!</div><div class="2"><b>2</b>!</div>', $p->CreateContext($loader)->Set('l', [1, 2])->Render());
        }
    }
}
