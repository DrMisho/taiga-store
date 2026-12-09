<?php

namespace App\Enums\Contracts;

/**
 * An enum that can be rendered by the shared <x-badge> component.
 */
interface Displayable
{
    public function label(): string;

    /**
     * One of: neutral, info, success, warning, danger.
     */
    public function tone(): string;
}
