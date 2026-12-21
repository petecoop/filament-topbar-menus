<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus\Tests\Fixtures;

use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;

class NavigationFixture
{
    public static function configure(Panel $panel): Panel
    {
        return $panel
            ->topNavigation()
            ->pages([QuoteExportsPage::class])
            ->navigationGroups([
                NavigationGroup::make('Quotes')->icon(Heroicon::OutlinedDocumentText),
                NavigationGroup::make('Settings'),
            ])
            ->navigationItems([
                NavigationItem::make('New quote')->group('Quotes')->url('/quotes?action=create')->sort(10),
                NavigationItem::make('Product search')
                    ->group('Quotes')
                    ->url('/product-search')
                    ->sort(20)
                    ->topbarMenuSection('Tools'),
                NavigationItem::make('Price list')
                    ->group('Quotes')
                    ->url('/price-list')
                    ->sort(21)
                    ->topbarMenuSection('Tools'),
                NavigationItem::make('Hidden quote item')->group('Quotes')->url('/quotes/hidden')->hidden(),
                NavigationItem::make('Customer list')->group(CustomerGroup::Customers)->url('/customer-list'),
                NavigationItem::make('Users')->group('Settings')->url('/settings/users'),
                NavigationItem::make('Dashboard')->url('/dashboard')->sort(-10),
                NavigationItem::make('Reports')->url('/reports')->sort(10),
            ]);
    }
}
