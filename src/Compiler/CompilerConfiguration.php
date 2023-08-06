<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Compiler\Input\IInputParser;
use Acidtumbleweed\Jetson\Compiler\Pattern\IPatternService;
use Acidtumbleweed\Jetson\Shared\Component\IComponentService;
use Exception;

/**
 * A compiler configuration contains all the information required for a compilation task or
 * series of compilation jobs. This is how users can plug in their own patterns for instructions, inputs as
 * well as the components available to this Jetson instance.
 */
class CompilerConfiguration
{
    private string $exportDir = 'bin/';
    private string $exportLogDir = 'log/';

    /**
     * @param IPatternService $patterns
     * @param IInputParser $inputs
     * @param IComponentService $components
     * @param string $root
     * @param string $json A path to a file containing valid json or raw json if $isFile is true
     * @param bool $isFile if true, will treat $json like a raw string instead of attempting to load it as a file
     * @throws Exception
     */
    public function __construct(IPatternService $patterns, IInputParser $inputs, IComponentService $components, string $root, string $json, bool $isFile = true)
    {
        $potential = $isFile ? file_get_contents($json) : $json;

        if ($potential === false)
            throw new Exception('[FATAL] Invalid compiler configuration file or json.');

        if (!$this->_FromJson($patterns, $inputs, $components, $root, $potential))
            throw new Exception('[FATAL] Compiler configuration is invalid.');
    }

    /**
     * Returns the path for the compiler export directory, where all assemblies will be built.
     * @return string
     */
    public final function ExportDirectory(): string
    {
        return $this->exportDir;
    }

    /**
     * Returns the path for the compiler export log directory, where the user can reference historical compilation data.
     * @return string
     */
    public final function ExportLogDirectory(): string
    {
        return $this->exportLogDir;
    }

    /**
     * Decodes the json and verifies any required parameters.
     * @param IPatternService $patterns
     * @param IInputParser $inputs
     * @param IComponentService $components
     * @param string $root
     * @param string $json
     * @return bool
     */
    private function _FromJson(IPatternService $patterns, IInputParser $inputs, IComponentService $components, string $root, string $json): bool
    {
        $data = json_decode($json, true);

        if ($data == null || is_bool($data))
            return false;

        // I. Settings
        if (!isset($data['exportDir']) || !is_string($data['exportDir']))
            return false;

        $this->exportDir = $data['exportDir'];
        if (str_starts_with($this->exportDir, './'))
            $this->exportDir = $root . substr($this->exportDir, 1);

        if (!isset($data['exportLogDir']) || !is_string($data['exportLogDir']))
            return false;

        $this->exportLogDir = $data['exportLogDir'];
        if (str_starts_with($this->exportLogDir, './'))
            $this->exportLogDir = $root . substr($this->exportLogDir, 1);

        // II. Instruction Patterns
        if (isset($data['instructions']))
            foreach ($data['instructions'] as $key=>$type)
                if (!$patterns->Register($key, $type))
                    return false;

        // III. Inputs
        if (isset($data['inputs']))
            foreach ($data['inputs'] as $name=>$type)
                if (!$inputs->Register($name, $type))
                    return false;

        // IV. Components
        if (isset($data['components']))
            foreach ($data['components'] as $name=>$type)
                if (!$components->Register($name, $type))
                    return false;

        return true;
    }
}
