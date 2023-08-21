<?php

namespace Acidtumbleweed\Jetson\Compiler\Pipeline;

/**
 * The core interface for a compiler instance's Pipeline Service, which provides all the information
 * regarding the exporting & importing of Assemblies.
 */
interface IPipelineService
{
    /**
     * Checks to see if a Pipeline with the specified key is registered.
     * @param string $key
     * @return bool
     */
    function HasPipeline(string $key): bool;

    /**
     * Attempts to register a new Pipeline to the given key if it doesn't already exist in the registry.
     * @param string $key
     * @param string $exporterClass
     * @param string $importerClass
     * @return bool
     */
    function RegisterPipeline(string $key, string $exporterClass, string $importerClass): bool;

    /**
     * Attempts to retrieve the Pipeline with the specified key or false if it doesn't exist.
     * @param string $key
     * @return IAssemblyExporter|false
     */
    function GetPipeline(string $key): PipelineEntry|false;
}
