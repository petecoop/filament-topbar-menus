<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus;

use Closure;
use Filament\Http\Controllers\RedirectToHomeController as FilamentRedirectToHomeController;
use Filament\Navigation\NavigationItem;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Petecoop\FilamentTopbarMenus\Http\RedirectToHomeController;
use UnitEnum;

class TopbarMenusServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FilamentRedirectToHomeController::class, RedirectToHomeController::class);

        // Registered early, since panel providers build their navigation items while registering.
        NavigationItem::macro(
            'topbarMenuSection',
            /** Filament binds the macro to the item, so `$this` is the NavigationItem. */
            fn (string|UnitEnum|Closure|null $section): NavigationItem => TopbarMenuSection::apply($this, $section),
        );

        NavigationItem::macro(
            'topbarMenuDivider',
            /** Filament binds the macro to the item, so `$this` is the NavigationItem. */
            fn (bool|Closure $condition = true): NavigationItem => TopbarMenuSection::divider($this, $condition),
        );
    }

    public function boot(): void
    {
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'filament-topbar-menus');

        Blade::prepareStringsForCompilationUsing(ViewPatcher::patch(...));
    }
}
