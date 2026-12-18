<?php

declare(strict_types=1);

namespace Petecoop\FilamentHoverMenus\Http;

use Filament\Http\Controllers\RedirectToHomeController as FilamentRedirectToHomeController;
use Illuminate\Http\RedirectResponse;
use Petecoop\FilamentHoverMenus\HoverMenusPlugin;

/**
 * Sends the panel home to the first group in the topbar when a sorted group link comes first,
 * instead of Filament's first ungrouped item.
 */
final class RedirectToHomeController extends FilamentRedirectToHomeController
{
    public function __invoke(): RedirectResponse
    {
        $url = self::groupHomeUrl();

        return $url !== null ? redirect($url) : parent::__invoke();
    }

    /**
     * The URL of the first group link when it comes first in the arranged navigation, for signed-in
     * users of panels without tenancy. Otherwise null, leaving the home redirect to Filament.
     */
    private static function groupHomeUrl(): ?string
    {
        $plugin = HoverMenusPlugin::current();
        $panel = filament()->getCurrentOrDefaultPanel();

        if ($plugin === null || $panel->hasTenancy() || ! $panel->auth()->check()) {
            return null;
        }

        $firstGroup = $plugin->arrangeNavigation($panel->getNavigation())[0] ?? null;

        return $firstGroup === null ? null : $plugin->getGroupUrl($firstGroup);
    }
}
