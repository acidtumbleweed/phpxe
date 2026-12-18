<?php

namespace Acidtumbleweed\Phpxe\Compiler\Component;

use Acidtumbleweed\Phpxe\Assembly\Component\ComponentMetaData;
use Acidtumbleweed\Phpxe\Assembly\Component\IComponent;
use Acidtumbleweed\Phpxe\Compiler\CompileException;

/**
 * Everything the compiler knows about one component.
 */
final class ComponentDefinition
{
    private ?string $source = null;

    private function __construct(
        public readonly string $name,
        public readonly ?string $runtimeClass,
        public readonly bool $embed,
        public readonly string $origin,
        private readonly \Closure $loadSource
    ) {}

    /** A component with no PHP class: just a template file. */
    public static function FromTemplateFile(string $name, string $path, bool $embed = false): self
    {
        return new self($name, null, $embed, $path, fn() => self::ReadFile($path, $name));
    }

    /**
     * A component backed by a class: a compiler component (ICompilerComponent), or a runtime component with a
     * #[Template] attribute or an explicit template path.
     */
    public static function FromClass(string $name, string $class, ?string $templatePath = null, bool $embed = false): self
    {
        if (!class_exists($class))
            throw new CompileException("Component '$name': class '$class' does not exist.");

        $reflection = new \ReflectionClass($class);
        $isCompilerComponent = $reflection->implementsInterface(ICompilerComponent::class);

        if ($templatePath !== null)
            $load = fn() => self::ReadFile($templatePath, $name);
        elseif ($isCompilerComponent)
            $load = fn() => $class::Template();
        elseif (($attributes = self::FindTemplateAttribute($reflection)) !== null)
            $load = fn() => self::ReadFile($attributes, $name);
        else
            throw new CompileException("Component '$name': class '$class' has no template. Implement ICompilerComponent, add #[Template('file.html')] or set \"template\" in the configuration.");

        return new self($name, self::RuntimeClassOf($class), $embed, $class, $load);
    }

    /**
     * The class the runtime should instantiate: the nearest class in the hierarchy that is not a compiler component.
     * Returns null when there is none (template-only component) or it is abstract.
     */
    public static function RuntimeClassOf(string $class): ?string
    {
        $runtime = $class;
        while ($runtime !== false && is_a($runtime, ICompilerComponent::class, true))
            $runtime = get_parent_class($runtime);

        if ($runtime === false || !is_a($runtime, IComponent::class, true) || (new \ReflectionClass($runtime))->isAbstract())
            return null;

        return $runtime;
    }

    /** The template markup. A single final newline (as most editors add) is dropped. */
    public function Source(): string
    {
        return $this->source ??= preg_replace('/\r?\n\z/', '', ($this->loadSource)(), 1);
    }

    public function MetaData(): ComponentMetaData
    {
        return new ComponentMetaData($this->name, $this->runtimeClass, $this->embed);
    }

    private static function FindTemplateAttribute(\ReflectionClass $reflection): ?string
    {
        for ($class = $reflection; $class !== false; $class = $class->getParentClass())
        {
            foreach ($class->getAttributes(Template::class) as $attribute)
            {
                $path = $attribute->newInstance()->path;
                return self::IsAbsolute($path) ? $path : self::Join(dirname($class->getFileName()), $path);
            }
        }
        return null;
    }

    private static function ReadFile(string $path, string $name): string
    {
        $source = is_file($path) ? file_get_contents($path) : false;
        if ($source === false)
            throw new CompileException("Component '$name': can not read template '$path'.");
        return $source;
    }

    public static function IsAbsolute(string $path): bool
    {
        return str_starts_with($path, '/') || str_starts_with($path, '\\') || preg_match('/^[A-Za-z]:[\/\\\\]/', $path) === 1;
    }

    /**
     * $directory/$path with the system's separator, except inside a stream address (phar://…, which takes '/' on
     * every system: a '\' there is part of a name).
     */
    public static function Join(string $directory, string $path): string
    {
        return rtrim($directory, '/\\') . (str_contains($directory, '://') ? '/' : DIRECTORY_SEPARATOR) . $path;
    }
}
