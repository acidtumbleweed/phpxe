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
        $assembly = $this->compiler->Compile('<p>Hi <[Name]>!</p>');
        $instruction = $assembly->Instructions()[0];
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
        $assembly = $this->compiler->Compile('<greeting name="x" /><badge tone="ok">b</badge><card title="t">c</card><if cond="A">a</if>');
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

    public function testMismatchedEndTag(): void
    {
        $this->expectException(CompileException::class);
        $this->expectExceptionMessage('</if> found, but <foreach> (opened at 1:15) is still open (test:1:39)');
        $this->compiler->Compile('<if cond="A"> <foreach collection="x"></if>', 'test');
    }

    public function testUnclosedPattern(): void
    {
        $this->expectException(CompileException::class);
        $this->expectExceptionMessage('<if> is never closed');
        $this->compiler->Compile('<if cond="A">');
    }

    public function testRequiredAttribute(): void
    {
        $this->expectException(CompileException::class);
        $this->expectExceptionMessage('<foreach> requires a collection="..." attribute');
        $this->compiler->Compile('<foreach></foreach>');
    }

    public function testHtmlEndTagsDoNotNeedToMatch(): void
    {
        $this->assertSame('<ul><li>a<li>b</ul><br>', $this->Render('<ul><li>a<li>b</ul><br>'));
    }
}
