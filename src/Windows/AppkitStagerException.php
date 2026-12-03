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

    public static function metalMissing(): self
    {
        return new self("The 'metal' kind of surface needs ext-metal, which is not loaded.");
    }

    public static function showsNoMemory(string $kind): self
    {
        return new self("The '{$kind}' kind of surface shows no pixel memory: it lends its place.");
    }
}
