<?php

namespace Acidtumbleweed\Phpxe\Compiler\Component;

/**
 * The compile-time half of a component.
 *
 * Write the runtime behaviour in a class that extends Assembly\Component\Component (it ships with your site), then
 * extend that class here and implement this interface for everything only the compiler needs:
 *
 *   class Card extends Component { public function Process(Context $ctx, IComponentAttributes $a): bool { ... } }
 *
 *   final class CardCompiler extends Card implements ICompilerComponent {
 *       public static function Template(): string { return file_get_contents(__DIR__ . '/card.html'); }
 *   }
 *
 * Register CardCompiler in the compiler configuration; the compiled assembly references only Card, its nearest
 * ancestor that is not a compiler component. A template-only component can implement this interface directly on a
 * class with no runtime parent, or skip the class entirely and use a template file.
 */
interface ICompilerComponent
{
    /** The component's phpxe markup. */
    public static function Template(): string;
}
