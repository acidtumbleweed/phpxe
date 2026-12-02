<?php

namespace Acidtumbleweed\Phpxe\Tests;

use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Compiler\Compiler;
use Acidtumbleweed\Phpxe\Compiler\CompilerConfiguration;
use Acidtumbleweed\Phpxe\Compiler\Plugin\PluginDiscovery;

/**
 * Plugins, using the real Bulma plugin (acidtumbleweed/phpxe-bulma, a dev dependency).
 */
final class PluginTest extends TestCase
{
    private const BULMA = __DIR__ . '/../vendor/acidtumbleweed/phpxe-bulma';

    private function Bulma(?string $prefix = null): Compiler
    {
        return new Compiler((new CompilerConfiguration())->AddPlugin(self::BULMA, $prefix, 'acidtumbleweed/phpxe-bulma'));
    }

    private function RenderWith(Compiler $compiler, string $source, array $variables = []): string
    {
        $this->compiler = $compiler;
        return $this->Render($source, $variables);
    }

    public function testComponentsGetThePluginPrefix(): void
    {
        $config = (new CompilerConfiguration())->AddPlugin(self::BULMA);
        $this->assertNotNull($config->Component('bulma-button'));
        $this->assertNull($config->Component('button'));
        $this->assertGreaterThanOrEqual(30, count($config->Components()));
    }

    public function testModifiersBecomeBulmaClassesAndOtherAttributesPassThrough(): void
    {
        $html = $this->RenderWith($this->Bulma(), '<bulma-button color="primary" size="large" rounded type="submit" data-x="1">Go</bulma-button>');
        $this->assertSame('<button class="button is-primary is-large is-rounded" type="submit" data-x="1">Go</button>', $html);

        $html = $this->RenderWith($this->Bulma(), '<bulma-button href="/x" color="link" outlined>Go</bulma-button>');
        $this->assertSame('<a class="button is-link is-outlined" href="/x">Go</a>', $html);
    }

    public function testRuntimeClassUsesAPluginService(): void
    {
        $html = $this->RenderWith($this->Bulma(), '<bulma-pagination current="6" total="12" url="/p/%d" />');
        $this->assertStringContainsString('<a class="pagination-previous" href="/p/5">', $html);
        $this->assertStringContainsString('<a class="pagination-link is-current" href="/p/6" aria-label="Page 6">6</a>', $html);
        $this->assertSame(2, substr_count($html, 'pagination-ellipsis'));
        $this->assertStringNotContainsString('url=', $html);   // consumed by the class, not forwarded by {...rest}
    }

    public function testCollectionsAndSlotsInPluginComponents(): void
    {
        $html = $this->RenderWith($this->Bulma(), '<bulma-navbar brand="B" items="{menu}" current="/b">x</bulma-navbar>', ['menu' => [['text' => 'A', 'url' => '/a'], ['text' => 'B', 'url' => '/b']]]);
        $this->assertStringContainsString('<a class="navbar-item" href="/a">A</a><a class="navbar-item is-active" href="/b">B</a>', preg_replace('/>\s+</', '><', $html));
    }

    public function testPrefixCanBeOverridden(): void
    {
        $html = $this->RenderWith($this->Bulma('b-'), '<b-tag color="info">t</b-tag>');
        $this->assertSame('<span class="tag is-info">t</span>', $html);
    }

    public function testDiscoveryFromComposer(): void
    {
        $vendor = self::TempDir();
        mkdir("$vendor/composer");
        mkdir("$vendor/acme");
        symlink(realpath(self::BULMA), "$vendor/acme/bulma");
        file_put_contents("$vendor/composer/installed.json", json_encode(['packages' => [
            ['name' => 'acme/bulma', 'type' => 'phpxe-plugin', 'install-path' => '../acme/bulma'],
            ['name' => 'acme/other', 'type' => 'library', 'install-path' => '../acme/other'],
        ]]));

        $this->assertSame(['acme/bulma' => realpath(self::BULMA)], array_map('realpath', PluginDiscovery::Find($vendor)));

        $config = CompilerConfiguration::FromArray(['vendorDirectory' => $vendor]);
        $this->assertArrayHasKey('acme/bulma', $config->Plugins());
        $this->assertNotNull($config->Component('bulma-card'));

        $this->assertSame([], CompilerConfiguration::FromArray(['vendorDirectory' => $vendor, 'plugins' => false])->Plugins());
        $this->assertSame('x-', CompilerConfiguration::FromArray(['vendorDirectory' => $vendor, 'plugins' => ['acme/bulma' => ['prefix' => 'x-']]])->Plugins()['acme/bulma']['prefix']);
    }

    public function testPluginDirectories(): void
    {
        $theme = self::TempDir();
        mkdir("$theme/components");
        mkdir("$theme/src");
        file_put_contents("$theme/phpxe.json", json_encode(['name' => 'my-theme', 'componentDirectory' => 'components',
            'components' => ['shout' => ['class' => 'MyTheme\\Shout', 'template' => 'components/shout.html']], 'runtime' => ['MyTheme\\' => 'src']]));
        file_put_contents("$theme/components/layout.html", '<main><children /></main>');
        file_put_contents("$theme/components/shout.html", '<b>{loud}</b>');
        // A runtime class Composer knows nothing about: the plugin's runtime map must make it loadable for compiling.
        file_put_contents("$theme/src/Shout.php", '<?php namespace MyTheme; class Shout extends \\Acidtumbleweed\\Phpxe\\Assembly\\Component\\Component {
            public function Process(\\Acidtumbleweed\\Phpxe\\Assembly\\Context $ctx, \\Acidtumbleweed\\Phpxe\\Assembly\\Component\\IComponentAttributes $a): bool { $ctx->Set("loud", strtoupper((string)$a->GetAttribute($ctx, "text"))); return true; } }');

        $config = CompilerConfiguration::FromArray(['pluginDirectories' => [$theme => ['prefix' => 'theme-']]]);
        $this->assertArrayHasKey('my-theme', $config->Plugins());
        $this->assertSame('<main><b>HI</b></main>', $this->RenderWith(new Compiler($config), '<theme-layout><theme-shout text="hi" /></theme-layout>'));
    }

    public function testBuildBundlesRuntimeAndPublishesAssets(): void
    {
        $pages = self::TempDir();
        $out = self::TempDir();
        $public = self::TempDir();
        file_put_contents("$pages/index.html", '<bulma-button color="danger" size="small">x</bulma-button><bulma-pagination current="2" total="3" url="?p=%d" />');

        $config = (new CompilerConfiguration())->AddPlugin(self::BULMA, null, 'acme/bulma')->SetPublicDirectory($public);
        $built = (new Compiler($config))->Build($pages, $out);

        $this->assertContains('com/bulma-button', $built);
        $this->assertFileExists("$out/runtime.php");
        $this->assertFileExists("$out/runtime/acme-bulma/Acidtumbleweed/PhpxeBulma/Modifiers.php");
        $this->assertFileExists("$public/plugins/acme/bulma/bulma.min.css");
        $this->assertFileDoesNotExist("$out/runtime/acme-bulma/Acidtumbleweed/PhpxeBulma/../../../components");

        // Production: a separate PHP process that can only autoload phpxe-assembly, not the plugin or the compiler.
        $assembly = realpath(__DIR__ . '/../packages/assembly/src');
        $script = '<?php
            spl_autoload_register(function ($c) { $p = "Acidtumbleweed\\\\Phpxe\\\\Assembly\\\\";
                if (str_starts_with($c, $p)) require ' . var_export($assembly, true) . ' . "/" . str_replace("\\\\", "/", substr($c, strlen($p))) . ".php"; });
            echo class_exists("Acidtumbleweed\\\\PhpxeBulma\\\\Modifiers", false) ? "preloaded!" : "";
            echo class_exists("Acidtumbleweed\\\\Phpxe\\\\Compiler\\\\Compiler") ? "compiler!" : "";
            echo (new Acidtumbleweed\\Phpxe\\Assembly\\AssemblyLoader(' . var_export($out, true) . '))->Context("index")->Render();';
        file_put_contents("$out/../prod-check.php", $script);
        $html = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$out/../prod-check.php") . ' 2>&1');

        $this->assertStringStartsWith('<button class="button is-danger is-small">x</button>', $html);
        $this->assertStringContainsString('class="pagination-link is-current" href="?p=2"', $html);
    }
}
