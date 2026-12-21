<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus\Tests\Fixtures;

use Filament\Support\Contracts\HasLabel;

enum CustomerGroup implements HasLabel
{
    case Customers;

    public function getLabel(): string
    {
        return 'Our customers';
    }
}
