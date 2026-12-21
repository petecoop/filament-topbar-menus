<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus;

/**
 * Patches Filament's topbar and sidebar views as they compile. Both pass the navigation through
 * the plugin so sorted groups are placed among the ungrouped items. The topbar renders groups
 * given a URL as a hover menu, and the sidebar renders them with a linked heading that does not
 * collapse. Every other group keeps Filament's own markup. Any other template, or a view whose
 * markup no longer matches, is returned unchanged.
 */
class ViewPatcher
{
    private const string TOPBAR_MARKER = 'fi-topbar-nav-groups';

    private const string SIDEBAR_MARKER = 'fi-sidebar-nav-groups';

    private const string SIDEBAR_GROUP_LABEL_MARKER = 'fi-sidebar-group-label';

    private const string NAVIGATION_STATEMENT = '$navigation = filament()->getNavigation();';

    private const string TOPBAR_GROUP_DROPDOWN_PATTERN = '/(@if\s*\(\$groupLabel\)\s*)(<x-filament::dropdown\b.*?<\/x-filament::dropdown>)/s';

    private const string SIDEBAR_GROUP_STATEMENT = '$groupExtraSidebarAttributeBag = $group->getExtraSidebarAttributeBag();';

    private const string SIDEBAR_GROUP_LABEL_PATTERN = '/(<span class="fi-sidebar-group-label">\s*)\{\{ \$label \}\}(\s*<\/span>)/';

    public static function patch(string $template): string
    {
        if (
            str_contains($template, self::SIDEBAR_GROUP_LABEL_MARKER)
            && preg_match(self::SIDEBAR_GROUP_LABEL_PATTERN, $template) === 1
        ) {
            return self::patchSidebarGroup($template);
        }

        $isTopbar = str_contains($template, self::TOPBAR_MARKER);
        $isSidebar = str_contains($template, self::SIDEBAR_MARKER);

        if (! $isTopbar && ! $isSidebar) {
            return $template;
        }

        $template = self::replaceOnce(
            $template,
            self::NAVIGATION_STATEMENT,
            '$navigation = \\'
            .TopbarMenusPlugin::class
            .'::current()?->arrangeNavigation(filament()->getNavigation()) ?? filament()->getNavigation();',
        );

        return $isTopbar ? self::patchTopbar($template) : self::patchSidebar($template);
    }

    private static function patchTopbar(string $template): string
    {
        return (
            preg_replace_callback(
                pattern: self::TOPBAR_GROUP_DROPDOWN_PATTERN,
                callback: static fn (array $matches): string => (
                    $matches[1]
                    .'@if (\\'
                    .TopbarMenusPlugin::class
                    .'::current()?->getGroupUrl($group) !== null)'
                    .PHP_EOL
                    .'<x-filament-topbar-menus::topbar-group :group="$group" />'
                    .PHP_EOL
                    .'@else'
                    .PHP_EOL
                    .$matches[2]
                    .PHP_EOL
                    .'@endif'
                ),
                subject: $template,
                limit: 1,
            ) ?? $template
        );
    }

    private static function patchSidebar(string $template): string
    {
        return self::replaceOnce(
            $template,
            self::SIDEBAR_GROUP_STATEMENT,
            self::SIDEBAR_GROUP_STATEMENT
            .PHP_EOL
            .'if (\\'
            .SidebarGroupLink::class
            .'::url($groupLabel) !== null) { $isGroupCollapsible = false; $isGroupActive = $isGroupActive || \\'
            .SidebarGroupLink::class
            .'::isActive($groupLabel); }',
        );
    }

    /**
     * Links the heading of Filament's sidebar group component when its label belongs to a group with a URL.
     */
    private static function patchSidebarGroup(string $template): string
    {
        return (
            preg_replace_callback(
                pattern: self::SIDEBAR_GROUP_LABEL_PATTERN,
                callback: static fn (array $matches): string => (
                    $matches[1]
                    .'@if ((! $subNavigation) && (($topbarMenuGroupUrl = \\'
                    .SidebarGroupLink::class
                    .'::url($label)) !== null))'
                    .PHP_EOL
                    .'<a {{ \\Filament\\Support\\generate_href_html($topbarMenuGroupUrl, \\'
                    .SidebarGroupLink::class
                    .'::shouldOpenInNewTab($label)) }} @if (\\'
                    .SidebarGroupLink::class
                    .'::isActive($label)) aria-current="page" @endif x-init="if ($store.sidebar?.groupIsCollapsed?.(label)) { $store.sidebar.toggleCollapsedGroup(label) }" class="fi-topbar-menus-sidebar-link">{{ $label }}</a>'
                    .PHP_EOL
                    .'@else'
                    .PHP_EOL
                    .'{{ $label }}'
                    .PHP_EOL
                    .'@endif'
                    .$matches[2]
                ),
                subject: $template,
                limit: 1,
            ) ?? $template
        );
    }

    private static function replaceOnce(string $template, string $search, string $replace): string
    {
        $position = strpos($template, $search);

        if ($position === false) {
            return $template;
        }

        return substr_replace($template, $replace, $position, strlen($search));
    }
}
