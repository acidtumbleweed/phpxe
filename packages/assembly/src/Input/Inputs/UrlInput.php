<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Native\Runtime;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;

/**
 * The value of a URL attribute (href, src, action, …) that takes part of its value from a variable:
 *
 *   <a href="{link}">   <img src="/thumbs/{file}">   <form action="{target}">
 *
 * Escaping alone keeps a value inside its quotes, but href="javascript:alert(1)" needs no quotes to run. So the
 * finished URL is checked when the page renders: no scheme (a relative URL), or one in Runtime::$urlSchemes, or a
 * data: URL of an image, audio or video, is written as usual; anything else (javascript:, vbscript:,
 * data:text/html, …) is replaced with Runtime::UNSAFE_URL. Values written in the template itself are never checked.
 */
final class UrlInput implements IInput
{
    use RestoresState;

    /** Attributes whose value is a URL a browser may navigate to or load (lower case). */
    public const ATTRIBUTES = [
        'href', 'src', 'action', 'formaction', 'poster', 'cite', 'background', 'ping', 'manifest', 'codebase',
        'longdesc', 'xlink:href',
    ];

    /**
     * @param array<int, string|IInput> $parts The attribute value in order: template text (already HTML, written as
     *                                         is) and inputs (escaped unless they hold HtmlVariable).
     */
    public function __construct(
        private array $parts
    ) {}

    /** @return array<int, string|IInput> */
    public function Parts(): array { return $this->parts; }

    /** Whether an attribute of an element holds a URL to check ("data" only on <object>). */
    public static function Checks(string $element, string $attribute): bool
    {
        $attribute = strtolower($attribute);
        return in_array($attribute, self::ATTRIBUTES, true)
            || ($attribute === 'data' && strtolower($element) === 'object');
    }

    public function Resolve(Context $ctx, bool $strict = true): ?IVariable
    {
        $html = '';
        foreach ($this->parts as $part)
            $html .= is_string($part) ? $part : Variables::Escape($part->Resolve($ctx, $strict) ?? new StringVariable(''));
        return new HtmlVariable(Runtime::Url($html));
    }
}
