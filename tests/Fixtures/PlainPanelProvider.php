<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus\Tests\Fixtures;

use Filament\Panel;
use Filament\PanelProvider;

class PlainPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return NavigationFixture::configure($panel->id('plain')->path('plain'));
    }
}
