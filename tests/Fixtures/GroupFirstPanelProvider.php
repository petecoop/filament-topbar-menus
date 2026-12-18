<?php

declare(strict_types=1);

namespace Petecoop\FilamentHoverMenus\Tests\Fixtures;

use Filament\Panel;
use Filament\PanelProvider;
use Petecoop\FilamentHoverMenus\HoverMenusPlugin;

class GroupFirstPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return NavigationFixture::configure($panel->id('group-first')->path('group-first'))->plugin(
            HoverMenusPlugin::make()->groupUrl('Quotes', '/quotes', sort: -20),
        );
    }
}
