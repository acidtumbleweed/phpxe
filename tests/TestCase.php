<?php

namespace Acidtumbleweed\Phpxe\Tests;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Compiler\Compiler;
use Acidtumbleweed\Phpxe\Compiler\CompilerConfiguration;
use Acidtumbleweed\Phpxe\Compiler\Export\NativeExporter;

abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected Compiler $compiler;

    protected function setUp(): void
    {
        $this->compiler = new Compiler($this->Configuration());
    }

    protected function Configuration(): CompilerConfiguration
    {
        return CompilerConfiguration::FromArray([
            'componentDirectory' => 'Fixtures/components',
            'embedComponents' => true,
            'components' => [
                'greeting' => 'Acidtumbleweed\\Phpxe\\Tests\\Fixtures\\GreetingCompiler',
                'badge' => 'Acidtumbleweed\\Phpxe\\Tests\\Fixtures\\Badge',
            ],
        ], __DIR__);
    }

    /**
     * Compiles $source and returns a context for it. With PHPXE_NATIVE=1 the assembly and its components are run as
     * generated PHP code instead of being interpreted, so the whole suite checks both execution modes.
     */
    protected function Context(string $source): Context
    {
        $loader = new AssemblyLoader(sys_get_temp_dir());
        $assembly = self::Mode($this->compiler->Compile($source, 'test'));
        foreach ($this->compiler->CompiledComponents() as $name => $component)
            $loader->Register("com/$name", self::Mode($component));
        return $assembly->CreateContext($loader);
    }

    protected static function Native(): bool
    {
        return (bool)getenv('PHPXE_NATIVE');
    }

    private static function Mode(Assembly $assembly): Assembly
    {
        return self::Native() ? NativeExporter::Load($assembly) : $assembly;
    }

    protected function Render(string $source, array $variables = []): string
    {
        $ctx = $this->Context($source);
        foreach ($variables as $name => $value)
            $ctx->Set($name, $value);
        return $ctx->Render();
    }

    /** Compiles with extra template-only components given inline as name => markup. */
    protected function WithComponents(array $templates): void
    {
        $dir = self::TempDir();
        foreach ($templates as $name => $markup)
            file_put_contents("$dir/$name.html", $markup);
        $this->compiler = new Compiler($this->Configuration()->DiscoverComponents($dir, true));
    }

    protected static function TempDir(): string
    {
        $dir = sys_get_temp_dir() . '/phpxe-test-' . bin2hex(random_bytes(4));
        mkdir($dir);
        return $dir;
    }
}
