<?php

declare(strict_types=1);

use Filament\Livewire\Sidebar;
use Filament\Livewire\Topbar;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Livewire\Livewire;
use Petecoop\FilamentHoverMenus\HoverMenuSection;
use Petecoop\FilamentHoverMenus\HoverMenusPlugin;
use Petecoop\FilamentHoverMenus\Tests\Fixtures\CustomerGroup;
use Petecoop\FilamentHoverMenus\ViewPatcher;

/**
 * @return array<string, string> The rendered topbar item markup keyed by group or item label.
 */
function topbar_items(string $html): array
{
    preg_match_all('/<li\b[^>]*class="[^"]*fi-topbar-item\b.*?<\/li>/s', $html, $matches);

    return collect($matches[0])
        ->keyBy(static fn (string $item): string => trim(strip_tags(
            (string) preg_replace(
                '/<span class="fi-topbar-item-label">\s*(.*?)\s*<\/span>.*/s',
                replacement: '$1',
                subject: $item,
            ),
        )))
        ->all();
}

function current_path(string $path): void
{
    app()->instance('originalRequest', Request::create($path));
}

it('boots as a panel plugin', function () {
    expect(HoverMenusPlugin::current())->toBeInstanceOf(HoverMenusPlugin::class);
});

it('patches the topbar view of the installed Filament version', function () {
    $template = (string) file_get_contents(
        dirname(__DIR__, levels: 2).'/vendor/filament/filament/resources/views/livewire/topbar.blade.php',
    );

    $patched = ViewPatcher::patch($template);

    expect(substr_count($patched, needle: '<x-filament-hover-menus::topbar-group :group="$group" />'))
        ->toBe(1)
        ->and(substr_count($patched, needle: '<x-filament::dropdown'))
        ->toBe(substr_count($template, needle: '<x-filament::dropdown'));
});

it('leaves other templates unchanged', function () {
    $template = '@if ($groupLabel) <x-filament::dropdown></x-filament::dropdown> @endif';

    expect(ViewPatcher::patch($template))->toBe($template);
});

it('links a group with a URL and shows its visible items in a hover menu', function () {
    current_path('/reports');

    $html = Livewire::test(Topbar::class)->html();
    $quotes = topbar_items($html)['Quotes'];

    expect($quotes)
        ->toContain('href="/quotes"', 'fi-topbar-group-toggle-icon')
        ->not->toContain('type="button"', 'fi-active')->and($html)->toContain(
            'x-on:mouseenter=',
            'href="/quotes?action=create"',
            'New quote',
            'href="/product-search"',
        )
        ->not->toContain('Hidden quote item');
});

it('adds a link to the group URL at the top of the menu for devices without a fine pointer', function () {
    $html = Livewire::test(Topbar::class)->html();
    $menu = substr($html, offset: (int) strpos($html, needle: 'role="menu"'));

    expect($html)
        ->toContain("window.matchMedia('(pointer: fine)')", 'x-on:click.capture=')
        ->and($menu)
        ->toMatch(
            '/^[^>]*>\s*<div[^>]*x-show="!\s*hasFinePointer"[^>]*>.*?<a\s+href="\/quotes".*?Quotes/s',
        );
});

it('marks a group active beneath its URL', function (string $path, bool $isActive) {
    current_path($path);

    $quotes = topbar_items(Livewire::test(Topbar::class)->html())['Quotes'];

    expect(str_contains($quotes, needle: 'fi-active'))->toBe($isActive);
})->with([
    'group URL' => ['/quotes', true],
    'beneath the group URL' => ['/quotes/123', true],
    'similar prefix' => ['/quotes-archive', false],
    'elsewhere' => ['/reports', false],
]);

it('marks a group active when one of its items is active', function () {
    current_path('/reports');
    $group = NavigationGroup::make('Quotes')->items([
        NavigationItem::make('New quote')->isActiveWhen(static fn (): bool => true),
    ]);

    expect(HoverMenusPlugin::current()?->isGroupActive($group))->toBeTrue();
});

it('resolves enum groups and custom active callbacks', function () {
    current_path('/customers');

    $customers = topbar_items(Livewire::test(Topbar::class)->html())[CustomerGroup::Customers->getLabel()];

    expect($customers)->toContain('href="/customers"')->not->toContain('fi-active');
});

it('places a sorted group among the ungrouped items and other groups after them', function () {
    expect(array_keys(topbar_items(Livewire::test(Topbar::class)->html())))
        ->toBe(['Dashboard', 'Quotes', 'Reports', CustomerGroup::Customers->getLabel(), 'Settings']);
});

it('keeps Filament\'s order of ungrouped items before groups', function () {
    $this->usePanel('plain');

    expect(array_keys(topbar_items(Livewire::test(Topbar::class)->html())))
        ->toBe(['Dashboard', 'Reports', CustomerGroup::Customers->getLabel(), 'Quotes', 'Settings']);
});

it('leaves groups without a URL as Filament dropdowns', function () {
    $html = Livewire::test(Topbar::class)->html();

    expect(topbar_items($html)['Settings'])
        ->toContain('type="button"')
        ->not
        ->toContain('href=')
        ->and(substr_count($html, needle: 'x-on:mouseenter='))
        ->toBe(2);
});

it('leaves panels without the plugin untouched', function () {
    $this->usePanel('plain');

    $html = Livewire::test(Topbar::class)->html();

    expect(HoverMenusPlugin::current())
        ->toBeNull()
        ->and($html)
        ->not
        ->toContain('x-on:mouseenter=', 'href="/quotes"')
        ->and(topbar_items($html)['Quotes'])
        ->toContain('type="button"');
});

it('sends the panel home to a group link that comes first', function () {
    $this
        ->actingAs(new GenericUser(['id' => 1]))
        ->get('/group-first')
        ->assertRedirect('/quotes');
});

it('leaves the panel home to Filament otherwise', function (string $path) {
    $this
        ->actingAs(new GenericUser(['id' => 1]))
        ->get($path)
        ->assertRedirect('/dashboard');
})->with([
    'group link after an ungrouped item' => ['/testing'],
    'panel without the plugin' => ['/plain'],
]);

it('renders the sidebar Filament shows on small screens', function () {
    Livewire::test(Sidebar::class)->assertOk()->assertSee(['Quotes', 'New quote', 'Product search']);
});

it('patches the sidebar view of the installed Filament version', function () {
    $template = (string) file_get_contents(
        dirname(__DIR__, levels: 2).'/vendor/filament/filament/resources/views/livewire/sidebar.blade.php',
    );

    $patched = ViewPatcher::patch($template);

    expect(substr_count($patched, needle: '::current()?->arrangeNavigation(filament()->getNavigation())'))
        ->toBe(1)
        ->and(substr_count($patched, needle: 'SidebarGroupLink::url($groupLabel)'))
        ->toBe(1);
});

it('patches the sidebar group view of the installed Filament version', function () {
    $template = (string) file_get_contents(
        dirname(__DIR__, levels: 2).'/vendor/filament/filament/resources/views/components/sidebar/group.blade.php',
    );

    expect(substr_count(ViewPatcher::patch($template), needle: 'SidebarGroupLink::url($label)'))->toBe(1);
});

it('splits the hover menu into titled sections', function () {
    $html = Livewire::test(Topbar::class)->html();
    $menu = substr($html, offset: (int) strpos($html, needle: 'role="menu"'));
    $lists = array_slice(explode('class="fi-dropdown-list"', $menu), offset: 1, length: 4);
    $text = static fn (string $list): string => trim((string) preg_replace(
        '/\s+/',
        replacement: ' ',
        subject: html_entity_decode(strip_tags('<x '.$list)),
    ));

    expect($text($lists[1]))
        ->toBe('New quote')
        ->and($lists[2])
        ->toContain('fi-dropdown-header')
        ->and($text($lists[2]))
        ->toBe('Tools Product search Price list')
        ->and($lists[3])
        ->toContain('fi-dropdown-header', 'Reports &amp; exports')
        ->not
        ->toContain('&amp;amp;')
        ->and($text($lists[3]))
        ->toStartWith('Reports & exports Quote Exports Page');
});

it('groups items into lists by section and gives items with child items their own list', function () {
    $item = static fn (string $label, ?string $section = null): NavigationItem => NavigationItem::make(
        $label,
    )->hoverMenuSection($section);

    $lists = HoverMenuSection::lists([
        $item('One'),
        $item('Two', section: 'Tools')->childItems([$item('Child')]),
        $item('Three', section: 'Tools'),
        $item('Four', section: 'Exports'),
        $item('Five'),
    ]);

    expect(array_map(
        static fn (array $list): array => [
            $list['title'],
            array_map(static fn (NavigationItem $item): string => (string) $item->getLabel(), $list['items']),
        ],
        $lists,
    ))->toBe([
        [null, ['One']],
        ['Tools', ['Two', 'Child']],
        [null, ['Three']],
        ['Exports', ['Four']],
        [null, ['Five']],
    ]);
});

it('links the sidebar heading of a group with a URL and keeps it expanded', function () {
    $groups = sidebar_groups(Livewire::test(Sidebar::class)->html());

    expect($groups['Quotes'])
        ->toContain('data-group-label="Quotes"', '<a href="/quotes"', 'class="fi-hover-menus-sidebar-link"')
        ->not->toContain('fi-sidebar-group-collapse-btn')->and($groups['Settings'])->toContain(
            'fi-sidebar-group-collapse-btn',
        )
        ->not->toContain('<a href="/settings');
});

it('leaves sidebar headings collapsible on panels without the plugin', function () {
    $this->usePanel('plain');

    expect(sidebar_groups(Livewire::test(Sidebar::class)->html())['Quotes'])
        ->toContain('fi-sidebar-group-collapse-btn')
        ->not->toContain('<a href="/quotes"');
});

/**
 * @return array<string, string> The rendered sidebar group markup keyed by the group's plain label.
 */
function sidebar_groups(string $html): array
{
    $parts = preg_split('/(?=<li\b[^>]*\bdata-group-label=)/', $html);

    if ($parts === false) {
        return [];
    }

    return collect($parts)
        ->filter(static fn (string $part): bool => str_contains($part, needle: 'data-group-label='))
        ->keyBy(static fn (string $part): string => trim(html_entity_decode(strip_tags(
            (string) preg_replace(
                '/^.*?<span class="fi-sidebar-group-label">(.*?)<\/span>.*$/s',
                replacement: '$1',
                subject: $part,
            ),
        ))))
        ->all();
}

it('adds the sidebar heading styles to panels using the plugin', function () {
    expect(FilamentView::renderHook(PanelsRenderHook::STYLES_AFTER)->toHtml())
        ->toContain('<style>', '.fi-hover-menus-sidebar-link');
});
