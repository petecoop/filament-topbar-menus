<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use UnitEnum;

class TopbarMenusPlugin implements Plugin
{
    public const string ID = 'filament-topbar-menus';

    /** @var array<string, GroupLink> */
    protected array $groupLinks = [];

    /** @var array<int, array{group: UnitEnum, link: GroupLink}> */
    protected array $enumGroupLinks = [];

    private static ?string $styles = null;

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
            static function (): HtmlString {
                self::$styles ??= (string) file_get_contents(__DIR__.'/../resources/css/topbar-menus.css');
                $nonce = Vite::cspNonce();
                $nonceAttribute = filled($nonce) ? ' nonce="'.e($nonce).'"' : '';

                return new HtmlString('<style'.$nonceAttribute.'>'.self::$styles.'</style>');
            },
        );
    }

    public function boot(Panel $panel): void {}

    /**
     * Turns a top navigation group into a link to the URL, showing its items in a menu on hover.
     * The group is active when one of its items is, or by default when the current URL is the
     * group URL or beneath it. Filament places groups after ungrouped items; pass a sort to place
     * the group among ungrouped items by their navigation sort instead.
     *
     * @param  string|Closure(): ?string  $url
     * @param  (Closure(): bool)|null  $activeWhen
     * @param  bool|Closure(): bool  $openUrlInNewTab
     */
    public function groupUrl(
        string|UnitEnum $group,
        string|Closure $url,
        ?Closure $activeWhen = null,
        ?int $sort = null,
        bool|Closure $openUrlInNewTab = false,
    ): static {
        $link = new GroupLink($url, $activeWhen, $sort, $openUrlInNewTab);

        if ($group instanceof UnitEnum) {
            $this->enumGroupLinks[spl_object_id($group)] = ['group' => $group, 'link' => $link];

            return $this;
        }

        $this->groupLinks[GroupLink::key($group)] = $link;

        return $this;
    }

    public function getGroupLink(NavigationGroup|string|UnitEnum|Htmlable|null $group): ?GroupLink
    {
        $target = $group instanceof NavigationGroup ? $group->getLabel() : $group;

        if (blank($target)) {
            return null;
        }

        if ($target instanceof UnitEnum) {
            return $this->enumGroupLinks[spl_object_id($target)]['link'] ?? null;
        }

        $key = GroupLink::key($target);
        $link = $this->groupLinks[$key] ?? null;

        if ($link !== null) {
            return $link;
        }

        foreach ($this->enumGroupLinks as $entry) {
            if (GroupLink::key($entry['group']) === $key) {
                return $entry['link'];
            }
        }

        return null;
    }

    public function getGroupUrl(NavigationGroup|string|UnitEnum|Htmlable|null $group): ?string
    {
        return $this->getGroupLink($group)?->url();
    }

    public function isGroupActive(NavigationGroup $group): bool
    {
        return $group->isActive() || ($this->getGroupLink($group)?->isActive() ?? false);
    }

    /**
     * @param  array<NavigationGroup>  $navigation
     * @return array<NavigationGroup>
     */
    public function arrangeNavigation(array $navigation): array
    {
        return NavigationArranger::arrange(
            $navigation,
            fn (NavigationGroup $group): ?int => $this->getGroupLink($group)?->sort,
        );
    }

    /**
     * Resolves the plugin from the current panel, when that panel uses it.
     */
    public static function current(): ?self
    {
        $panel = filament()->getCurrentOrDefaultPanel();

        if ($panel === null || ! $panel->hasPlugin(self::ID)) {
            return null;
        }

        $plugin = $panel->getPlugin(self::ID);

        return $plugin instanceof self ? $plugin : null;
    }
}
