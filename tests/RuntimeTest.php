<?php

namespace Acidtumbleweed\Phpxe\Tests;

use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable;

final class RuntimeTest extends TestCase
{
    public function testVariablesAreEscaped(): void
    {
        $html = $this->Render('<p title="[T]"><[T]></p>', ['T' => '"<b>" & \'x\'']);
        $this->assertSame('<p title="&quot;&lt;b&gt;&quot; &amp; &apos;x&apos;">&quot;&lt;b&gt;&quot; &amp; &apos;x&apos;</p>', $html);
    }

    public function testHtmlVariablesAreTrusted(): void
    {
        $this->assertSame('<div><b>hi</b></div>', $this->Render('<div><[Body]></div>', ['Body' => new HtmlVariable('<b>hi</b>')]));
    }

    public function testFalsyValuesRender(): void
    {
        $this->assertSame('0|0|false|', $this->Render('<[I]>|<[F]>|<[B]>|<[S]>', ['I' => 0, 'F' => 0.0, 'B' => false, 'S' => '']));
    }

    public function testUndefinedVariableFailsWithoutPartialOutput(): void
    {
        $ctx = $this->Context('<p>before</p><[Missing]>');
        ob_start();
        try
        {
            $ctx->Render();
            $this->fail('Expected an exception');
        }
        catch (AssemblyException $e)
        {
            $this->assertSame("Undefined variable 'Missing'.", $e->getMessage());
        }
        $this->assertSame('', ob_get_clean());
    }

    public function testConditions(): void
    {
        $source = '<if cond="LoggedIn">in</if><if not cond="LoggedIn">out</if><if cond="[Count]">has</if>';
        $this->assertSame('out', $this->Render($source));
        $this->assertSame('inhas', $this->Render($source, ['LoggedIn' => true, 'Count' => 3]));
        $this->assertSame('in', $this->Render($source, ['LoggedIn' => 'yes', 'Count' => 0]));
    }

    public function testForEachWithCursorConditions(): void
    {
        $source = '<foreach collection="posts"><is_first>[</is_first><a href="/p/{id}"><{title}></a><is_last not>, </is_last><is_at index="1">*</is_at><is_last>]</is_last></foreach>';
        $rows = [['id' => 1, 'title' => 'One'], ['id' => 2, 'title' => 'Two'], (object)['id' => 3, 'title' => 'Three']];
        $this->assertSame('[<a href="/p/1">One</a>, <a href="/p/2">Two</a>, *<a href="/p/3">Three</a>]', $this->Render($source, [], ['posts' => $rows]));
    }

    public function testEmptyAndScalarCollections(): void
    {
        $this->assertSame('', $this->Render('<foreach collection="x">never</foreach>', [], ['x' => []]));
        $this->assertSame('a b ', $this->Render('<foreach collection="x"><{.}> </foreach>', [], ['x' => new \ArrayIterator(['a', 'b'])]));
    }

    public function testMissingCollectionFails(): void
    {
        $this->expectExceptionMessage("Collection 'nope' has not been registered.");
        $this->Render('<foreach collection="nope"></foreach>');
    }

    public function testVariableGroupsFallBackToOuterScopes(): void
    {
        $ctx = $this->Context('<vars path="user/address"><[City]>, <[Site]></vars>');
        $ctx->Set('Site', 'phpxe');
        $ctx->Globals()->Group('user')->Group('address')->Set('City', 'Phoenix');
        $this->assertSame('Phoenix, phpxe', $ctx->Render());
    }

    public function testComponentWithChildrenAndAttributes(): void
    {
        $html = $this->Render('<card title="Hi [Name]" class="wide"><p><[Name]></p></card>', ['Name' => 'Ann']);
        $this->assertSame("<section class=\"card wide\">\n  <h2>Hi Ann</h2>\n  <p>Ann</p>\n</section>", $html);
    }

    public function testNestedComponentsUseTheirOwnRegistries(): void
    {
        // card's template has no components; badge is nested in card's children (caller's registry) and greeting
        // is nested inside badge's children. Each lives in a different registry slot.
        $html = $this->Render('<greeting name="A" /><card title="t"><badge tone="ok"><greeting name="B" /></badge></card>');
        $this->assertStringContainsString('<p class="greeting">Hello, A!</p>', $html);
        $this->assertStringContainsString('<span class="badge ok"><p class="greeting">Hello, B!</p></span>', $html);
    }

    public function testAttributesPassThroughNestedComponents(): void
    {
        $dir = self::TempDir();
        file_put_contents("$dir/outer.html", '<card title="(heading)" class="outer"><(body)></card>');
        $config = $this->Configuration()->DiscoverComponents($dir, true);
        $this->compiler = new \Acidtumbleweed\Phpxe\Compiler\Compiler($config);

        $html = $this->Render('<outer heading="H" body="[B]" />', ['B' => 'b&b']);
        $this->assertStringContainsString('<h2>H</h2>', $html);
        $this->assertStringContainsString('b&amp;b', $html);
    }

    public function testAllAttributesInput(): void
    {
        $dir = self::TempDir();
        file_put_contents("$dir/btn.html", '<button (* - label)><(label)></button>');
        $this->compiler = new \Acidtumbleweed\Phpxe\Compiler\Compiler($this->Configuration()->DiscoverComponents($dir, true));

        $html = $this->Render('<btn label="Go" type="submit" data-x="[X]" disabled />', ['X' => '"q"']);
        $this->assertSame('<button type="submit" data-x="&quot;q&quot;" disabled>Go</button>', $html);
    }

    public function testRuntimeComponentProcess(): void
    {
        $this->assertSame('<p class="greeting">Hello, stranger!</p>', $this->Render('<greeting />'));
        $this->assertSame('', $this->Render('<greeting name="x" hidden />'));
    }

    public function testComponentLocalsDoNotLeak(): void
    {
        $this->expectExceptionMessage("Undefined variable 'Message'.");
        $this->Render('<greeting /><[Message]>');
    }

    public function testChildrenOutsideComponentFails(): void
    {
        $this->expectExceptionMessage('<children /> was used outside of a component template.');
        $this->Render('<children />');
    }

    public function testAssemblyIsReusableAcrossContexts(): void
    {
        $assembly = $this->compiler->Compile('<[A]>');
        $this->assertSame('1', $assembly->CreateContext()->Set('A', 1)->Render());
        $this->assertSame('2', $assembly->CreateContext()->Set('A', 2)->Render());
    }
}
