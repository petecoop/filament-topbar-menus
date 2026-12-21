@props([
    'group',
])

@php
    use Filament\Support\Icons\Heroicon;
    use Filament\Support\View\ComponentAttributeBag;
    use Filament\View\PanelsIconAlias;
    use Illuminate\Support\Str;
    use Petecoop\FilamentTopbarMenus\TopbarMenuSection;
    use Petecoop\FilamentTopbarMenus\TopbarMenusPlugin;

    $plugin = TopbarMenusPlugin::current();
    $groupLink = $plugin?->getGroupLink($group);
    $groupUrl = $groupLink?->url();
    $shouldOpenGroupUrlInNewTab = $groupLink?->shouldOpenInNewTab() ?? false;
    $isGroupActive = $group->isActive() || ($groupLink?->isActive() ?? false);
    $groupIcon = $group->getIcon();
    $groupLabel = (string) $group->getLabel();
    $menuId = 'fi-topbar-menu-'.Str::slug($groupLabel).'-'.substr(md5($groupLabel), 0, 8);

    $lists = TopbarMenuSection::lists($group->getItems());
@endphp

{{-- Without a fine pointer (or on touch taps), tapping opens the menu and its first item links to the group URL. --}}
<div
    x-data="{
        menuId: Symbol(),
        hoverCloseTimeout: null,
        hasFinePointer: window.matchMedia('(pointer: fine)').matches,
        lastPointerType: null,
        pointerQuery: null,
        pointerListener: null,
        init() {
            this.pointerQuery = window.matchMedia('(pointer: fine)');
            this.pointerListener = (event) => (this.hasFinePointer = event.matches);
            this.pointerQuery.addEventListener('change', this.pointerListener);
        },
        destroy() {
            clearTimeout(this.hoverCloseTimeout);
            this.pointerQuery?.removeEventListener('change', this.pointerListener);
        },
        usesTouchInteraction() {
            return !this.hasFinePointer || this.lastPointerType === 'touch';
        },
    }"
>
    <div
        x-data="filamentDropdown({ isMenu: true })"
        x-on:filament-topbar-menus-opened.window="
            if ($event.detail.menuId !== menuId) {
                clearTimeout(hoverCloseTimeout);
                close();
            }
        "
        x-on:pointerenter="
            if ($event.pointerType === 'mouse') {
                lastPointerType = 'mouse';
            }
        "
        x-on:mouseenter="
            if (!usesTouchInteraction()) {
                clearTimeout(hoverCloseTimeout);
                $dispatch('filament-topbar-menus-opened', { menuId });
                open('isMenu' in $data ? $event : $refs.trigger);
            }
        "
        x-on:mouseleave="
            if (!usesTouchInteraction()) {
                hoverCloseTimeout = setTimeout(() => close(), 150);
            }
        "
        {{ \Filament\Support\prepare_inherited_attributes(
            $group->getExtraTopbarAttributeBag(),
        )->class(['fi-dropdown']) }}
    >
        <div class="fi-dropdown-trigger">
            {{-- Enter follows the link instead of toggling the menu; ArrowDown opens the menu (natively in Filament 5.12.7+ or via the fallback below on earlier 5.x releases). On touch devices or touch taps, tapping toggles the menu and stops the events here so the link and wire:navigate never see them. --}}
            <div
                x-on:keydown.enter.stop
                x-on:keydown.arrow-down="
                    if (!('isMenu' in $data)) {
                        $event.preventDefault();
                        $dispatch('filament-topbar-menus-opened', { menuId });
                        open($refs.trigger);
                        $nextTick(() => {
                            Array.from(
                                $refs.panel?.querySelectorAll('.fi-dropdown-list-item') ?? [],
                            )
                                .find((item) => item.offsetParent !== null)
                                ?.focus();
                        });
                    }
                "
                x-on:pointerdown.capture="lastPointerType = $event.pointerType"
                x-on:mousedown.capture="usesTouchInteraction() && $event.stopPropagation()"
                x-on:mouseup.capture="usesTouchInteraction() && $event.stopPropagation()"
                x-on:click.capture="
                    if (usesTouchInteraction()) {
                        $event.preventDefault();
                        $event.stopPropagation();
                        $dispatch('filament-topbar-menus-opened', { menuId });
                        toggle('isMenu' in $data ? $event : $refs.trigger);
                    }
                "
            >
                <li @class(['fi-topbar-item', 'fi-active' => $isGroupActive])>
                    <a
                        x-ref="trigger"
                        {{ \Filament\Support\generate_href_html(
                            $groupUrl,
                            $shouldOpenGroupUrlInNewTab,
                        ) }}
                        @if ($isGroupActive)
                        aria-current="page"
                        @endif
                        class="fi-topbar-item-btn"
                    >
                        @if ($groupIcon)
                            {{ \Filament\Support\generate_icon_html(
                                $groupIcon,
                                attributes: (new ComponentAttributeBag)->class([
                                    'fi-topbar-item-icon',
                                ]),
                            ) }}
                        @endif

                        <span class="fi-topbar-item-label">
                            {{ $group->getLabel() }}
                        </span>

                        {{ \Filament\Support\generate_icon_html(
                            Heroicon::ChevronDown,
                            alias: PanelsIconAlias::TOPBAR_GROUP_TOGGLE_BUTTON,
                            attributes: (new ComponentAttributeBag)->class([
                                'fi-topbar-group-toggle-icon',
                            ]),
                        ) }}
                    </a>
                </li>
            </div>
        </div>

        <div
            x-cloak
            x-float.placement.bottom-start.flip.shift.offset="{ offset: 4, shift: { padding: 8 } }"
            x-ref="panel"
            x-transition:enter-start="fi-opacity-0"
            x-transition:leave-end="fi-opacity-0"
            role="menu"
            class="fi-dropdown-panel"
        >
            <x-filament::dropdown.list x-show="usesTouchInteraction()">
                <x-filament::dropdown.list.item
                    :color="$isGroupActive ? 'primary' : 'gray'"
                    :href="$groupUrl"
                    :target="$shouldOpenGroupUrlInNewTab ? '_blank' : null"
                    tag="a"
                    :aria-current="$isGroupActive ? 'page' : null"
                >
                    {{ $group->getLabel() }}
                </x-filament::dropdown.list.item>
            </x-filament::dropdown.list>

            @foreach ($lists as $listIndex => $list)
                @php
                    $sectionHeadingId = filled($list['title'])
                        ? "{$menuId}-section-{$listIndex}"
                        : null;
                @endphp

                <x-filament::dropdown.list :aria-labelledby="$sectionHeadingId">
                    @if (filled($list['title']))
                        <x-filament::dropdown.header
                            :id="$sectionHeadingId"
                            class="fi-topbar-menus-section-header"
                        >
                            {{ $list['title'] }}
                        </x-filament::dropdown.header>
                    @endif

                    @foreach ($list['items'] as $item)
                        @php
                            $isItemActive = $item->isActive();
                            $itemBadge = $item->getBadge();
                        @endphp

                        <x-filament::dropdown.list.item
                            :badge="$itemBadge"
                            :badge-color="$item->getBadgeColor($itemBadge)"
                            :badge-tooltip="$item->getBadgeTooltip($itemBadge)"
                            :color="$isItemActive ? 'primary' : 'gray'"
                            :href="$item->getUrl()"
                            :icon="$isItemActive
                                ? $item->getActiveIcon() ?? $item->getIcon()
                                : $item->getIcon()"
                            tag="a"
                            :target="$item->shouldOpenUrlInNewTab() ? '_blank' : null"
                            :aria-current="$isItemActive ? 'page' : null"
                            :attributes="\Filament\Support\prepare_inherited_attributes(
                                $item->getExtraAttributeBag()->except([
                                    TopbarMenuSection::ATTRIBUTE,
                                    TopbarMenuSection::DIVIDER_ATTRIBUTE,
                                ]),
                            )"
                        >
                            {{ $item->getLabel() }}
                        </x-filament::dropdown.list.item>
                    @endforeach
                </x-filament::dropdown.list>
            @endforeach
        </div>
    </div>
</div>
