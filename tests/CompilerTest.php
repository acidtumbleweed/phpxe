<?php

namespace Acidtumbleweed\Phpxe\Tests;

use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\HtmlInstruction;
use Acidtumbleweed\Phpxe\Compiler\CompileException;
use Acidtumbleweed\Phpxe\Compiler\Compiler;
use Acidtumbleweed\Phpxe\Compiler\CompilerConfiguration;
use Acidtumbleweed\Phpxe\Compiler\Component\ComponentDefinition;
use Acidtumbleweed\Phpxe\Tests\Fixtures\Badge;
use Acidtumbleweed\Phpxe\Tests\Fixtures\Greeting;
use Acidtumbleweed\Phpxe\Tests\Fixtures\GreetingCompiler;
use PHPUnit\Framework\Attributes\DataProvider;

final class CompilerTest extends TestCase
{
    public function testStaticMarkupCompilesToOneInstructionAndKeepsFormatting(): void
    {
        $source = "<div  class='a'>\n  <p>Hi</p>\n</div>";
        $assembly = $this->compiler->Compile($source);
        $this->assertCount(1, $assembly->Instructions());
        $this->assertSame([$source], $assembly->Instructions()[0]->Segments());
    }

    public function testInputsAreSplicedIntoTheSurroundingMarkup(): void
    {
        $instruction = $this->compiler->Compile('<p>Hi <{name}>!</p>')->Instructions()[0];
        $this->assertInstanceOf(HtmlInstruction::class, $instruction);
        $this->assertCount(3, $instruction->Segments());
    }

    public function testRuntimeClassIsTheNearestNonCompilerAncestor(): void
    {
        $this->assertSame(Greeting::class, ComponentDefinition::RuntimeClassOf(GreetingCompiler::class));
        $this->assertSame(Badge::class, ComponentDefinition::RuntimeClassOf(Badge::class));
    }

    public function testCompiledAssembliesReferenceNoCompilerClasses(): void
    {
        $assembly = $this->compiler->Compile('<greeting name="x" /><badge tone="ok">b</badge><card title="t">c</card><if cond="{a}">a<else />b</if>');
        $serialized = serialize($assembly);
        $this->assertStringNotContainsString('Phpxe\\Compiler', $serialized);
        $this->assertStringNotContainsString('Phpxe\\Parser', $serialized);
        $this->assertStringNotContainsString('GreetingCompiler', $serialized);
    }

    public function testComponentTemplatesAreCompiledOnce(): void
    {
        $this->compiler->Compile('<card title="a">x</card>');
        $first = $this->compiler->CompiledComponents()['card'];
        $this->compiler->Compile('<card title="b">y</card>');
        $this->assertSame($first, $this->compiler->CompiledComponents()['card']);
    }

    public function testRecursiveComponentsAreReported(): void
    {
        $dir = self::TempDir();
        file_put_contents("$dir/a.html", '<b-comp />');
        file_put_contents("$dir/b-comp.html", '<a />');
        $compiler = new Compiler((new CompilerConfiguration())->DiscoverComponents($dir));

        $this->expectException(CompileException::class);
        $this->expectExceptionMessage('Component <a> uses itself (a -> b-comp -> a)');
        $compiler->Compile('<a />');
    }

    public function testHtmlEndTagsDoNotNeedToMatch(): void
    {
        $this->assertSame('<ul><li>a<li>b</ul><br>', $this->Render('<ul><li>a<li>b</ul><br>'));
    }

    public static function Errors(): array
    {
        return [
            'mismatched end tag' => ['<if cond="{a}"> <foreach collection="{x}" as="y"></if>', '</if> found, but <foreach> (opened at 1:17) is still open (test:1:50)'],
            'unclosed' => ['<if cond="{a}">', '<if> is never closed (test:1:1)'],
            'stray end tag' => ['</foreach>', '</foreach> has no matching <foreach>'],
            'static condition' => ['<if cond="loggedIn">x</if>', '<if> needs a variable in cond="...", e.g. <if cond="{loggedIn}">'],
            'two operators' => ['<if cond="{a}" eq="1" gt="2">x</if>', '<if> can only use one of eq, gt, gte, lt, lte'],
            'self-closing if' => ['<if cond="{a}" />', '<if> needs content and a closing </if>'],
            'foreach without as' => ['<foreach collection="{posts}">x</foreach>', '<foreach> requires a as="..." attribute'],
            'foreach dynamic as' => ['<foreach collection="{posts}" as="{x}">x</foreach>', 'as="..." must be a plain name'],
            'foreach static collection' => ['<foreach collection="posts" as="p">x</foreach>', 'needs a variable in collection="..."'],
            'else outside if' => ['<p><else /></p>', '<else /> must be directly inside an <if> or <foreach>'],
            'else not self-closing' => ['<if cond="{a}">x<else>y</else></if>', '<else> separates branches and must be written as <else />'],
            'two elses' => ['<if cond="{a}">x<else />y<else />z</if>', 'Only one <else /> is allowed here'],
            'elseif after else' => ['<if cond="{a}">x<else />y<elseif cond="{b}" />z</if>', '<elseif /> can not follow <else />'],
            'slot outside component' => ['<slot name="x">y</slot>', '<slot> must be directly inside a component'],
            'children with content' => ['<children>x</children>', '<children> can not have content'],
            'spread in text' => ['<p>{...rest}</p>', "{...rest} spreads attributes, so it can only be used in an element's attribute list"],
            'spread in value' => ['<p class="{...rest}"></p>', "{...rest} spreads attributes, so it can only be used in an element's attribute list"],
        ];
    }

    #[DataProvider('Errors')]
    public function testCompileErrors(string $source, string $message): void
    {
        $this->expectException(CompileException::class);
        $this->expectExceptionMessage($message);
        $this->compiler->Compile($source, 'test');
    }
}
