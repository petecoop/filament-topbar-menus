<?php

declare(strict_types=1);

namespace Petecoop\FilamentHoverMenus;

use Filament\Navigation\NavigationGroup;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Resolves the URL of a sidebar group from its label. Filament's sidebar group component only
 * receives the label, and group links are registered by label.
 */
final class SidebarGroupLink
{
    public static function url(string|Htmlable|null $label): ?string
    {
        if (blank($label)) {
            return null;
        }

        return HoverMenusPlugin::current()?->getGroupUrl(NavigationGroup::make($label));
    }
}
