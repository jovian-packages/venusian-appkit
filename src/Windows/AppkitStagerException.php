<?php

namespace Jovian\Toolkits\Appkit\Windows;

use Surface\Contracts\Windows\WindowException;

/** What the AppKit stager refuses, each by name. */
class AppkitStagerException extends WindowException
{
    public static function notMacos(): self
    {
        return new self('The appkit stager runs on macOS only.');
    }

    public static function extensionMissing(): self
    {
        return new self('The appkit stager needs ext-appkit, which is not loaded.');
    }
}
