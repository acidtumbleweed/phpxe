<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Pipeline\Import\PhpImporter;
use Acidtumbleweed\Jetson\Assembly\Pipeline\Import\SerializedImporter;
use Acidtumbleweed\Jetson\Compiler\Component\IComponentService;
use Acidtumbleweed\Jetson\Compiler\Component\IComponentSource;
use Acidtumbleweed\Jetson\Compiler\Component\Source\DefaultComponentSource;
use Acidtumbleweed\Jetson\Compiler\Input\IInputParser;
use Acidtumbleweed\Jetson\Compiler\Instruction\IPatternService;
use Acidtumbleweed\Jetson\Compiler\Pipeline\Export\PhpExporter;
use Acidtumbleweed\Jetson\Compiler\Pipeline\Export\SerializedExporter;
use Acidtumbleweed\Jetson\Compiler\Pipeline\IPipelineService;
use Exception;

/**********************************************************************************************
* EXAMPLE JSON
***********************************************************************************************
{
    "settings":{
        "paths":{
            "export":"/path/to/export/",
            "logs":"/path/to/logs/"
        },
        "components":{
            "source":"Namespace/ComponentSource/ClassName"
        }
    },
    "pipeline":{
        "type":{
            "export":"Namespace/Exporters/Class/Name1",
            "import":"Namespace/Importers/Class/Name1"
        }
    },
    "instructions": {
        "custom1":"Namespace/Patterns/Class/Name1",
        "custom2":"Namespace/Patterns/Class/Name2",
        "custom3":"Namespace/Patterns/Class/Name3"
    },
    "inputs":{
        "parser1":"Namespace/Inputs/Parser/Class/Name1",
        "parser2":"Namespace/Inputs/Parser/Class/Name2",
        "parser3":"Namespace/Inputs/Parser/Class/Name3"
    },
    "components":{
        "button":{
            "class":"Namespace/Components/Class/Name1",
            "pattern":"(Optional)Namespace/Components/Patterns/Class/Name1",
            "embedded":true
        }
    }
}
*/

/**
 * A compiler configuration contains all the information required for a compilation task or
 * series of compilation jobs. This is how users can plug in their own patterns for instructions, inputs as
 * well as the components available to this Jetson instance.
 */
final class CompilerConfiguration
{
    private string $exportDir = 'bin/';

    private string $exportLogDir = 'log/';

    /**
     * @param IPipelineService $pipelineService
     * @param IPatternService $patterns
     * @param IInputParser $inputs
     * @param IComponentService $components
     * @param string $root
     * @param string $json A path to a file containing valid json or raw json if $isFile is true
     * @param bool $isFile if true, will treat $json like a raw string instead of attempting to load it as a file
     * @throws Exception
     */
    public function __construct(IPipelineService $pipelineService, IPatternService $patterns, IInputParser $inputs, IComponentService $components, string $root, string $json, bool $isFile = true)
    {
        $potential = $isFile ? file_get_contents($json) : $json;

        if ($potential === false)
            throw new Exception('[FATAL] Invalid compiler configuration file or json.');

        if (!$this->_FromJson($pipelineService, $patterns, $inputs, $components, $root, $potential))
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
     * Returns the path for the compiler export component directory, where all component assemblies will be built.
     * @return string
     */
    public final function ExportComponentDirectory(): string
    {
        return $this->exportDir . 'com/';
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
     * @param IPipelineService $pipelineService
     * @param IPatternService $patterns
     * @param IInputParser $inputs
     * @param IComponentService $components
     * @param string $root
     * @param string $json
     * @return bool
     */
    private function _FromJson(
        IPipelineService $pipelineService,
        IPatternService $patterns,
        IInputParser $inputs,
        IComponentService $components,
        string $root, string $json
    ): bool
    {
        $data = json_decode($json, true);

        if ($data == null || !is_array($data))
            return false;

        $return = $this->_ConfigureSettings($data, $root, $components);
        $return = $return && $this->_ConfigurePipeline($data, $pipelineService);
        $return = $return && $this->_ConfigureInstructions($data, $patterns);
        $return = $return && $this->_ConfigureInputs($data, $inputs);
        return $return && $this->_ConfigureComponents($data, $components);
    }

    /**
     * Configured this compiler instance with the user-inputted settings that can alter how the compiler behaves.
     * @param array $data
     * @param string $root
     * @param IComponentService $componentSource
     * @return bool
     */
    private function _ConfigureSettings(array $data, string $root, IComponentService $componentSource): bool
    {
        // These aren't required so move on if they aren't defined
        if (!isset($data['settings']))
            return true;

        $settings = $data['settings'];

        if (isset($settings['paths']))
        {
            $paths = $settings['paths'];

            $this->exportDir = $root . $paths['export'] ?? $this->exportDir;
            $this->exportLogDir = $root . $paths['logs'] ?? $this->exportLogDir;
        }

        if (isset($settings['components']))
        {
            $components = $settings['components'];

            if (isset($components['source']))
                if (!$componentSource->RegisterComponentSource($components['source']))
                    return false;
        }
        else
        {
            // If there
            if (!$componentSource->RegisterComponentSource(DefaultComponentSource::class))
                return false;
        }

        return true;
    }

    /**
     * The pipeline defines how we can import and export assemblies.
     * @param array $data
     * @param IPipelineService $pipelineService
     * @return bool
     */
    private function _ConfigurePipeline(array $data, IPipelineService $pipelineService): bool
    {
        // These are always registered by default
        if (!($pipelineService->RegisterPipeline('serialized', SerializedExporter::class, SerializedImporter::class)
            && $pipelineService->RegisterPipeline('php', PhpExporter::class, PhpImporter::class)))
            return false;

        if (!isset($data['pipeline']))
            return true;

        $pipelines = $data['pipeline'];

        if (!is_array($pipelines))
            return false;

        foreach ($pipelines as $key=>$pipeline)
        {
            if (!is_array($pipeline))
                return false;

            if (!(isset($pipeline['export']) && isset($pipeline['import'])))
                return false;

            if (!$pipelineService->RegisterPipeline($key, $pipeline['export'], $pipeline['import']))
                return false;
        }

        return true;
    }

    /**
     * Configures this compiler instance with any instruction patterns defined by the user.
     * @param array $data
     * @param IPatternService $patterns
     * @return bool
     */
    private function _ConfigureInstructions(array $data, IPatternService $patterns): bool
    {
        // These aren't required so move on if they aren't defined
        if (!isset($data['instructions']))
            return true;

        $instructions = $data['instructions'];

        // For each instruction, map it to the pattern service
        foreach ($instructions as $name=>$patternClass)
            $patterns->Register($name, $patternClass);

        return true;
    }

    /**
     * Configures this compiler instance with any input parsers as defined by the user.
     * @param array $data
     * @param IInputParser $parser
     * @return bool
     */
    private function _ConfigureInputs(array $data, IInputParser $parser): bool
    {
        // These aren't required so move on if they aren't defined
        if (!isset($data['inputs']))
            return true;

        $inputs = $data['inputs'];

        // For each input parser type, map it to the input parser
        foreach ($inputs as $name=>$parserClass)
            $parser->Register($name, $parserClass);

        return true;
    }

    /**
     * Configures any components that are defined by the user to be used by this compiler instance.
     * @param array $data
     * @param IComponentService $componentService
     * @return bool
     */
    private function _ConfigureComponents(array $data, IComponentService $componentService): bool
    {
        // These aren't required so move on if they aren't defined
        if (!isset($data['components']))
            return true;

        $components = $data['components'];

        if (!is_array($components))
            return false;

        // For each input parser type, map it to the input parser
        foreach ($components as $name=>$metadata)
        {
            if (isset($metadata['class']))
                return false;

            // Retrieve all the data associated with the component
            $class = $metadata['class'];
            $pattern = $metadata['pattern'] ?? false;
            $embed = isset($metadata['embed']) && is_bool($metadata['embed']) && $metadata['embed'];

            // Then register that data to the service
            if (!$componentService->RegisterComponentMetaData($name, $class, $pattern, $embed))
                return false;
        }

        return true;
    }
}
