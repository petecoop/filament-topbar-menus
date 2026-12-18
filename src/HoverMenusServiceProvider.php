<?php

declare(strict_types=1);

namespace Petecoop\FilamentHoverMenus;

use Filament\Http\Controllers\RedirectToHomeController as FilamentRedirectToHomeController;
use Filament\Navigation\NavigationItem;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Petecoop\FilamentHoverMenus\Http\RedirectToHomeController;

class HoverMenusServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FilamentRedirectToHomeController::class, RedirectToHomeController::class);

        // Registered early, since panel providers build their navigation items while registering.
        NavigationItem::macro(
            'hoverMenuSection',
            /** Filament binds the macro to the item, so `$this` is the NavigationItem. */
            fn (?string $section): NavigationItem => HoverMenuSection::apply($this, $section),
        );
    }

    public function boot(): void
    {
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'filament-hover-menus');

        Blade::prepareStringsForCompilationUsing(ViewPatcher::patch(...));
    }
}
