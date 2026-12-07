<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class SettingsService
{
    private const CACHE_KEY = 'mutarobookit.settings';

    /**
     * @return array<string, string|null>
     */
    public function all(): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Cache::rememberForever(self::CACHE_KEY, function (): array {
                return Setting::query()->pluck('value', 'key')->all();
            });
        } catch (Throwable) {
            return [];
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->get($key);

        return $value === null ? $default : filter_var($value, FILTER_VALIDATE_BOOL);
    }

    public function integer(string $key, int $default = 0): int
    {
        $value = $this->get($key);

        return $value === null ? $default : (int) $value;
    }

    public function rule(string $name): int
    {
        $default = (int) config("mutarobookit.rules.{$name}", 0);

        return max(0, $this->integer("rules.{$name}", $default));
    }

    public function campusName(): string
    {
        return (string) $this->get('campus.name', config('mutarobookit.campus_name'));
    }

    public function campusShortName(): string
    {
        return (string) $this->get('campus.short_name', config('mutarobookit.campus_short_name'));
    }

    public function campusTagline(): string
    {
        return (string) $this->get('campus.tagline', config('mutarobookit.campus_tagline'));
    }

    public function campusLogoPath(): ?string
    {
        $path = $this->get('campus.logo_path');

        return $path ? (string) $path : null;
    }

    public function campusLogoUrl(): ?string
    {
        $path = $this->campusLogoPath();

        return $path ? asset('storage/'.$path) : null;
    }

    public function content(string $key): string
    {
        $default = (string) config("mutarobookit.content.{$key}", '');

        return (string) $this->get("content.{$key}", $default);
    }

    /**
     * @return array<string, string>
     */
    public function contentAll(): array
    {
        $content = [];

        foreach (array_keys((array) config('mutarobookit.content', [])) as $key) {
            $content[$key] = $this->content($key);
        }

        return $content;
    }

    /**
     * @return list<string>
     */
    public function emailDomains(string $role): array
    {
        $configured = $this->get("email_domains.{$role}");
        $domains = $configured !== null
            ? explode(',', (string) $configured)
            : (array) config("mutarobookit.email_domains.{$role}", []);

        return array_values(array_filter(array_map(
            fn (string $domain): string => strtolower(ltrim(trim($domain), '@')),
            $domains
        )));
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $value = implode(',', $value);
            }

            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            Setting::query()->firstOrCreate(
                ['key' => $key],
                [
                    'label' => Str::headline(str_replace('.', ' ', $key)),
                    'group' => Str::before($key, '.'),
                    'type' => is_int($value) ? 'integer' : 'string',
                ]
            )->update(['value' => $value === null ? null : (string) $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
