# Filament Hover Menus

Turn Filament top navigation groups into links that show their items on hover.

With top navigation, a navigation group is a button that opens its items in a dropdown on click. This plugin lets you give a group a URL: clicking the group follows the link, and hovering shows its items, keeping the group's down arrow.

## Installation

```bash
composer require petecoop/filament-hover-menus
```

Add the plugin to a panel that uses top navigation and give groups a URL:

```php
use Petecoop\FilamentHoverMenus\HoverMenusPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->topNavigation()
        ->plugin(
            HoverMenusPlugin::make()
                ->groupUrl('Users', fn (): string => UserResource::getUrl()),
        );
}
```

Clear compiled views after installing or upgrading Filament, so the topbar is recompiled:

```bash
php artisan view:clear
```

## Usage

Put pages and resources in the group as usual with `$navigationGroup`. A group can be a string or an enum, and `groupUrl()` accepts either.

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

When the group URL already points to a resource, you can hide that resource from the navigation so it isn't listed twice:

```php
public static function shouldRegisterNavigation(): bool
{
    return false;
}
```

- Clicking the group follows its URL.
- Hovering shows its visible items.
- With the keyboard, Enter follows the link and the down arrow opens the menu.
- Groups without a URL keep Filament's own click dropdown.
- Without a fine pointer (`(pointer: fine)`), such as on a tablet, tapping the group opens the menu instead, and the menu starts with a link to the group URL.

### Sections

Split a group's menu into sections, each with a title and a divider above it. Items without a section come first, untitled.

```php
NavigationItem::make('Product search')
    ->group('Quotes')
    ->hoverMenuSection('Tools');
```

Resources and pages use the `InHoverMenuSection` trait and a `$hoverMenuSection` property:

```php
use Petecoop\FilamentHoverMenus\Concerns\InHoverMenuSection;

class PriceList extends Page
{
    use InHoverMenuSection;

    protected static string|UnitEnum|null $navigationGroup = 'Quotes';

    protected static ?string $hoverMenuSection = 'Tools';
}
```

Sections follow the items' navigation sort, so give items in the same section adjacent sorts. A section starts a new list whenever it changes, and an item with child items gets a list of its own, as in Filament's group dropdowns. The sidebar ignores sections.

`hoverMenuSection()` is a macro, so static analysis such as PHPStan may report it as an unknown method. The section is stored in the item's extra attributes as `data-hover-menu-section`, so it also appears on the item's links.

### Sidebar

On small screens, top navigation uses Filament's sidebar. There, a group with a URL has its heading linked to the URL and can't be collapsed, so its items always show. This also applies to panels that use the sidebar for navigation.

### Active state

A group is active when one of its items is active, or when the current URL is the group URL or beneath it (`/users` and `/users/5`, but not `/users-archive`). Pass `activeWhen` to decide yourself:

```php
HoverMenusPlugin::make()
    ->groupUrl(
        'Users',
        fn (): string => UserResource::getUrl(),
        activeWhen: fn (): bool => request()->routeIs('filament.admin.resources.users.*'),
    );
```

### Position

Filament places every group after the ungrouped items. Pass `sort` to place the group among the ungrouped items by their navigation sort instead. An item with the same sort comes first.

```php
HoverMenusPlugin::make()
    ->groupUrl('Users', fn (): string => UserResource::getUrl(), sort: -100);
```

Filament sends the panel's home URL to the first navigation item. When a group comes first, the panel home goes to the group URL instead.

## How it works

Filament's topbar view has no hook for group dropdowns, so the plugin changes that view as it compiles. It wraps the group dropdown so that groups with a URL use the plugin's component, and every other group keeps Filament's own markup. It changes the sidebar view the same way to link the headings of groups with a URL. Both views pass the navigation through the plugin to place groups with a `sort`, and the plugin replaces Filament's home redirect controller to follow the same order.

If a Filament release changes that markup so it no longer matches, the topbar stays unchanged and groups open on click again. The test suite checks the change still applies to the installed Filament version.

## Current constraints

- Hover menus are for top navigation. In the sidebar, groups with a URL get a linked heading instead.
