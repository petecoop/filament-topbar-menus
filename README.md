# Filament Topbar Menus

Turn Filament top navigation groups into clickable links with richer hover dropdown menus, titled sections, and dividers.

With top navigation, a navigation group is a button that opens its items in a dropdown on click. This plugin lets you give a group a URL: clicking the group follows the link, and hovering shows its items, keeping the group's down arrow.

## Installation

```bash
composer require petecoop/filament-topbar-menus
```

Add the plugin to a panel that uses top navigation and give groups a URL:

```php
use Petecoop\FilamentTopbarMenus\TopbarMenusPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->topNavigation()
        ->plugin(
            TopbarMenusPlugin::make()
                ->groupUrl('Users', fn (): string => UserResource::getUrl()),
        );
}
```

Clear compiled views after installing, upgrading Filament, or uninstalling the package, so the topbar and sidebar are recompiled:

```bash
php artisan view:clear
```

## Usage

Put pages and resources in the group as usual with `$navigationGroup`. A group can be a string or an enum, and `groupUrl()` accepts either. Return `null` from a URL closure to fall back to Filament's default click dropdown (for example, based on permissions), or pass `openUrlInNewTab: true` to open the group link in a new tab.

```php
protected static string|UnitEnum|null $navigationGroup = 'Users';
```

To show an icon next to the group in the topbar, give the group an icon and leave its items without one. Filament's sidebar, which top navigation still uses on small screens, throws an exception when both a group and its items have icons.

```php
$panel->navigationGroups([
    NavigationGroup::make('Users')->icon(Heroicon::OutlinedUsers),
]);
```

Add links to the group from the panel, for example to open a page's action with `?action=name`:

```php
use Filament\Navigation\NavigationItem;

$panel->navigationItems([
    NavigationItem::make('Invite user')
        ->group('Users')
        ->url(fn (): string => UserResource::getUrl('index', ['action' => 'invite'])),
]);
```

When the group URL already points to a resource, you can hide that resource from the navigation so it isn't listed twice (as long as at least one other item in the group remains visible—Filament hides groups that have no visible items):

```php
public static function shouldRegisterNavigation(): bool
{
    return false;
}
```

- Clicking the group follows its URL.
- Hovering shows its visible items.
- With the keyboard, `Enter` follows the link and `ArrowDown` opens the menu.
- Roving menu focus with `ArrowUp`/`ArrowDown`, `Tab` close, and `Escape` focus return use Filament's menu dropdown behavior (Filament 5.12.7+).
- Groups without a URL (or whose URL closure returns `null`) keep Filament's own click dropdown.
- Without a fine pointer (`(pointer: fine)`), such as on a tablet, or on a touch tap on hybrid devices, tapping the group opens the menu instead, and the menu starts with a link to the group URL.

### Sections and dividers

Split a group's menu into sections, each with a title and a divider above it. Items without a section come first, untitled. `topbarMenuSection()` accepts a string, an enum, or a closure.

```php
NavigationItem::make('Product search')
    ->group('Quotes')
    ->topbarMenuSection('Tools');
```

To add an untitled divider above an item without starting a titled section, call `topbarMenuDivider()`:

```php
NavigationItem::make('Archived quotes')
    ->group('Quotes')
    ->topbarMenuDivider();
```

Resources and pages use the `InTopbarMenuSection` trait with `$topbarMenuSection` and/or `$topbarMenuDivider`:

```php
use Petecoop\FilamentTopbarMenus\Concerns\InTopbarMenuSection;

class PriceList extends Page
{
    use InTopbarMenuSection;

    protected static string|UnitEnum|null $navigationGroup = 'Quotes';

    protected static string|UnitEnum|null $topbarMenuSection = 'Tools';

    // Optional: add a divider above this item without starting a new titled section
    protected static bool $topbarMenuDivider = false;
}
```

Sections and dividers follow the items' navigation sort, so give items in the same section adjacent sorts. A section starts a new list whenever it changes, a divider starts a new list above that item, and an item with child items gets a list of its own, as in Filament's group dropdowns. The sidebar ignores sections and dividers.

`topbarMenuSection()` and `topbarMenuDivider()` are macros, so static analysis such as PHPStan may report them as unknown methods. You can call `TopbarMenuSection::apply($item, 'Tools')` and `TopbarMenuSection::divider($item)` directly instead. Both store metadata in the item's extra attributes (stripped when rendering topbar menu links), so if you call `->extraAttributes(...)` afterward, pass `merge: true` to preserve them.

### Sidebar

On small screens, top navigation uses Filament's sidebar. There, a group with a URL has its heading linked to the URL (with active state when on or beneath that URL) and stays expanded rather than collapsing. This also applies to panels that use the sidebar for navigation.

### Active state

A group is active when one of its items is active, or when the current URL is on the same host and at the group URL or beneath it (`/users` and `/users/5`, but not `/users-archive`). Pass `activeWhen` to decide yourself (useful if a group points to the panel root URL):

```php
TopbarMenusPlugin::make()
    ->groupUrl(
        'Users',
        fn (): string => UserResource::getUrl(),
        activeWhen: fn (): bool => request()->routeIs('filament.admin.resources.users.*'),
    );
```

### Position

Filament places every group after the ungrouped items. Pass `sort` to place the group among the ungrouped items by their navigation sort instead (or ahead of unsorted groups when there are no ungrouped items). An item with the same sort comes first.

```php
TopbarMenusPlugin::make()
    ->groupUrl('Users', fn (): string => UserResource::getUrl(), sort: -100);
```

Filament sends the panel's home URL to the first navigation item. When a group with a URL comes first, the panel home goes to the group URL instead.

## How it works

Filament's topbar view has no hook for group dropdowns, so the plugin changes that view as it compiles. It wraps the group dropdown so that groups with a URL use the plugin's component, and every other group keeps Filament's own markup. It changes the sidebar view the same way to link the headings of groups with a URL. Both views pass the navigation through the plugin to place groups with a `sort`, and the plugin replaces Filament's home redirect controller to follow the same order.

If a Filament release changes that markup so it no longer matches, the topbar stays unchanged and groups open on click again. The test suite checks the change still applies to the installed Filament version.

## Current constraints

- Hover menus are for top navigation. In the sidebar, groups with a URL get a linked heading instead (note that when `sidebarCollapsibleOnDesktop()` is collapsed to icons, Filament's icon dropdown header is not linked).
- Filament hides navigation groups that have no visible items, so a group with a `groupUrl` still needs at least one visible item.
