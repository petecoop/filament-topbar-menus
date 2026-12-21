<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus;

use Closure;
use Filament\Navigation\NavigationItem;
use Filament\Support\Contracts\HasLabel;
use UnitEnum;

/**
 * Sections and dividers split a group's topbar menu into separate dropdown lists. Filament copies
 * navigation items before rendering them, so metadata is kept in extra attributes, which survive
 * the copy. Filament outputs extra attribute values unescaped, so section titles are stored escaped.
 */
final class TopbarMenuSection
{
    public const string ATTRIBUTE = 'data-topbar-menu-section';

    public const string DIVIDER_ATTRIBUTE = 'data-topbar-menu-divider';

    /**
     * @param  string|UnitEnum|Closure(): (string|UnitEnum|null)|null  $section
     */
    public static function apply(NavigationItem $item, string|UnitEnum|Closure|null $section): NavigationItem
    {
        if ($section === null) {
            return $item;
        }

        return $item->extraAttributes(static function () use ($section): array {
            $resolved = self::resolve($section);

            return $resolved === null ? [] : [self::ATTRIBUTE => e($resolved)];
        }, merge: true);
    }

    /**
     * @param  bool|Closure(): bool  $condition
     */
    public static function divider(NavigationItem $item, bool|Closure $condition = true): NavigationItem
    {
        if ($condition === false) {
            return $item;
        }

        return $item->extraAttributes(
            static fn (): array => value($condition) ? [self::DIVIDER_ATTRIBUTE => '1'] : [],
            merge: true,
        );
    }

    public static function of(NavigationItem $item): ?string
    {
        $section = $item->getExtraAttributes()[self::ATTRIBUTE] ?? null;

        return is_string($section) ? html_entity_decode($section, ENT_QUOTES | ENT_HTML5) : null;
    }

    public static function hasDivider(NavigationItem $item): bool
    {
        return ($item->getExtraAttributes()[self::DIVIDER_ATTRIBUTE] ?? null) !== null;
    }

    /**
     * Splits items into the menu's lists. A list starts when the section changes, when an item
     * requests a divider above it, and an item with child items gets a list of its own, as in
     * Filament's group dropdown. A list is titled when it starts a section.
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

            if ($startsSection || self::hasDivider($item) || $childItems !== [] || $previous['hasChildItems']) {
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

    /**
     * @param  string|UnitEnum|Closure(): (string|UnitEnum|null)|null  $section
     */
    private static function resolve(string|UnitEnum|Closure|null $section): ?string
    {
        $value = value($section);

        $resolved = match (true) {
            $value instanceof HasLabel => (string) $value->getLabel(),
            $value instanceof UnitEnum => $value->name,
            is_string($value) => $value,
            default => null,
        };

        return filled($resolved) ? $resolved : null;
    }
}
