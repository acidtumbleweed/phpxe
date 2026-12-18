<?php

namespace Acidtumbleweed\Phpxe\Tests;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\PhpImporter;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\SerializedImporter;
use Acidtumbleweed\Phpxe\Compiler\Compiler;
use Acidtumbleweed\Phpxe\Compiler\CompilerConfiguration;
use Acidtumbleweed\Phpxe\Compiler\Export\PhpExporter;
use Acidtumbleweed\Phpxe\Compiler\Export\SerializedExporter;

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
        $this->expectExceptionMessage('Undefined variable {rows}');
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

    /**
     * A URL attribute filled from a variable can't run script: javascript:, vbscript:, data:text/html and the like
     * (however they're written) become about:invalid, while ordinary links are written exactly as before.
     */
    public function testUrlAttributesFromVariablesAreChecked(): void
    {
        $unsafe = \Acidtumbleweed\Phpxe\Assembly\Native\Runtime::UNSAFE_URL;
        $good = [
            '/about', 'page?a=1&b=2', '#top', '//example.com/x', 'https://example.com/a b', 'mailto:me@example.com',
            'tel:+15551234', 'data:image/png;base64,iVBORw0', '', 'a/b:c', 'HTTPS://EXAMPLE.COM',
        ];
        foreach ($good as $url)
            $this->assertSame('<a href="' . htmlspecialchars($url, ENT_QUOTES | ENT_HTML5) . '">t</a>',
                $this->Render('<a href="{url}">t</a>', ['url' => $url]), $url);

        $bad = [
            'javascript:alert(1)', ' JavaScript:alert(1)', "java\tscript:alert(1)", "\x01javascript:alert(1)",
            "java\nscript:x", 'vbscript:msgbox', 'data:text/html,<script>alert(1)</script>', 'data:image/svg+xml,<svg>',
            'file:///etc/passwd',
        ];
        foreach ($bad as $url)
        {
            $this->assertSame("<a href=\"$unsafe\">t</a>", $this->Render('<a href="{url}">t</a>', ['url' => $url]), json_encode($url));
            $this->assertSame("<img src=\"$unsafe\">", $this->Render('<img src="{url}">', ['url' => $url]), json_encode($url));
            // A scheme put together from template text and a variable is checked as a whole.
            $this->assertSame("<form action=\"$unsafe\"></form>", $this->Render('<form action="java{rest}"></form>', ['rest' => substr($url, 4)]));
        }

        // Character references a browser would decode, from trusted markup or the template itself.
        $html = fn(string $s) => new \Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable($s);
        foreach (['javascript&colon;x', '&#106;avascript:x', '&#106avascript:x', '&#x6A;avascript:x', 'java&Tab;script:x'] as $raw)
            $this->assertSame("<a href=\"$unsafe\">t</a>", $this->Render('<a href="{url}">t</a>', ['url' => $html($raw)]), $raw);
        $this->assertSame("<a href=\"$unsafe\">t</a>", $this->Render('<a href="javascript&colon;{x}">t</a>', ['x' => 'go()']));

        // Parts written in the template keep their markup; values are still escaped.
        $this->assertSame('<a href="/s?q=a&amp;b&amp;page=2">t</a>', $this->Render('<a href="/s?q={q}&amp;page=2">t</a>', ['q' => 'a&b']));
        $this->assertSame('<a href="/x/&quot;onmouseover=">t</a>', $this->Render('<a href="/x/{id}">t</a>', ['id' => '"onmouseover=']));
        // Written entirely in the template: the developer's own value, not checked.
        $this->assertSame('<a href="javascript:void(0)">t</a>', $this->Render('<a href="javascript:void(0)">t</a>'));
        // Only <object> treats data= as a URL.
        $this->assertSame("<object data=\"$unsafe\"></object>", $this->Render('<object data="{u}"></object>', ['u' => 'javascript:x']));
        $this->assertSame('<my-chart data="javascript:x"></my-chart>', $this->Render('<my-chart data="{u}"></my-chart>', ['u' => 'javascript:x']));
        // Spreads are checked too.
        $this->assertSame("<a href=\"$unsafe\" title=\"javascript:x\">t</a>",
            $this->Render('<a {...link}>t</a>', ['link' => ['href' => 'javascript:x', 'title' => 'javascript:x']]));
        $this->assertSame('<a href="/ok">t</a>', $this->Render('<a {...link}>t</a>', ['link' => ['href' => '/ok']]));

        // An app may allow its own scheme.
        $schemes = \Acidtumbleweed\Phpxe\Assembly\Native\Runtime::$urlSchemes;
        try
        {
            \Acidtumbleweed\Phpxe\Assembly\Native\Runtime::$urlSchemes[] = 'notes';
            $this->assertSame('<a href="notes:1">t</a>', $this->Render('<a href="{u}">t</a>', ['u' => 'notes:1']));
        }
        finally
        {
            \Acidtumbleweed\Phpxe\Assembly\Native\Runtime::$urlSchemes = $schemes;
        }
    }

    /** An assembly name taken from a request can't leave the build folder. */
    public function testAssemblyNamesStayInsideTheBuild(): void
    {
        $loader = new \Acidtumbleweed\Phpxe\Assembly\AssemblyLoader(self::TempDir());
        foreach (['../secret', 'a/../../b', '/etc/passwd', '.hidden', 'com/.x', 'a\\b', 'C:/x', "a\0b", '', 'a//b'] as $name)
        {
            try
            {
                $loader->Load($name);
                $this->fail("Assembly name \"$name\" got through.");
            }
            catch (\Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException $e)
            {
                $this->assertStringContainsString("isn't an assembly name", $e->getMessage(), json_encode($name));
            }
        }
        foreach (['index', 'blog/post', 'com/card', 'about us', 'v1.2/notes'] as $name)
            $this->assertTrue(\Acidtumbleweed\Phpxe\Assembly\AssemblyLoader::IsValidName($name), $name);
    }

    /**
     * <a {attr}="{url}">: when the attribute's name comes from a variable too, the page can't know at compile time
     * whether it is a URL, so the pair is checked when it runs: a name that turns out to be href/src/... gets the same
     * URL check as <a href="{url}">, any other name is written as it is.
     */
    public function testDynamicallyNamedUrlAttributesAreChecked(): void
    {
        $unsafe = \Acidtumbleweed\Phpxe\Assembly\Native\Runtime::UNSAFE_URL;
        $this->assertSame("<a href=\"$unsafe\">t</a>", $this->Render('<a {attr}="{url}">t</a>', ['attr' => 'href', 'url' => 'javascript:alert(1)']));
        $this->assertSame("<a HREF=\"$unsafe\">t</a>", $this->Render('<a {attr}="{url}">t</a>', ['attr' => 'HREF', 'url' => 'javascript:alert(1)']));
        // Template text and the value are checked as one URL, as for a static name.
        $this->assertSame("<a href=\"$unsafe\">t</a>", $this->Render('<a {attr}="java{url}">t</a>', ['attr' => 'href', 'url' => 'script:1']));
        $this->assertSame('<a href="/x/1">t</a>', $this->Render('<a {attr}="/x/{url}">t</a>', ['attr' => 'href', 'url' => '1']));
        $this->assertSame('<a href="/ok">t</a>', $this->Render('<a {attr}="{url}">t</a>', ['attr' => 'href', 'url' => '/ok']));
        $this->assertSame('<a title="javascript:alert(1)">t</a>', $this->Render('<a {attr}="{url}">t</a>', ['attr' => 'title', 'url' => 'javascript:alert(1)']));
        $this->assertSame("<a href='$unsafe'>t</a>", $this->Render("<a {attr}='{url}'>t</a>", ['attr' => 'href', 'url' => 'javascript:1']));
        $this->assertSame("<object data=\"$unsafe\"></object>", $this->Render('<object {attr}="{url}"></object>', ['attr' => 'data', 'url' => 'javascript:1']));
        $this->assertSame('<p data="javascript:1"></p>', $this->Render('<p {attr}="{url}"></p>', ['attr' => 'data', 'url' => 'javascript:1']));
        // The name is still checked, and a static value needs no URL check.
        $this->assertSame('<a href="javascript:void(0)">t</a>', $this->Render('<a {attr}="javascript:void(0)">t</a>', ['attr' => 'href']));
        $this->assertSame('<a data-x="&lt;b&gt;">t</a>', $this->Render('<a {attr}="{v}">t</a>', ['attr' => 'data-x', 'v' => '<b>']));
        try
        {
            $this->Render('<a {attr}="{url}">t</a>', ['attr' => 'href onclick=x', 'url' => '/']);
            $this->fail('A name with a space got through.');
        }
        catch (\Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException $e)
        {
            $this->assertStringContainsString('An attribute name can not contain', $e->getMessage());
        }
        try
        {
            $this->Render('<iframe {attr}="{v}"></iframe>', ['attr' => 'srcdoc', 'v' => '<script>']);
            $this->fail('srcdoc from a variable got through.');
        }
        catch (\Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException $e)
        {
            $this->assertStringContainsString('srcdoc', $e->getMessage());
        }
    }

    /** srcdoc holds a whole HTML document, which escaping can't make safe, so a variable there is a compile error. */
    public function testSrcdocRefusesVariables(): void
    {
        $this->assertSame('<iframe srcdoc="<p>fixed</p>"></iframe>', $this->Render('<iframe srcdoc="<p>fixed</p>"></iframe>'));
        $this->expectException(\Acidtumbleweed\Phpxe\Compiler\CompileException::class);
        $this->expectExceptionMessage('srcdoc="..." can not take a variable');
        $this->compiler->Compile('<iframe srcdoc="{html}"></iframe>');
    }

    /** Compiling in memory never reads a folder on disk (the system's temporary folder is shared on a server). */
    public function testInMemoryLoaderNeverTouchesTheDisk(): void
    {
        $loader = $this->compiler->Loader();
        $this->assertSame('', $loader->Root());
        $this->compiler->Compile('<card title="x">y</card>');
        $this->assertStringContainsString('<h2>x</h2>', $this->compiler->Compile('<card title="x">y</card>')->CreateContext($this->compiler->Loader())->Render());
        try
        {
            $loader->Load('index');
            $this->fail('An unregistered name loaded from somewhere.');
        }
        catch (\Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException $e)
        {
            $this->assertStringContainsString("isn't registered with this in-memory loader", $e->getMessage());
        }
    }

    /**
     * A serialized (.pxe) assembly may only create the classes an assembly is made of. A file naming any other
     * class is refused before unserialize() creates anything, so a tampered build file can't instantiate arbitrary
     * classes. A missing assembly's message names the assembly, not the server's folder.
     */
    public function testSerializedAssembliesOnlyCreateAssemblyClasses(): void
    {
        $out = self::TempDir();
        $pages = self::TempDir();
        file_put_contents("$pages/index.html", '<p><{a}></p><card title="t">x</card>');
        $config = CompilerConfiguration::FromArray(['componentDirectory' => __DIR__ . '/Fixtures/components', 'embedComponents' => false]);
        (new Compiler($config))->Build($pages, $out, new SerializedExporter());
        $loader = new AssemblyLoader($out, new SerializedImporter());
        $this->assertStringContainsString('<p>hi</p><section class="card ">', $loader->Context('index')->Set('a', 'hi')->Render());

        $this->assertTrue(SerializedImporter::IsAllowed(\Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\HtmlInstruction::class));
        $this->assertTrue(SerializedImporter::IsAllowed(\Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable::class));
        $this->assertFalse(SerializedImporter::IsAllowed(\stdClass::class));
        $this->assertFalse(SerializedImporter::IsAllowed(\DateTime::class));
        $this->assertFalse(SerializedImporter::IsAllowed(Compiler::class));

        $evil = (object)['x' => 1];
        file_put_contents("$out/evil.pxe", gzencode(serialize([new Assembly([]), $evil])));
        try
        {
            $loader->Load('evil');
            $this->fail('A foreign class was unserialized.');
        }
        catch (\Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException $e)
        {
            $this->assertStringContainsString("evil.pxe isn't an assembly: it contains the class 'stdClass'", $e->getMessage());
        }

        try
        {
            $loader->Load('missing');
            $this->fail('A missing assembly loaded.');
        }
        catch (\Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException $e)
        {
            $this->assertSame("Failed to load assembly 'missing': the build folder has no file for it. Has the site been built?", $e->getMessage());
            $this->assertStringNotContainsString($out, $e->getMessage());
        }
    }

    /** A global a component class sets while rendering is seen by what renders after it, in both execution modes. */
    public function testGlobalsSetMidRenderAreSeenByLaterComponents(): void
    {
        $dir = self::TempDir();
        file_put_contents("$dir/notice.html", '<p>{notice}</p>');
        $config = CompilerConfiguration::FromArray([
            'componentDirectory' => $dir,
            'embedComponents' => true,
            'components' => ['announcer' => \Acidtumbleweed\Phpxe\Tests\Fixtures\Announcer::class],
        ]);
        $this->compiler = new Compiler($config);
        $this->assertSame('<p>before</p><i>said</i><p>hello</p>', $this->Render('<notice /><announcer text="hello" /><notice />', ['notice' => 'before']));
        $this->assertSame('<i>said</i><p>late</p>', $this->Render('<announcer text="late" /><notice />'));
    }

    /** A UTF-8 byte order mark at the start of a template (some Windows editors add one) is not part of the page. */
    public function testByteOrderMarkIsDropped(): void
    {
        $this->assertSame('<p>hi</p>', $this->Render("\xEF\xBB\xBF<p>hi</p>"));
        $this->assertSame('<p>hi</p>', $this->Render("\xEF\xBB\xBF<p>{a}</p>", ['a' => 'hi']));
        $dir = self::TempDir();
        file_put_contents("$dir/bom-card.html", "\xEF\xBB\xBF<b>{title}</b>");
        $this->compiler = new Compiler($this->Configuration()->DiscoverComponents($dir, true));
        $this->assertSame('<b>T</b>', $this->Render('<bom-card title="T" />'));
    }
}
