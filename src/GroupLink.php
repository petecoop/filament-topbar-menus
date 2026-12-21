<?php

declare(strict_types=1);

namespace Petecoop\FilamentTopbarMenus;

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
     * @param  string|Closure(): ?string  $url
     * @param  (Closure(): bool)|null  $activeWhen
     * @param  bool|Closure(): bool  $openInNewTab
     */
    public function __construct(
        private string|Closure $url,
        private ?Closure $activeWhen = null,
        public ?int $sort = null,
        private bool|Closure $openInNewTab = false,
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

    public function url(): ?string
    {
        $url = value($this->url);

        return is_string($url) && filled($url) ? $url : null;
    }

    public function shouldOpenInNewTab(): bool
    {
        return (bool) value($this->openInNewTab);
    }

    /**
     * Uses the active callback when given, otherwise whether the current URL is the link or beneath it.
     */
    public function isActive(): bool
    {
        if ($this->activeWhen !== null) {
            return (bool) value($this->activeWhen);
        }

        $url = $this->url();

        if ($url === null) {
            return false;
        }

        $linkHost = parse_url($url, PHP_URL_HOST);

        if (is_string($linkHost) && strcasecmp($linkHost, original_request()->getHost()) !== 0) {
            return false;
        }

        $linkPath = '/'.trim((string) parse_url($url, PHP_URL_PATH), characters: '/');
        $currentPath = '/'.trim(original_request()->getPathInfo(), characters: '/');

        if ($linkPath === '/') {
            return $currentPath === '/';
        }

        return $currentPath === $linkPath || str_starts_with($currentPath, $linkPath.'/');
    }
}
