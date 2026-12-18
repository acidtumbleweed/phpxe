<?php

namespace Acidtumbleweed\Phpxe\Tests;

use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable;

final class RuntimeTest extends TestCase
{
    // region Variables and indexing

    public function testVariablesAreEscaped(): void
    {
        $html = $this->Render('<p title="{t}"><{t}></p>', ['t' => '"<b>" & \'x\'']);
        $this->assertSame('<p title="&quot;&lt;b&gt;&quot; &amp; &apos;x&apos;">&quot;&lt;b&gt;&quot; &amp; &apos;x&apos;</p>', $html);
    }

    public function testHtmlVariablesAreTrusted(): void
    {
        $this->assertSame('<div><b>hi</b></div>', $this->Render('<div><{body}></div>', ['body' => new HtmlVariable('<b>hi</b>')]));
    }

    public function testFalsyValuesRender(): void
    {
        $this->assertSame('0|0|false|', $this->Render('<{i}>|<{f}>|<{b}>|<{s}>', ['i' => 0, 'f' => 0.0, 'b' => false, 's' => '']));
    }

    public function testIndexing(): void
    {
        $user = ['name' => 'Ann', 'tags' => ['a', 'b'], 'address' => (object)['city' => 'Phoenix'], 'first name' => 'A'];
        $html = $this->Render('<{user[name]}> <{user[tags][1]}> <{user[address][city]}> <{user[first name]}>', ['user' => $user]);
        $this->assertSame('Ann b Phoenix A', $html);
    }

    public function testIndexingArrayAccess(): void
    {
        $this->assertSame('v', $this->Render('<{map[k]}>', ['map' => new \ArrayObject(['k' => 'v'])]));
    }

    public function testInputsInsideAttributeValues(): void
    {
        $this->assertSame('<a href="/post/7?ref=home" class="btn  primary">x</a>', $this->Render('<a href="/post/{post[id]}?ref={ref}" class="btn  {theme}">x</a>', ['post' => ['id' => 7], 'ref' => 'home', 'theme' => 'primary']));
    }

    public function testOptionalVariables(): void
    {
        $this->assertSame('<p class="a ">[]</p>', $this->Render('<p class="a {extra?}">[<{missing?}><{user[nope]?}>]</p>', ['user' => []]));
    }

    public function testUndefinedVariableFailsWithoutPartialOutput(): void
    {
        $ctx = $this->Context('<p>before</p><{missing}>');
        ob_start();
        try
        {
            $ctx->Render();
            $this->fail('Expected an exception');
        }
        catch (AssemblyException $e)
        {
            $this->assertSame('Undefined variable {missing} (test:1:14). Set it, or write {missing?} where it may be missing.', $e->getMessage());
        }
        $this->assertSame('', ob_get_clean());
    }

    public function testUndefinedIndexNamesThePath(): void
    {
        $this->expectExceptionMessage('Undefined index {user[address][zip]} (test:1:1)');
        $this->Render('<{user[address][zip]}>', ['user' => ['address' => ['city' => 'x']]]);
    }

    /** Runtime errors say where the variable is written: the template and its line and column. */
    public function testUndefinedVariablesAreLocated(): void
    {
        foreach ([
            "<h1>Hi</h1>\n<p>\n  Dear {who},\n</p>" => '(test:3:8)',
            "<p>{a} and\n {b}</p>" => '(test:2:2)',
            '<a href="/u/{user[id]}">x</a>' => '(test:1:1)',
        ] as $source => $where)
        {
            try
            {
                $this->Render($source, ['a' => 1, 'user' => []]);
                $this->fail("No error for $source");
            }
            catch (AssemblyException $e)
            {
                $this->assertStringContainsString($where, $e->getMessage(), $source);
            }
        }

        // Inside a component: its template file.
        $this->WithComponents(['note-box' => "<div>\n{body}</div>"]);
        $this->expectExceptionMessageMatches('/Undefined variable \{body\} \(phpxe-test-\w+\/note-box\.html:2:1\)/');
        $this->Render('<note-box />');
    }

    /** Declared defaults: an unset variable takes its default; undeclared names stay strict. */
    public function testDeclaredDefaults(): void
    {
        $this->compiler = new \Acidtumbleweed\Phpxe\Compiler\Compiler($this->Configuration()->SetDefaults(['comments' => '', 'site' => ['name' => 'X'], 'n' => 0]));
        $this->assertSame('<p>[] X 0</p>', $this->Render('<p>[{comments}] {site[name]} {n}</p>'));
        $this->assertSame('<p>[c] Y 0</p>', $this->Render('<p>[{comments}] {site[name]} {n}</p>', ['comments' => 'c', 'site' => ['name' => 'Y']]));
        $this->assertSame('none', $this->Render('<if cond="{n}">some<else />none</if>'));
        $this->expectExceptionMessage('Undefined variable {other}');
        $this->Render('{comments}{other}');
    }

    public function testDefaultsMustBePlainValues(): void
    {
        $this->expectException(\Acidtumbleweed\Phpxe\Compiler\CompileException::class);
        (new \Acidtumbleweed\Phpxe\Compiler\CompilerConfiguration())->SetDefaults(['x' => new \stdClass()]);
    }

    /** \{name} prints {name}; a backslash before anything else stays as written. */
    public function testEscapedBraces(): void
    {
        $this->assertSame('<p>{name} x \\{ not } a\\b</p>', $this->Render('<p>\\{name} {name} \\{ not } a\\b</p>', ['name' => 'x']));
        $this->assertSame('<a title="{name} x">t</a>', $this->Render('<a title="\\{name} {name}">t</a>', ['name' => 'x']));
        $this->assertSame('<a title="{name}">t</a>', $this->Render('<a title="\\{name}">t</a>'));
    }

    /** {name?[key]} is read as {name[key]?}. */
    public function testOptionalMarkBeforeTheIndex(): void
    {
        $this->assertSame('<p>[][b]</p>', $this->Render('<p>[{user?[name]}][{post?[t]}]</p>', ['post' => ['t' => 'b']]));
    }

    public function testTextInterpolation(): void
    {
        $this->assertSame('<p>Hello, Ann! You have 0 messages.</p>', $this->Render('<p>Hello, {user[name]}! You have {count} messages.</p>', ['user' => ['name' => 'Ann'], 'count' => 0]));
    }

    public function testTextThatIsNotInterpolated(): void
    {
        $source = "<!-- {name} --><script>if (a) {name()} let o = {name};</script><style>p {name: x}</style>"
            . "<pre>{ \"name\": 1 } (see, this) &#123;name} {not valid!}</pre>";
        $this->assertSame($source, $this->Render($source));
    }

    public function testDynamicElementNames(): void
    {
        $this->assertSame('<h2 class="t">x</h2>', $this->Render('<{tag} class="t">x</{tag}>', ['tag' => 'h2']));
    }

    // endregion

    // region Conditionals

    public function testConditions(): void
    {
        $source = '<if cond="{loggedIn}">in<else />out</if>|<if not cond="{count}">none</if>';
        $this->assertSame('out|none', $this->Render($source));
        $this->assertSame('in|', $this->Render($source, ['loggedIn' => true, 'count' => 3]));
        $this->assertSame('in|none', $this->Render($source, ['loggedIn' => 'yes', 'count' => 0]));
    }

    public function testTruthiness(): void
    {
        $source = '<if cond="{v}">T<else />F</if>';
        foreach ([[true, 'T'], [false, 'F'], [1, 'T'], [0, 'F'], ['0', 'T'], ['', 'F'], [[], 'F'], [[1], 'T'], [new \ArrayObject(), 'F']] as [$value, $expected])
            $this->assertSame($expected, $this->Render($source, ['v' => $value]), var_export($value, true));
    }

    public function testElseIfChains(): void
    {
        $source = '<if cond="{n}" gt="10">big<elseif cond="{n}" gt="0" />small<elseif cond="{n}" eq="0" />zero<else />negative</if>';
        $this->assertSame('big', $this->Render($source, ['n' => 11]));
        $this->assertSame('small', $this->Render($source, ['n' => 5]));
        $this->assertSame('zero', $this->Render($source, ['n' => 0]));
        $this->assertSame('negative', $this->Render($source, ['n' => -1]));
    }

    public function testComparisons(): void
    {
        $nav = '<if cond="{page}" eq="home"><a class="active">Home</a><else /><a>Home</a></if>';
        $this->assertSame('<a class="active">Home</a>', $this->Render($nav, ['page' => 'home']));
        $this->assertSame('<a>Home</a>', $this->Render($nav, ['page' => 'blog']));

        $this->assertSame('yes', $this->Render('<if cond="{a}" eq="{b}">yes</if>', ['a' => 3, 'b' => '3']));
        $this->assertSame('yes', $this->Render('<if cond="{a}" lte="10">yes</if>', ['a' => 10]));
        $this->assertSame('yes', $this->Render('<if cond="{a}" lt="10">yes</if>', ['a' => 9.5]));
        $this->assertSame('yes', $this->Render('<if cond="{a}" gte="b">yes</if>', ['a' => 'b']));
        $this->assertSame('yes', $this->Render('<if not cond="{a}" eq="x">yes</if>', ['a' => 'y']));
        $this->assertSame('yes', $this->Render('<if cond="{flag}" eq="true">yes</if>', ['flag' => true]));
        $this->assertSame('', $this->Render('<if cond="{missing}" eq="">yes</if>'));
    }

    // endregion

    // region Loops

    public function testForEach(): void
    {
        $source = '<foreach collection="{posts}" as="post" key="i"><is_first>[</is_first><{i}>:<a href="/p/{post[id]}"><{post[title]}></a><is_last not>, </is_last><is_at index="1">*</is_at><is_last>]</is_last></foreach>';
        $posts = [['id' => 1, 'title' => 'One'], ['id' => 2, 'title' => 'Two'], (object)['id' => 3, 'title' => 'Three']];
        $this->assertSame('[0:<a href="/p/1">One</a>, 1:<a href="/p/2">Two</a>, *2:<a href="/p/3">Three</a>]', $this->Render($source, ['posts' => $posts]));
    }

    public function testForEachElse(): void
    {
        $source = '<foreach collection="{posts}" as="p"><{p}><else />No posts</foreach>';
        $this->assertSame('No posts', $this->Render($source, ['posts' => []]));
        $this->assertSame('ab', $this->Render($source, ['posts' => ['a', 'b']]));
        $this->assertSame('No posts', $this->Render('<foreach collection="{posts?}" as="p">x<else />No posts</foreach>'));
    }

    public function testForEachOverTraversablesAndMaps(): void
    {
        $generator = (function () { yield 'x' => 1; yield 'y' => 2; })();
        $this->assertSame('x=1 y=2 ', $this->Render('<foreach collection="{g}" as="v" key="k"><{k}>=<{v}> </foreach>', ['g' => $generator]));
    }

    /** A generator may yield the same key twice (or an object as a key): every item still loops, and the count is right. */
    public function testForEachKeepsEveryItemOfAGeneratorWithRepeatedKeys(): void
    {
        $generator = (function () { yield 'a' => 1; yield 'a' => 2; yield 'b' => 3; })();
        $source = '<foreach collection="{g}" as="v" key="k"><{k}>=<{v}><is_last not>,</is_last></foreach>';
        $this->assertSame('a=1,a=2,b=3', $this->Render($source, ['g' => $generator]));

        $key = new \stdClass();
        $key->name = 'obj';
        $generator = (function () use ($key) { yield $key => 'first'; yield 2 => 'second'; })();
        $this->assertSame('first,second', $this->Render('<foreach collection="{g}" as="v"><{v}><is_last not>,</is_last></foreach>', ['g' => $generator]));
    }

    public function testNestedLoopsAndIndexedCollections(): void
    {
        $user = ['groups' => [['name' => 'A', 'members' => ['x', 'y']], ['name' => 'B', 'members' => ['z']]]];
        $source = '<foreach collection="{user[groups]}" as="group"><{group[name]}>(<foreach collection="{group[members]}" as="m"><{m}><is_last not>,</is_last></foreach>)</foreach>';
        $this->assertSame('A(x,y)B(z)', $this->Render($source, ['user' => $user]));
    }

    public function testLoopVariablesShadowAndRestore(): void
    {
        $this->assertSame('outer-a-b-outer', $this->Render('<{x}>-<foreach collection="{list}" as="x"><{x}>-</foreach><{x}>', ['x' => 'outer', 'list' => ['a', 'b']]));
    }

    public function testNotIterable(): void
    {
        $this->expectExceptionMessage('<foreach> can only loop over an array or Traversable, got string.');
        $this->Render('<foreach collection="{s}" as="x"></foreach>', ['s' => 'abc']);
    }

    public function testCursorOutsideLoop(): void
    {
        $this->expectExceptionMessage('must be used inside a <foreach>');
        $this->Render('<is_first>x</is_first>');
    }

    // endregion

    // region Components

    public function testComponentAttributesAreVariables(): void
    {
        $html = $this->Render('<card title="Hi {name}" class="wide"><p><{name}></p></card>', ['name' => 'Ann']);
        $this->assertSame("<section class=\"card wide\">\n  <h2>Hi Ann</h2>\n  <p>Ann</p>\n</section>", $html);
    }

    public function testComponentAttributesKeepTheirType(): void
    {
        $this->WithComponents(['stock' => '<if cond="{count}" gt="0">In stock (<{count}>)<else />Sold out</if>|<{item[name]}>']);
        $this->assertSame('In stock (3)|Pen', $this->Render('<stock count="3" item="{product}" />', ['product' => ['name' => 'Pen']]));
        $this->assertSame('Sold out|Pen', $this->Render('<stock count="{n}" item="{product}" />', ['n' => 0, 'product' => ['name' => 'Pen']]));
    }

    public function testComponentsInLoops(): void
    {
        $this->WithComponents(['item' => '<if cond="{featured?}"><li class="hot"><{label}></li><else /><li><{label}></li></if>']);
        $source = '<ul><foreach collection="{rows}" as="row"><item label="{row[name]}" featured="{row[hot]}" /></foreach></ul>';
        $rows = [['name' => 'a', 'hot' => true], ['name' => 'b', 'hot' => false]];
        $this->assertSame('<ul><li class="hot">a</li><li>b</li></ul>', $this->Render($source, ['rows' => $rows]));
    }

    public function testComponentTemplatesCanLoopOverAttributes(): void
    {
        $this->WithComponents(['menu' => '<nav><foreach collection="{links}" as="link"><if cond="{link[url]}" eq="{current}"><b><{link[text]}></b><else /><a href="{link[url]}"><{link[text]}></a></if></foreach></nav>']);
        $links = [['url' => '/', 'text' => 'Home'], ['url' => '/blog', 'text' => 'Blog']];
        $this->assertSame('<nav><a href="/">Home</a><b>Blog</b></nav>', $this->Render('<menu links="{nav}" current="/blog" />', ['nav' => $links]));
    }

    public function testScopingIsLexical(): void
    {
        // The template can't see the caller's loop variable, but the caller's children can.
        $this->WithComponents(['wrap' => '[<children />|<{row?}>]']);
        $html = $this->Render('<foreach collection="{rows}" as="row"><wrap><{row}></wrap></foreach>', ['rows' => ['a', 'b']]);
        $this->assertSame('[a|][b|]', $html);
    }

    public function testComponentAttributesShadowGlobalsOnlyInsideTheComponent(): void
    {
        $this->WithComponents(['hello' => '<{name}>']);
        $this->assertSame('inner|outer|outer', $this->Render('<hello name="inner" />|<{name}>|<hello name="{name}" />', ['name' => 'outer']));
    }

    public function testChildrenSeeTheCallersScope(): void
    {
        $this->WithComponents(['box' => '<div class="{kind}"><children /></div>']);
        $html = $this->Render('<box kind="outer"><{kind?}><box kind="inner"><{kind?}></box></box>', ['kind' => 'page']);
        $this->assertSame('<div class="outer">page<div class="inner">page</div></div>', $html);
    }

    public function testNamedSlots(): void
    {
        $this->WithComponents(['page' => '<head><title><{title}></title><children slot="head" /></head><body><children /></body><footer><children slot="footer" /></footer>']);
        $source = '<page title="T"><slot name="head"><link rel="x"></slot><p>Body <{who}></p><slot name="footer">Bye <{who}></slot></page>';
        $this->assertSame('<head><title>T</title><link rel="x"></head><body><p>Body me</p></body><footer>Bye me</footer>', $this->Render($source, ['who' => 'me']));
        $this->assertSame('<head><title>T</title></head><body>x</body><footer></footer>', $this->Render('<page title="T">x</page>'));
    }

    public function testChildrenLevels(): void
    {
        // Inside inner's template, level 0 is inner's own children and level 1 is the children of the component
        // whose template invoked inner (outer).
        $this->WithComponents(['outer' => '<inner>[mine]</inner>', 'inner' => '(<children />|<children level="1" />)']);
        $this->assertSame('([mine]|content)', $this->Render('<outer>content</outer>'));
    }

    public function testNestedComponentsUseTheirOwnRegistries(): void
    {
        $html = $this->Render('<greeting name="A" /><card title="t"><badge tone="ok"><greeting name="B" /></badge></card>');
        $this->assertStringContainsString('<p class="greeting">Hello, A!</p>', $html);
        $this->assertStringContainsString('<span class="badge ok"><p class="greeting">Hello, B!</p></span>', $html);
    }

    public function testRestSpreadsTheAttributesTheTemplateDoesNotUse(): void
    {
        $this->WithComponents(['ui-button' => '<button class="btn {variant?}" {...rest}>{label}</button>']);
        $html = $this->Render('<ui-button label="Go" variant="primary" type="submit" data-x="{x}" disabled hidden="{no}" />', ['x' => '"q"', 'no' => false]);
        $this->assertSame('<button class="btn primary" type="submit" data-x="&quot;q&quot;" disabled>Go</button>', $html);
    }

    public function testSpreadAllAttributes(): void
    {
        $this->WithComponents(['field' => '<input {...attributes}><if cond="{attributes[required]?}">*</if>']);
        $this->assertSame('<input name="email" required>*', $this->Render('<field name="email" required />'));
        $this->assertSame('<input>', $this->Render('<field />'));
    }

    public function testSpreadAnyMap(): void
    {
        $html = $this->Render('<a href="/" {...link[html]}>x</a>', ['link' => ['html' => ['target' => '_blank', 'rel' => ['noopener', 'noreferrer'], 'download' => true]]]);
        $this->assertSame('<a href="/" target="_blank" rel="noopener noreferrer" download>x</a>', $html);
    }

    public function testRestOutsideComponentFails(): void
    {
        $this->expectExceptionMessage('{...rest} and {...attributes} can only be used inside a component template.');
        $this->Render('<p {...rest}></p>');
    }

    public function testRuntimeComponentProcess(): void
    {
        $this->assertSame('<p class="greeting">Hello, stranger!</p>', $this->Render('<greeting />'));
        $this->assertSame('', $this->Render('<greeting name="x" hidden />'));
    }

    public function testComponentLocalsDoNotLeak(): void
    {
        $this->expectExceptionMessage('Undefined variable {Message} (test:1:13)');
        $this->Render('<greeting /><{Message}>');
    }

    public function testChildrenOutsideComponentFails(): void
    {
        $this->expectExceptionMessage('<children /> was used outside of a component template.');
        $this->Render('<children />');
    }

    // endregion

    public function testAssemblyIsReusableAcrossContexts(): void
    {
        $assembly = $this->compiler->Compile('<{a}>');
        $this->assertSame('1', $assembly->CreateContext()->Set('a', 1)->Render());
        $this->assertSame('2', $assembly->CreateContext()->Set('a', 2)->Render());
    }
}
