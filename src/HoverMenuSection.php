<?php

declare(strict_types=1);

namespace Petecoop\FilamentHoverMenus;

use Filament\Navigation\NavigationItem;

/**
 * Sections divide a group's hover menu, each with its title. Filament copies navigation items
 * before rendering them, so an item's section is kept in its extra attributes, which survive the
 * copy. Filament outputs extra attribute values unescaped, so the section is stored escaped.
 */
final class HoverMenuSection
{
    public const string ATTRIBUTE = 'data-hover-menu-section';

    public static function apply(NavigationItem $item, ?string $section): NavigationItem
    {
        if (blank($section)) {
            return $item;
        }

        return $item->extraAttributes([self::ATTRIBUTE => e($section)], merge: true);
    }

    public static function of(NavigationItem $item): ?string
    {
        $section = $item->getExtraAttributes()[self::ATTRIBUTE] ?? null;

        return is_string($section) ? html_entity_decode($section, ENT_QUOTES | ENT_HTML5) : null;
    }

    /**
     * Splits items into the menu's lists. A list starts when the section changes, and an item with
     * child items gets a list of its own, as in Filament's group dropdown. A list is titled when it
     * starts a section.
     *
     * @param  iterable<NavigationItem>  $items
     * @return array<int, array{title: ?string, items: array<NavigationItem>}>
     */
    public static function lists(iterable $items): array
    {
        $lists = [];
        $previous = null;

        foreach ($items as $item) {
            $section = self::of($item);
            $childItems = [...$item->getChildItems()];
            $startsSection = $previous === null || $previous['section'] !== $section;

            if ($startsSection || $childItems !== [] || $previous['hasChildItems']) {
                $lists[] = ['title' => $startsSection ? $section : null, 'items' => []];
            }

            $lists[array_key_last($lists)]['items'] = [
                ...$lists[array_key_last($lists)]['items'],
                $item,
                ...$childItems,
            ];
            $previous = ['section' => $section, 'hasChildItems' => $childItems !== []];
        }

        return $lists;
    }
}
