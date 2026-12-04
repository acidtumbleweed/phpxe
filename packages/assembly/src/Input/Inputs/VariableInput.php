<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;

/**
 * {name}, {name[key]}, {name[0][key]} and the optional form {name?}.
 *
 * The name is looked up from the innermost scope outwards (loop variables, then component attributes, then
 * globals). Each [key] indexes into an array, ArrayAccess or object property.
 */
final class VariableInput implements IInput
{
    use RestoresState;

    /**
     * @param array<string|int> $path     Keys to index with, in order.
     * @param bool              $optional {name?}: resolve to nothing instead of failing when undefined.
     */
    public function __construct(
        private string $name,
        private array $path = [],
        private bool $optional = false
    ) {}

    // Declared with defaults (not promoted) so assemblies exported by older versions still load.
    /** Where the input is in its template ("article.html:12:5"), for error messages. */
    private ?string $at = null;
    private bool $hasDefault = false;
    /** The value used when the variable is undefined: a default the application declared for this name. */
    private mixed $default = null;

    /** Notes where the input is written, for error messages. */
    public function SetLocation(?string $at): self
    {
        $this->at = $at;
        return $this;
    }

    public function Location(): ?string { return $this->at; }

    /** A value to use when the variable isn't set (a plain value: null, scalar or array). */
    public function SetDefault(mixed $value): self
    {
        $this->hasDefault = true;
        $this->default = $value;
        return $this;
    }

    public function HasDefault(): bool { return $this->hasDefault; }

    public function Default(): mixed { return $this->default; }

    /** "Undefined variable {x} (page.html:3:5). ..." */
    public static function Undefined(string $what, ?string $at, string $name): AssemblyException
    {
        $where = $at === null ? '' : " ($at)";
        return new AssemblyException("Undefined $what$where. Set it, or write {{$name}?} where it may be missing.");
    }

    public function Name(): string { return $this->name; }

    /** @return array<string|int> */
    public function Path(): array { return $this->path; }

    public function IsOptional(): bool { return $this->optional; }

    public function Resolve(Context $ctx, bool $strict = true): ?IVariable
    {
        $strict = $strict && !$this->optional;

        $variable = $ctx->LookupVariable($this->name);
        if ($variable === null)
        {
            if ($this->hasDefault)
                $variable = Variables::From($this->default);
            else
                return $strict ? throw self::Undefined("variable {{$this->name}}", $this->at, $this->name) : null;
        }

        if ($this->path === [])
            return $variable;

        $value = $variable->GetValue();
        foreach ($this->path as $depth => $key)
        {
            $value = Variables::Index($value, $key, $found);
            if (!$found)
            {
                if (!$strict)
                    return null;
                $where = $this->name . implode('', array_map(fn($k) => "[$k]", array_slice($this->path, 0, $depth + 1)));
                throw self::Undefined("index {{$where}}", $this->at, $this->name . implode('', array_map(fn($k) => "[$k]", $this->path)));
            }
        }

        return Variables::From($value);
    }
}
