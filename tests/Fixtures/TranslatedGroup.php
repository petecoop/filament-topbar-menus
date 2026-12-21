<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus\Tests\Fixtures;

use Filament\Support\Contracts\HasLabel;

enum TranslatedGroup implements HasLabel
{
    case Accounts;

    public function getLabel(): string
    {
        return app()->getLocale() === 'fr' ? 'Comptes' : 'Accounts';
    }
}
