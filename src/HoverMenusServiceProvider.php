<?php

declare(strict_types=1);

namespace Petecoop\FilamentHoverMenus;

use Closure;
use Filament\Http\Controllers\RedirectToHomeController as FilamentRedirectToHomeController;
use Filament\Navigation\NavigationItem;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Petecoop\FilamentHoverMenus\Http\RedirectToHomeController;
use UnitEnum;

class HoverMenusServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FilamentRedirectToHomeController::class, RedirectToHomeController::class);

        // Registered early, since panel providers build their navigation items while registering.
        NavigationItem::macro(
            'hoverMenuSection',
            /** Filament binds the macro to the item, so `$this` is the NavigationItem. */
            fn (string|UnitEnum|Closure|null $section): NavigationItem => HoverMenuSection::apply($this, $section),
        );

        NavigationItem::macro(
            'hoverMenuDivider',
            /** Filament binds the macro to the item, so `$this` is the NavigationItem. */
            fn (bool|Closure $condition = true): NavigationItem => HoverMenuSection::divider($this, $condition),
        );
    }

    public function boot(): void
    {
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'filament-hover-menus');

        Blade::prepareStringsForCompilationUsing(ViewPatcher::patch(...));
    }
}
