<?php

declare(strict_types=1);

namespace Petecoop\FilamentHoverMenus\Concerns;

use Filament\Navigation\NavigationItem;
use Petecoop\FilamentHoverMenus\HoverMenuSection;
use UnitEnum;

/**
 * Places a resource's or page's navigation items in a hover menu section or starts a divider
 * above them. Set the section with `protected static string|UnitEnum|null $hoverMenuSection` (or
 * override `getHoverMenuSection()`), and add an untitled divider with
 * `protected static bool $hoverMenuDivider = true` (or override `hasHoverMenuDivider()`).
 */
trait InHoverMenuSection
{
    /**
     * @return array<NavigationItem>
     */
    public static function getNavigationItems(): array
    {
        return array_map(
            static function (NavigationItem $item): NavigationItem {
                $item = HoverMenuSection::apply($item, static::getHoverMenuSection());

                return HoverMenuSection::divider($item, static::hasHoverMenuDivider());
            },
            parent::getNavigationItems(),
        );
    }

    public static function getHoverMenuSection(): string|UnitEnum|null
    {
        return property_exists(static::class, 'hoverMenuSection') ? static::$hoverMenuSection : null;
    }

    public static function hasHoverMenuDivider(): bool
    {
        return property_exists(static::class, 'hoverMenuDivider') ? (bool) static::$hoverMenuDivider : false;
    }
}
