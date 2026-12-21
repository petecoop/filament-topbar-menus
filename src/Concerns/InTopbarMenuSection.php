<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus\Concerns;

use Filament\Navigation\NavigationItem;
use Petecoop\FilamentTopbarMenus\TopbarMenuSection;
use UnitEnum;

/**
 * Places a resource's or page's navigation items in a topbar menu section or starts a divider
 * above them. Set the section with `protected static string|UnitEnum|null $topbarMenuSection` (or
 * override `getTopbarMenuSection()`), and add an untitled divider with
 * `protected static bool $topbarMenuDivider = true` (or override `hasTopbarMenuDivider()`).
 */
trait InTopbarMenuSection
{
    /**
     * @return array<NavigationItem>
     */
    public static function getNavigationItems(): array
    {
        return array_map(
            static function (NavigationItem $item): NavigationItem {
                $item = TopbarMenuSection::apply($item, static::getTopbarMenuSection());

                return TopbarMenuSection::divider($item, static::hasTopbarMenuDivider());
            },
            parent::getNavigationItems(),
        );
    }

    public static function getTopbarMenuSection(): string|UnitEnum|null
    {
        return property_exists(static::class, 'topbarMenuSection') ? static::$topbarMenuSection : null;
    }

    public static function hasTopbarMenuDivider(): bool
    {
        return property_exists(static::class, 'topbarMenuDivider') ? (bool) static::$topbarMenuDivider : false;
    }
}
