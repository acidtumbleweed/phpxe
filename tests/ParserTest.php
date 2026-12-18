<?php

namespace Acidtumbleweed\Phpxe\Tests;

use Acidtumbleweed\Phpxe\Parser\Node\ElementClosure;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;
use Acidtumbleweed\Phpxe\Parser\Node\TextNode;
use Acidtumbleweed\Phpxe\Parser\ParseException;
use Acidtumbleweed\Phpxe\Parser\Parser;
use Acidtumbleweed\Phpxe\Parser\Value\InputValue;
use Acidtumbleweed\Phpxe\Parser\Value\TextValue;

final class ParserTest extends \PHPUnit\Framework\TestCase
{
    public function testSourceIsReproducedExactly(): void
    {
        $source = "<!DOCTYPE html>\n<!-- <b>not a tag</b> -->\n<p class='x' data-a=b>a < b <{name}></p>\n<script>if (a<b) {}</script>";
        $raw = implode('', array_map(fn($n) => $n->Raw(), (new Parser())->Parse($source)));
        $this->assertSame($source, $raw);
    }

    public function testElementsAndAttributes(): void
    {
        $nodes = (new Parser())->Parse('<a href="/post/{post[id]}" class=\'btn  {theme?}\' download>x</a><br/>');
        $a = $nodes[0];
        $this->assertInstanceOf(ElementNode::class, $a);
        $this->assertSame(ElementClosure::Open, $a->closure);
        $this->assertEquals([new TextValue('/post/'), new InputValue('{}', 'post[id]')], $a->Attribute('href')->value);
        $this->assertEquals([new TextValue('btn  '), new InputValue('{}', 'theme?')], $a->Attribute('class')->value);
        $this->assertSame("'", $a->Attribute('class')->quote);
        $this->assertTrue($a->Attribute('download')->IsBoolean());
        $this->assertSame(ElementClosure::End, $nodes[2]->closure);
        $this->assertSame(ElementClosure::SelfClosing, $nodes[3]->closure);
    }

    public function testInputsAsNames(): void
    {
        $nodes = (new Parser())->Parse('<{user[name]}><button class="x" {...rest}>');
        $this->assertEquals(new InputValue('{}', 'user[name]'), $nodes[0]->name);
        $this->assertEquals(new InputValue('{}', '...rest'), $nodes[1]->attributes[1]->name);
        $this->assertTrue($nodes[1]->attributes[1]->IsBoolean());
    }

    public function testBracketsThatAreNotInputsStayText(): void
    {
        $nodes = (new Parser())->Parse('<div data-json=\'{"a":[1,2]}\' x-data="{ open: false }" title="see (a.k.a. this)">{not an input}</div>');
        $this->assertTrue($nodes[0]->IsStatic());
        $this->assertInstanceOf(TextNode::class, $nodes[1]);
    }

    public function testScriptAndStyleContentIsRaw(): void
    {
        $nodes = (new Parser())->Parse('<style>a > b { }</style><script>x = "<div>";</script>');
        $this->assertSame('a > b { }', $nodes[1]->Raw());
        $this->assertSame('x = "<div>";', $nodes[4]->Raw());
    }

    public function testErrorsReportLineAndColumn(): void
    {
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('Unterminated attribute value for \'class\' (page.html:2:12)');
        (new Parser())->Parse("<div>\n  <p class=\"x>", 'page.html');
    }

    public function testPhpTagsAreRejected(): void
    {
        $this->expectException(ParseException::class);
        (new Parser())->Parse('<p><?php echo 1; ?></p>');
    }

    /** Attribute values and text are split the same whatever surrounds the inputs (the parser skips plain text in one go). */
    public function testValuesWithTextAroundInputs(): void
    {
        $parser = new Parser();
        $this->assertEquals([new TextValue('plain text, no inputs {}')], $parser->ParseValue('plain text, no inputs {}'));
        $this->assertEquals(
            [new TextValue('a \\ b '), new InputValue('{}', 'x'), new TextValue(' c '), new \Acidtumbleweed\Phpxe\Parser\Value\EscapedValue('{y}'), new TextValue(' {not one} \\'), new \Acidtumbleweed\Phpxe\Parser\Value\EscapedValue('{z}')],
            $parser->ParseValue('a \\ b {x} c \\{y} {not one} \\\\{z}')
        );
        $this->assertEquals([new InputValue('{}', 'a'), new InputValue('{}', 'b')], $parser->ParseValue('{a}{b}'));
        $this->assertEquals([new TextValue('\\')], $parser->ParseValue('\\'));
        $this->assertEquals([new TextValue('x\\')], $parser->ParseValue('x\\'));
    }
}
