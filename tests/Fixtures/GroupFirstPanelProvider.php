<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus\Tests\Fixtures;

use Filament\Panel;
use Filament\PanelProvider;
use Petecoop\FilamentTopbarMenus\TopbarMenusPlugin;

class GroupFirstPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return NavigationFixture::configure($panel->id('group-first')->path('group-first'))->plugin(
            TopbarMenusPlugin::make()->groupUrl('Quotes', '/quotes', sort: -20),
        );
    }
}
