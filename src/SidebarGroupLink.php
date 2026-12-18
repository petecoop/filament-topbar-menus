<?php

declare(strict_types=1);

namespace Petecoop\FilamentHoverMenus;

use Illuminate\Contracts\Support\Htmlable;

/**
 * Resolves a sidebar group's link details from its label. Filament's sidebar group component only
 * receives the label, and group links are matched by label.
 */
final class SidebarGroupLink
{
    public static function url(string|Htmlable|null $label): ?string
    {
        if (blank($label)) {
            return null;
        }

        return HoverMenusPlugin::current()?->getGroupLink($label)?->url();
    }

    public static function isActive(string|Htmlable|null $label): bool
    {
        if (blank($label)) {
            return false;
        }

        return HoverMenusPlugin::current()?->getGroupLink($label)?->isActive() ?? false;
    }

    public static function shouldOpenInNewTab(string|Htmlable|null $label): bool
    {
        if (blank($label)) {
            return false;
        }

        return HoverMenusPlugin::current()?->getGroupLink($label)?->shouldOpenInNewTab() ?? false;
    }
}
