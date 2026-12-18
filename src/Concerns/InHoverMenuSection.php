<?php

declare(strict_types=1);

namespace Petecoop\FilamentHoverMenus\Concerns;

use Filament\Navigation\NavigationItem;
use Petecoop\FilamentHoverMenus\HoverMenuSection;

/**
 * Places a resource's or page's navigation items in a hover menu section. Set the section with a
 * `protected static ?string $hoverMenuSection` property, or override `getHoverMenuSection()`.
 */
trait InHoverMenuSection
{
    /**
     * @return array<NavigationItem>
     */
    public static function getNavigationItems(): array
    {
        return array_map(
            static fn (NavigationItem $item): NavigationItem => HoverMenuSection::apply(
                $item,
                static::getHoverMenuSection(),
            ),
            parent::getNavigationItems(),
        );
    }

    public static function getHoverMenuSection(): ?string
    {
        return property_exists(static::class, 'hoverMenuSection') ? static::$hoverMenuSection : null;
    }
}
