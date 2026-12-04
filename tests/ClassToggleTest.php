<?php

namespace Acidtumbleweed\Phpxe\Tests;

use Acidtumbleweed\Phpxe\Compiler\CompileException;
use PHPUnit\Framework\Attributes\DataProvider;

final class ClassToggleTest extends TestCase
{
    public function testTogglesMergeWithTheClassAttribute(): void
    {
        $source = '<a class="nav-link" class:active="{active}" class:new="{fresh}" href="/">x</a>';
        $this->assertSame('<a class="nav-link active" href="/">x</a>', $this->Render($source, ['active' => true, 'fresh' => false]));
        $this->assertSame('<a class="nav-link active new" href="/">x</a>', $this->Render($source, ['active' => 1, 'fresh' => 'yes']));
        $this->assertSame('<a class="nav-link" href="/">x</a>', $this->Render($source, ['active' => false, 'fresh' => 0]));
    }

    public function testClassAttributeCanHoldVariablesAndComeAfterTheToggles(): void
    {
        $source = '<div class:on="{on}" id="x" class="box {size?}"></div>';
        $this->assertSame('<div class="box lg on" id="x"></div>', $this->Render($source, ['on' => true, 'size' => 'lg']));
        $this->assertSame('<div class="box" id="x"></div>', $this->Render($source, ['on' => false]));
    }

    public function testTogglesWithoutAClassAttribute(): void
    {
        $this->assertSame('<p class="warn">x</p>', $this->Render('<p class:warn="{w}">x</p>', ['w' => true]));
        $this->assertSame('<p class="">x</p>', $this->Render('<p class:warn="{w}">x</p>', ['w' => false]));
    }

    public function testComparisons(): void
    {
        $nav = '<foreach collection="{menu}" as="item"><a class="nav" class:active="{item} eq {page}">{item}</a></foreach>';
        $this->assertSame('<a class="nav">home</a><a class="nav active">blog</a>', $this->Render($nav, ['menu' => ['home', 'blog'], 'page' => 'blog']));

        $this->assertSame('<b class="hot">', $this->Render('<b class:hot="{n} gt 9">', ['n' => 10]));
        $this->assertSame('<b class="">', $this->Render('<b class:hot="{n} gt 9">', ['n' => 9]));
        $this->assertSame('<b class="low">', $this->Render('<b class:low="{n} lte 0">', ['n' => -1]));
        $this->assertSame('<b class="home">', $this->Render('<b class:home="{page} eq home">', ['page' => 'home']));
        $this->assertSame('<b class="other">', $this->Render('<b class:other="not {page} eq home">', ['page' => 'blog']));
        $this->assertSame('<b class="guest">', $this->Render('<b class:guest="not {user?}">'));
        $this->assertSame('<b class="">', $this->Render('<b class:x="{missing?} eq a">'));
    }

    public function testTogglesOnComponentsMergeIntoTheirClassAttribute(): void
    {
        $this->WithComponents(['card-box' => '<section class="card {class?}">{title}</section>']);
        $source = '<card-box title="T" class="wide" class:featured="{post[featured]}" />';
        $this->assertSame('<section class="card wide featured">T</section>', $this->Render($source, ['post' => ['featured' => true]]));
        $this->assertSame('<section class="card wide">T</section>', $this->Render($source, ['post' => ['featured' => false]]));
    }

    public function testRestDoesNotRepeatTheMergedClass(): void
    {
        $this->WithComponents(['ui-link' => '<a class="link {class?}" {...rest}>{label}</a>']);
        $this->assertSame('<a class="link on" href="/x">Go</a>', $this->Render('<ui-link label="Go" href="/x" class:on="{on}" />', ['on' => true]));
    }

    /** A class passed to a component joins the class of the element that spreads its attributes (never a second class=""). */
    public function testSpreadClassesMergeIntoTheElementsClass(): void
    {
        $this->WithComponents(['ui-box' => '<div class="box {kind?}" {...rest}><children /></div>']);
        $this->assertSame('<div class="box mt-4" id="x">t</div>', $this->Render('<ui-box class="mt-4" id="x">t</ui-box>'));
        $this->assertSame('<div class="box">t</div>', $this->Render('<ui-box>t</ui-box>'));
        $this->assertSame('<div class="box wide on">t</div>', $this->Render('<ui-box kind="wide" class="on">t</ui-box>'));
        $this->assertSame('<div class="box on">t</div>', $this->Render('<ui-box class="box on">t</ui-box>'), 'each name once');

        // Any spread, with toggles too.
        $this->assertSame('<p class="a b c" id="i">t</p>',
            $this->Render('<p class="a" class:c="{on}" {...m}>t</p>', ['on' => true, 'm' => ['class' => 'b', 'id' => 'i']]));
        $this->assertSame('<p class="a" id="i">t</p>', $this->Render('<p class="a" {...m}>t</p>', ['m' => ['id' => 'i']]));
    }

    public static function Errors(): array
    {
        return [
            'no condition' => ['<b class:x>', 'class:x needs a condition'],
            'no class name' => ['<b class:="{a}">', 'needs a class name after "class:"'],
            'starts with text' => ['<b class:x="yes">', 'the condition must start with a variable'],
            'unknown operator' => ['<b class:x="{a} is {b}">', 'expected an operator after the first value'],
            'missing operand' => ['<b class:x="{a} eq">', 'a value is missing'],
            'two comparisons' => ['<b class:x="{a} eq 1 eq 2">', 'there is more than one comparison'],
        ];
    }

    #[DataProvider('Errors')]
    public function testErrors(string $source, string $message): void
    {
        $this->expectException(CompileException::class);
        $this->expectExceptionMessage($message);
        $this->compiler->Compile($source, 'test');
    }
}
