<?php

namespace Acidtumbleweed\Jetson\Assembly\Component;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Pipeline\IAssemblyImporter;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\ArrayVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\GenericArrayVariable;
use ReflectionClass;
use ReflectionException;

/**
 * The ComponentRegistry defines all the required components for a given assembly.
 * Some components are embedded at compile time while others are loaded from the disk or
 * cache at request time.
 */
final class ComponentRegistry implements IComponentRegistry
{
    /**
     * @var ComponentMetaData[]
     */
    private array $metadata = [];

    /**
     * @var IComponent[]
     */
    private array $components = [];

    /**
     * @var array
     */
    private array $assemblies = [];

    /**
     * A runtime variable that determines if this registry has been primed or not.
     * @var bool
     */
    private bool $primed = false;

    /**
     * Keeps track of where components are exported at the time this assembly was built. It will not work if they move.
     * @param string $root
     */
    public function __construct(
        private readonly string $root
    ) { }

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr): object
    {
        $registry = new ComponentRegistry($arr['root']);
        $registry->metadata = $arr['metadata'];
        $registry->components = $arr['components'];
        $registry->assemblies = $arr['assemblies'];
        return $registry;
    }

    /**
     * @inheritDoc
     */
    public function Count(): int
    {
        return count($this->metadata);
    }

    /**
     * @inheritDoc
     */
    function ExportRoot(): string
    {
        return $this->root;
    }

    /**
     * Checks to see if the index falls within a valid range.
     * @param int $index
     * @return bool
     */
    public function IsIndexValid(int $index): bool
    {
        $count = $this->Count();
        if ($count < 1) return false;
        return $index > -1 && $index < $count;
    }

    /**
     * @inheritDoc
     */
    public function GetComponentMetaDataAtIndex(int $index): ComponentMetaData|false
    {
        return $this->IsIndexValid($index) ? $this->metadata[$index] : false;
    }

    /**
     * @inheritDoc
     */
    public function GetComponentAtIndex(int $index): IComponent|false
    {
        return $this->IsIndexValid($index) ? $this->components[$index] : false;
    }

    /**
     * @inheritDoc
     */
    public function GetAssemblyAtIndex(int $index): Assembly|ArrayVariable|false
    {
        return $this->IsIndexValid($index) ? $this->assemblies[$index] : false;
    }

    /**
     * @inheritDoc
     */
    public function EmbedAssemblyAtIndex(int $index, Assembly $asm): bool
    {
        if (!$this->IsIndexValid($index))
            return false;

        $this->assemblies[$index] = new GenericArrayVariable($asm->Instructions());
        return true;
    }

    /**
     * @inheritDoc
     * @throws ReflectionException
     */
    public function Prime(IAssemblyContext $asm): bool
    {
        if ($this->primed)
            return true;

        for ($i=0; $i<$this->Count(); ++$i)
        {
            $this->_PrimeComponentAtIndex($i, $asm->Importer(), $this->root);
        }

        $this->primed = true;

        return true;
    }

    /**
     * Imports an assembly for a component internally or fails. It will attempt to use a cache if enabled.
     * @param IAssemblyImporter $importer
     * @param int $index
     * @param string $componentRoot
     * @param ComponentMetaData $meta
     * @return bool
     */
    private function _ImportComponentAssembly(IAssemblyImporter $importer, int $index, string $componentRoot, ComponentMetaData $meta): bool
    {
        // TODO: Attempt to load from the cache
        $potential = $importer->ImportAssembly($componentRoot . $meta->GetName());
        if ($potential === false)
            return false;
        $this->assemblies[$index] = $potential;
        return true;
    }

    /**
     * @inheritDoc
     */
    public function PushComponentMetaData(ComponentMetaData $metadata): int
    {
        $index = $this->Count();
        $this->metadata []= $metadata;
        return $index;
    }

    /**
     * Registers a component for an assembly in the process of being compiled.
     * @param int $index
     * @return bool
     * @throws ReflectionException
     */
    public function RegisterComponentAtIndex(int $index): bool
    {
        $class = $this->metadata[$index]->GetClass();
        $refClass = new ReflectionClass($class);
        if (!$refClass->implementsInterface(IComponent::class))
            return false;
        $this->components[$index] = $refClass->newInstance();
        $this->assemblies[$index] = null;
        return true;
    }

    /**
     * @throws ReflectionException
     */
    private function _PrimeComponentAtIndex(int $index, IAssemblyImporter $importer, string $comRoot): bool
    {
        // Typically, these component instanced should have already been covered however we won't require it
        // in the event that we want a more lightweight file that omits these, being that they
        // could just be created at request time.
        if (!isset($this->components[$index]))
        {
            $class = $this->metadata[$index]->GetClass();
            $refClass = new ReflectionClass($class);
            if (!$refClass->implementsInterface(IComponent::class))
                return false;
            $this->components[$index] = $refClass->newInstance();
        }

        // Any assemblies that aren't embedded will need to be loaded manually or from the cache.
        if (!isset($this->assemblies[$index]))
        {
            if (!$this->_ImportComponentAssembly($importer, $index, $comRoot, $this->metadata[$index]))
                return false;
        }

        return true;
    }
}
