<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus;

use Closure;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;

/**
 * Places sorted groups among the ungrouped navigation items, or ahead of unsorted groups when
 * there are no ungrouped items. Filament renders ungrouped items as one group ahead of every other
 * group, so the ungrouped items are split around the sorted groups.
 */
final class NavigationArranger
{
    /**
     * @param  array<NavigationGroup>  $navigation
     * @param  Closure(NavigationGroup): ?int  $sortFor
     * @return array<NavigationGroup>
     */
    public static function arrange(array $navigation, Closure $sortFor): array
    {
        $sortedGroups = array_filter(
            $navigation,
            static fn (NavigationGroup $group): bool => $sortFor($group) !== null,
        );

        if ($sortedGroups === []) {
            return $navigation;
        }

        $ungroupedIndex = self::ungroupedIndex($navigation);
        $entries = [];

        if ($ungroupedIndex !== null) {
            foreach ($navigation[$ungroupedIndex]->getItems() as $item) {
                $entries[] = ['sort' => $item->getSort(), 'entry' => $item];
            }
        }

        foreach ($sortedGroups as $group) {
            $entries[] = ['sort' => (int) $sortFor($group), 'entry' => $group];
        }

        // A stable sort keeps items ahead of a group with the same sort, and otherwise keeps their order.
        usort($entries, static fn (array $first, array $second): int => $first['sort'] <=> $second['sort']);

        $remainingGroups = array_filter(
            $navigation,
            static fn (NavigationGroup $group, int|string $index): bool => $index !== $ungroupedIndex
            && ! in_array($group, $sortedGroups, strict: true),
            ARRAY_FILTER_USE_BOTH,
        );

        return [...self::chunkItems(array_column($entries, column_key: 'entry')), ...array_values($remainingGroups)];
    }

    /**
     * @param  array<NavigationGroup>  $navigation
     */
    private static function ungroupedIndex(array $navigation): int|string|null
    {
        foreach ($navigation as $index => $group) {
            if (blank($group->getLabel())) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Collects each run of items between groups into an ungrouped group.
     *
     * @param  array<NavigationItem|NavigationGroup>  $entries
     * @return array<NavigationGroup>
     */
    private static function chunkItems(array $entries): array
    {
        $arranged = [];
        $items = [];

        foreach ($entries as $entry) {
            if ($entry instanceof NavigationItem) {
                $items[] = $entry;

                continue;
            }

            if ($items !== []) {
                $arranged[] = NavigationGroup::make()->items($items);
                $items = [];
            }

            $arranged[] = $entry;
        }

        if ($items !== []) {
            $arranged[] = NavigationGroup::make()->items($items);
        }

        return $arranged;
    }
}
