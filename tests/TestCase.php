<?php

declare(strict_types=1);

namespace Petecoop\FilamentHoverMenus\Tests;

use Filament\Facades\Filament;
use Orchestra\Testbench\TestCase as Orchestra;
use Petecoop\FilamentHoverMenus\HoverMenusServiceProvider;
use Petecoop\FilamentHoverMenus\Tests\Fixtures\GroupFirstPanelProvider;
use Petecoop\FilamentHoverMenus\Tests\Fixtures\PlainPanelProvider;
use Petecoop\FilamentHoverMenus\Tests\Fixtures\TestPanelProvider;

abstract class TestCase extends Orchestra
{
    private static bool $viewsCleared = false;

    protected function getPackageProviders($app): array
    {
        return [
            \BladeUI\Icons\BladeIconsServiceProvider::class,
            \BladeUI\Heroicons\BladeHeroiconsServiceProvider::class,
            \Livewire\LivewireServiceProvider::class,
            \Filament\Support\SupportServiceProvider::class,
            \Filament\Actions\ActionsServiceProvider::class,
            \Filament\Schemas\SchemasServiceProvider::class,
            \Filament\Forms\FormsServiceProvider::class,
            \Filament\Infolists\InfolistsServiceProvider::class,
            \Filament\Notifications\NotificationsServiceProvider::class,
            \Filament\QueryBuilder\QueryBuilderServiceProvider::class,
            \Filament\Tables\TablesServiceProvider::class,
            \Filament\Widgets\WidgetsServiceProvider::class,
            \Filament\FilamentServiceProvider::class,
            HoverMenusServiceProvider::class,
            TestPanelProvider::class,
            PlainPanelProvider::class,
            GroupFirstPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', times: 32)));
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! self::$viewsCleared) {
            $this->artisan('view:clear');
            self::$viewsCleared = true;
        }

        $this->usePanel('testing');
    }

    protected function usePanel(string $id): void
    {
        Filament::setCurrentPanel(Filament::getPanel($id));
        Filament::bootCurrentPanel();
    }
}
