<?php

declare(strict_types=1);

namespace Petecoop\FilamentHoverMenus;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;
use UnitEnum;

class HoverMenusPlugin implements Plugin
{
    public const string ID = 'filament-hover-menus';

    /** @var array<string, GroupLink> */
    protected array $groupLinks = [];

    public static function make(): static
    {
        return new static;
    }

    public function getId(): string
    {
        return self::ID;
    }

    public function register(Panel $panel): void
    {
        $panel->renderHook(
            PanelsRenderHook::STYLES_AFTER,
            static fn (): HtmlString => new HtmlString(
                '<style>'.file_get_contents(__DIR__.'/../resources/css/hover-menus.css').'</style>',
            ),
        );
    }

    public function boot(Panel $panel): void {}

    /**
     * Turns a top navigation group into a link to the URL, showing its items in a menu on hover.
     * The group is active when one of its items is, or by default when the current URL is the
     * group URL or beneath it. Filament places groups after ungrouped items; pass a sort to place
     * the group among ungrouped items by their navigation sort instead.
     *
     * @param  string|Closure(): string  $url
     * @param  (Closure(): bool)|null  $activeWhen
     */
    public function groupUrl(
        string|UnitEnum $group,
        string|Closure $url,
        ?Closure $activeWhen = null,
        ?int $sort = null,
    ): static {
        $this->groupLinks[GroupLink::key($group)] = new GroupLink($url, $activeWhen, $sort);

        return $this;
    }

    public function getGroupUrl(NavigationGroup $group): ?string
    {
        return $this->groupLink($group)?->url();
    }

    public function isGroupActive(NavigationGroup $group): bool
    {
        return $group->isActive() || ($this->groupLink($group)?->isActive() ?? false);
    }

    /**
     * @param  array<NavigationGroup>  $navigation
     * @return array<NavigationGroup>
     */
    public function arrangeNavigation(array $navigation): array
    {
        return NavigationArranger::arrange(
            $navigation,
            fn (NavigationGroup $group): ?int => $this->groupLink($group)?->sort,
        );
    }

    /**
     * Resolves the plugin from the current panel, when that panel uses it.
     */
    public static function current(): ?self
    {
        $panel = filament()->getCurrentOrDefaultPanel();

        if (! $panel->hasPlugin(self::ID)) {
            return null;
        }

        $plugin = $panel->getPlugin(self::ID);

        return $plugin instanceof self ? $plugin : null;
    }

    private function groupLink(NavigationGroup $group): ?GroupLink
    {
        return $this->groupLinks[GroupLink::key($group->getLabel())] ?? null;
    }
}
