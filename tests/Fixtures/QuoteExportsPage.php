<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus\Tests\Fixtures;

use Filament\Pages\Page;
use Petecoop\FilamentTopbarMenus\Concerns\InTopbarMenuSection;
use UnitEnum;

class QuoteExportsPage extends Page
{
    use InTopbarMenuSection;

    protected static string|UnitEnum|null $navigationGroup = 'Quotes';

    protected static ?int $navigationSort = 30;

    protected static string|UnitEnum|null $topbarMenuSection = 'Reports & exports';
}
