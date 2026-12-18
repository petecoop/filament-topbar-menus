@props([
    'group',
])

@php
    use Filament\Support\Icons\Heroicon;
    use Filament\Support\View\ComponentAttributeBag;
    use Filament\View\PanelsIconAlias;
    use Petecoop\FilamentHoverMenus\HoverMenuSection;
    use Petecoop\FilamentHoverMenus\HoverMenusPlugin;

    $plugin = HoverMenusPlugin::current();
    $groupUrl = $plugin->getGroupUrl($group);
    $isGroupActive = $plugin->isGroupActive($group);
    $groupIcon = $group->getIcon();

    $lists = HoverMenuSection::lists($group->getItems());
@endphp

{{-- Without a fine pointer, such as on a tablet, a tap opens the menu and its first item links to the group URL. --}}
<div
    x-data="{
        hoverCloseTimeout: null,
        hasFinePointer: window.matchMedia('(pointer: fine)').matches,
        pointerQuery: null,
        pointerListener: null,
        init() {
            this.pointerQuery = window.matchMedia('(pointer: fine)');
            this.pointerListener = (event) => (this.hasFinePointer = event.matches);
            this.pointerQuery.addEventListener('change', this.pointerListener);
        },
        destroy() {
            this.pointerQuery?.removeEventListener('change', this.pointerListener);
        },
    }"
>
    <div
        x-data="filamentDropdown({ isMenu: true })"
        x-on:mouseenter="
            if (hasFinePointer) {
                clearTimeout(hoverCloseTimeout);
                open($event);
            }
        "
        x-on:mouseleave="
            if (hasFinePointer) {
                hoverCloseTimeout = setTimeout(() => close(), 150);
            }
        "
        {{ \Filament\Support\prepare_inherited_attributes(
            $group->getExtraTopbarAttributeBag(),
        )->class(['fi-dropdown']) }}
    >
        <div class="fi-dropdown-trigger">
            {{-- Enter follows the link instead of toggling the menu; the arrow keys still open it. Without a fine pointer, a tap toggles the menu: the events stop here so the link, and wire:navigate, never see them. --}}
            <div
                x-on:keydown.enter.stop
                x-on:mousedown.capture="hasFinePointer || $event.stopPropagation()"
                x-on:mouseup.capture="hasFinePointer || $event.stopPropagation()"
                x-on:click.capture="
                    if (!hasFinePointer) {
                        $event.preventDefault();
                        $event.stopPropagation();
                        toggle($event);
                    }
                "
            >
                <li @class(['fi-topbar-item', 'fi-active' => $isGroupActive])>
                    <a
                        {{ \Filament\Support\generate_href_html($groupUrl) }}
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
            x-float.placement.bottom-start.flip.offset="{ offset: 4 }"
            x-ref="panel"
            x-transition:enter-start="fi-opacity-0"
            x-transition:leave-end="fi-opacity-0"
            role="menu"
            class="fi-dropdown-panel"
        >
            <x-filament::dropdown.list x-show="!hasFinePointer">
                <x-filament::dropdown.list.item
                    :color="$isGroupActive ? 'primary' : 'gray'"
                    :href="$groupUrl"
                    tag="a"
                    :aria-current="$isGroupActive ? 'page' : null"
                >
                    {{ $group->getLabel() }}
                </x-filament::dropdown.list.item>
            </x-filament::dropdown.list>

            @foreach ($lists as $list)
                <x-filament::dropdown.list>
                    @if (filled($list['title']))
                        <x-filament::dropdown.header style="padding: 0.5rem 0.5rem 0.25rem">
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
                                $item->getExtraAttributeBag(),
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
