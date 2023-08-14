<?php

namespace Acidtumbleweed\Jetson\Assembly\Input;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Exception;

/**
 * The core interface for the Input Fetcher, which allows the user to easily grab Input values.
 */
final class InputFetcher
{
    /**
     * If the input is static, its contents will be returned. Otherwise, its handle will be.
     * @param IInput $input
     * @return string
     * @throws Exception
     */
    public static function StaticOrHandle(IInput $input): string
    {
        if ($input instanceof IInputStatic)
            return $input->GetStatic();
        elseif ($input instanceof IInputDynamic)
            return $input->GetHandle();

        throw new Exception('[FATAL] Invalid input type detected. Must be either an IInputStatic or IInputDynamic.');
    }

    /**
     * Fetches the real value for an input and returns the contents.
     * @param IAssemblyContext $context
     * @param IInput $input
     * @return string|false
     * @throws Exception
     */
    public static function Fetch(IAssemblyContext $context, IInput $input): string|false
    {
        if ($input instanceof IInputStatic)
            return $input->GetStatic();
        elseif ($input instanceof IInputDynamic)
            return $input->GetValue($context);

        throw new Exception('[FATAL] Invalid input type detected. Must be either an IInputStatic or IInputDynamic.');
    }
}