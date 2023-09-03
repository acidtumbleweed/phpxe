<?php

namespace Acidtumbleweed\Jetson\Assembly\Component;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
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
     * @var Assembly[]
     */
    private array $assemblies = [];

    /**
     * A runtime variable that determines if this registry has been primed or not.
     * @var bool
     */
    private bool $primed = false;

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr): object
    {
        $registry = new ComponentRegistry();
        $registry->metadata = $arr['metadata'];
        $registry->components = $arr['components'];
        $registry->assemblies = $arr['assemblies'];
        return $registry;
    }

    /**
     * @inheritDoc
     */
    function Count(): int
    {
        return count($this->metadata);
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
    public function GetAssemblyAtIndex(int $index): Assembly|false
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

        $this->assemblies[$index] = $asm;
        return true;
    }

    /**
     * @inheritDoc
     * @throws ReflectionException
     */
    public function Prime(IAssemblyContext $asm, string $assemblyRoot): bool
    {
        if ($this->primed)
            return true;

        $comRoot = $assemblyRoot . 'com/';

        for ($i=0; $i<$this->Count(); ++$i)
        {
            // Typically, these component instanced should have already been covered however we won't require it
            // in the event that we want a more lightweight file that omits these, being that they
            // could just be created at request time.
            if (!isset($this->components[$i]))
            {
                $class = $this->metadata[$i]->GetClass();
                $refClass = new ReflectionClass($class);
                if (!$refClass->implementsInterface(IComponent::class))
                    return false;
                $this->components[$i] = $refClass->newInstance();
            }

            // Any assemblies that aren't embedded will need to be loaded manually or from the cache.
            if (!isset($this->assemblies[$i]))
            {
                if (!$this->_ImportComponentAssembly($asm, $i, $comRoot, $this->metadata[$i]))
                    return false;
            }
        }

        $this->primed = true;

        return true;
    }

    /**
     * Imports an assembly for a component internally or fails. It will attempt to use a cache if enabled.
     * @param IAssemblyContext $asm
     * @param int $index
     * @param string $componentRoot
     * @param ComponentMetaData $meta
     * @return bool
     */
    private function _ImportComponentAssembly(IAssemblyContext $asm, int $index, string $componentRoot, ComponentMetaData $meta): bool
    {
        // TODO: Attempt to load from the cache
        $potential = $asm->Importer()->ImportAssembly($componentRoot . $meta->GetName());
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
}
