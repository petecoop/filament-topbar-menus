<?php

declare(strict_types=1);

namespace Petecoop\FilamentHoverMenus\Tests\Fixtures;

use Filament\Pages\Page;
use Petecoop\FilamentHoverMenus\Concerns\InHoverMenuSection;
use UnitEnum;

class QuoteExportsPage extends Page
{
    use InHoverMenuSection;

    protected static string|UnitEnum|null $navigationGroup = 'Quotes';

    protected static ?int $navigationSort = 30;

    protected static ?string $hoverMenuSection = 'Reports & exports';
}
