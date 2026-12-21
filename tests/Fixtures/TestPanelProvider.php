<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus\Tests\Fixtures;

use Filament\Panel;
use Filament\PanelProvider;
use Petecoop\FilamentTopbarMenus\TopbarMenusPlugin;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return NavigationFixture::configure($panel->id('testing')->path('testing'))->plugin(
            TopbarMenusPlugin::make()
                ->groupUrl('Quotes', '/quotes', sort: 0)
                ->groupUrl(
                    CustomerGroup::Customers,
                    static fn (): string => '/customers',
                    activeWhen: static fn (): bool => false,
                ),
        );
    }
}
