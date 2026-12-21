<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus\Http;

use Filament\Http\Controllers\RedirectToHomeController as FilamentRedirectToHomeController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Petecoop\FilamentTopbarMenus\TopbarMenusPlugin;

/**
 * Sends the panel home to the first group in the topbar when a group link comes first, instead of
 * Filament's first navigation item.
 */
final class RedirectToHomeController extends FilamentRedirectToHomeController
{
    public function __invoke(): RedirectResponse
    {
        $url = self::groupHomeUrl();

        return $url !== null ? redirect($url) : parent::__invoke();
    }

    /**
     * The URL of the first group link when it comes first in the arranged navigation, for panels
     * without tenancy. Otherwise null, leaving the home redirect to Filament.
     */
    private static function groupHomeUrl(): ?string
    {
        $plugin = TopbarMenusPlugin::current();
        $panel = filament()->getCurrentOrDefaultPanel();

        if ($plugin === null || $panel === null || $panel->hasTenancy()) {
            return null;
        }

        if ($panel->hasLogin() && ! $panel->auth()->check()) {
            return null;
        }

        $firstGroup = Arr::first($plugin->arrangeNavigation($panel->getNavigation()));

        return $firstGroup === null ? null : $plugin->getGroupUrl($firstGroup);
    }
}
