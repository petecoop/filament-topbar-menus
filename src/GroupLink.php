<?php

declare(strict_types=1);

namespace Petecoop\FilamentHoverMenus;

use Closure;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

use function Filament\Support\original_request;

/**
 * The URL given to a navigation group, with when the group is active and where it is sorted.
 */
final readonly class GroupLink
{
    /**
     * @param  string|Closure(): string  $url
     * @param  (Closure(): bool)|null  $activeWhen
     */
    public function __construct(
        private string|Closure $url,
        private ?Closure $activeWhen = null,
        public ?int $sort = null,
    ) {}

    /**
     * The key a group is registered under: its label, matching how Filament labels enum groups.
     */
    public static function key(string|UnitEnum|Htmlable|null $group): string
    {
        return match (true) {
            $group instanceof HasLabel => self::key($group->getLabel()),
            $group instanceof UnitEnum => $group->name,
            $group instanceof Htmlable => $group->toHtml(),
            default => (string) $group,
        };
    }

    public function url(): string
    {
        return (string) value($this->url);
    }

    /**
     * Uses the active callback when given, otherwise whether the current URL is the link or beneath it.
     */
    public function isActive(): bool
    {
        if ($this->activeWhen !== null) {
            return (bool) value($this->activeWhen);
        }

        $linkPath = '/'.trim((string) parse_url($this->url(), PHP_URL_PATH), characters: '/');
        $currentPath = '/'.trim(original_request()->getPathInfo(), characters: '/');

        if ($linkPath === '/') {
            return $currentPath === '/';
        }

        return $currentPath === $linkPath || str_starts_with($currentPath, $linkPath.'/');
    }
}
