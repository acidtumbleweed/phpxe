<?php

namespace Acidtumbleweed\Phpxe\Tests;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\PhpImporter;
use Acidtumbleweed\Phpxe\Compiler\Compiler;
use Acidtumbleweed\Phpxe\Compiler\CompilerConfiguration;
use Acidtumbleweed\Phpxe\Compiler\Export\PhpExporter;

/**
 * One test per 🔴 item in docs/ANALYSIS.md §3, so none of Jetson's feature-breaking bugs can come back.
 */
final class RegressionTest extends TestCase
{
    /** R1: non-embedded components could not run (ExecuteLinkedAssembly arguments reversed). */
    public function testR1_NonEmbeddedComponentsRun(): void
    {
        $out = self::TempDir();
        $pages = self::TempDir();
        file_put_contents("$pages/index.html", '<p>page</p><card title="exported">body</card>');
        $config = CompilerConfiguration::FromArray(['componentDirectory' => __DIR__ . '/Fixtures/components', 'embedComponents' => false]);
        (new Compiler($config))->Build($pages, $out);

        $this->assertFileExists("$out/com/card.php");
        $html = (new AssemblyLoader($out))->Context('index')->Render();
        $this->assertSame("<p>page</p><section class=\"card \">\n  <h2>exported</h2>\n  body\n</section>", $html);
    }

    /** R2: nested components resolved against the page's registry instead of their own. */
    public function testR2_NestedComponentsResolveTheRightComponent(): void
    {
        // The page registers [outer]; outer's template registers [badge, card]. Index 0 means different
        // components in each registry, which is exactly what Jetson got wrong.
        $this->WithComponents(['outer' => '<badge tone="b">B</badge><card title="C">c</card>']);
        $html = $this->Render('<outer />');
        $this->assertStringContainsString('<span class="badge b">B</span>', $html);
        $this->assertStringContainsString('<h2>C</h2>', $html);
    }

    /** R3: request state (variables, collections, stack) lived on the cached Assembly. */
    public function testR3_ExecutingLeavesTheAssemblyUnchanged(): void
    {
        $assembly = $this->compiler->Compile('<foreach collection="{rows}" as="r"><card title="{r}"><{secret}></card></foreach>');
        $before = serialize($assembly);

        $assembly->CreateContext()->Set('rows', ['a', 'b'])->Set('secret', 'request-1-data')->Render();

        $this->assertSame($before, serialize($assembly));
        $this->assertStringNotContainsString('request-1-data', serialize($assembly));
        $this->expectExceptionMessage('Undefined variable {rows}.');
        $assembly->CreateContext()->Render();
    }

    /** R4: multi-input attribute values were computed once and reused for every loop iteration and request. */
    public function testR4_AttributeValuesAreResolvedEveryTime(): void
    {
        $this->WithComponents(['link' => '<a href="{href}"><{text}></a>']);
        $assembly = $this->compiler->Compile('<foreach collection="{rows}" as="r"><link href="/{section}/{r[id]}" text="#{r[id]} {r[name]}" /></foreach>');

        $html = $assembly->CreateContext()->Set('section', 'a')->Set('rows', [['id' => 1, 'name' => 'x'], ['id' => 2, 'name' => 'y']])->Render();
        $this->assertSame('<a href="/a/1">#1 x</a><a href="/a/2">#2 y</a>', $html);

        $html = $assembly->CreateContext()->Set('section', 'b')->Set('rows', [['id' => 3, 'name' => 'z']])->Render();
        $this->assertSame('<a href="/b/3">#3 z</a>', $html);
    }

    /** R5: 0, 0.0 and false were treated as "no value" and aborted the render. */
    public function testR5_FalsyValuesRender(): void
    {
        $this->assertSame('0 0 false', $this->Render('<{i}> <{f}> <{b}>', ['i' => 0, 'f' => 0.0, 'b' => false]));
        $this->WithComponents(['count' => 'n=<{n}>']);
        $this->assertSame('n=0', $this->Render('<count n="0" />'));
    }

    /** R6: the PHP pipeline exported the exporter instead of the assembly, and could not import it either. */
    public function testR6_PhpPipelineRoundTrips(): void
    {
        $dir = self::TempDir();
        $source = '<if cond="{a}" gt="1">big<elseif cond="{a}" eq="1" />one<else />small</if><foreach collection="{l}" as="x" key="k"><{k}><{x[v]}><else />none</foreach><card title="{t?}" class="c"><slot name="s">S</slot>body</card><{m[k][0]?}>';
        $assembly = $this->compiler->Compile($source);
        (new PhpExporter())->ExportAssembly($assembly, "$dir/page");

        $this->assertStringContainsString('Acidtumbleweed\\Phpxe\\Assembly\\Assembly::__set_state', file_get_contents("$dir/page.php"));
        $imported = (new PhpImporter())->ImportAssembly("$dir/page");
        $this->assertInstanceOf(Assembly::class, $imported);
        $this->assertEquals($assembly, $imported);

        $variables = ['a' => 1, 'l' => [['v' => 'x']], 't' => 'T', 'm' => ['k' => ['z']]];
        $expected = $assembly->CreateContext();
        $actual = $imported->CreateContext();
        foreach ($variables as $name => $value)
        {
            $expected->Set($name, $value);
            $actual->Set($name, $value);
        }
        $this->assertSame($expected->Render(), $actual->Render());
    }

    /** R7: registering custom instructions (patterns) from the configuration crashed the compiler. */
    public function testR7_CustomPatternsFromConfiguration(): void
    {
        $file = self::TempDir() . '/phpxe.json';
        file_put_contents($file, json_encode(['patterns' => ['shout' => Fixtures\UpperPattern::class]]));
        $compiler = new Compiler(CompilerConfiguration::FromFile($file));
        $this->assertSame('<p>HELLO</p>', $compiler->Compile('<p><shout text="hello" /></p>')->CreateContext()->Render());
    }

    /** R8: the documented "embedded" setting was never read (the code looked for "embed"). */
    public function testR8_EmbedSettingIsHonoured(): void
    {
        $components = __DIR__ . '/Fixtures/components';
        $embedded = new Compiler(CompilerConfiguration::FromArray(['components' => ['card' => ['template' => "$components/card.html", 'embed' => true]]]));
        $exported = new Compiler(CompilerConfiguration::FromArray(['components' => ['card' => ['template' => "$components/card.html", 'embed' => false]]]));

        // Embedded: renders with no loader at all.
        $this->assertStringContainsString('<h2>x</h2>', $embedded->Compile('<card title="x" />')->CreateContext()->Render());
        // Not embedded: needs com/card from a loader.
        $this->expectExceptionMessage("Component 'card' is not embedded");
        $exported->Compile('<card title="x" />')->CreateContext()->Render();
    }

    /** A null collection loops as an empty list in both modes (the interpreter used to throw). */
    public function testNullLoopCollectionIsEmpty(): void
    {
        $html = $this->Render('<foreach collection="{items}" as="i">{i}<else />none</foreach>', ['items' => null]);
        $this->assertSame('none', $html);
    }

    /** A dynamic element name must be a plain tag name: it can't smuggle attributes or markup in. */
    public function testDynamicTagNamesAreChecked(): void
    {
        $source = '<{tag} class="x">t</{tag}>';
        $this->assertSame('<h2 class="x">t</h2>', $this->Render($source, ['tag' => 'h2']));
        $this->assertSame('<my-box class="x">t</my-box>', $this->Render($source, ['tag' => 'my-box']));
        foreach (['h2 onclick=x', 'h2><script', '', '2h', 'a"b'] as $bad)
        {
            try
            {
                $this->Render($source, ['tag' => $bad]);
                $this->fail("Tag name \"$bad\" got through.");
            }
            catch (\Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException $e)
            {
                $this->assertStringContainsString('needs a tag name', $e->getMessage());
            }
        }
    }

    /** An attribute name from a variable, or a {...map} key, can't add other attributes (onclick=...) or markup. */
    public function testDynamicAttributeNamesAreChecked(): void
    {
        $this->assertSame('<div data-x="1">t</div>', $this->Render('<div {name}="1">t</div>', ['name' => 'data-x']));
        $this->assertSame('<input disabled>', $this->Render('<input {flag}>', ['flag' => 'disabled']));
        $this->assertSame('<a @click.prevent="go" x-on:key="k">t</a>',
            $this->Render('<a {...on}>t</a>', ['on' => ['@click.prevent' => 'go', 'x-on:key' => 'k', '' => 'skipped']]));

        $bad = ['a onmouseover=alert(1) b', 'a"b', "a'b", 'a>b', 'a/b', 'a=b', "a\tb"];
        foreach ($bad as $name)
            foreach (['<div {name}="1">t</div>' => ['name' => $name], '<div {...map}>t</div>' => ['map' => [$name => 'v']]] as $source => $variables)
            {
                try
                {
                    $html = $this->Render($source, $variables);
                    $this->fail("Attribute name \"$name\" got through: $html");
                }
                catch (\Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException $e)
                {
                    $this->assertStringContainsString('An attribute name can not contain', $e->getMessage());
                }
            }
    }
}
