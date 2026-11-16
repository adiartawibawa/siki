<?php

namespace App\Support;

use App\Enums\Ability;
use App\Enums\ApiScope;
use App\Models\Role;
use Composer\InstalledVersions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Inventaris Core yang dihitung dari kode dan basis data yang sedang berjalan, bukan ditulis tangan,
 * sehingga tidak bisa basi. Dipakai halaman Docs dan perintah `php artisan core:inventory`.
 */
final class Inventory
{
    /** @return array<string, mixed> */
    public static function all(): array
    {
        return [
            'packages' => self::packages(),
            'routes' => self::routes(),
            'permissions' => self::permissions(),
            'roles' => self::roles(),
            'api' => self::api(),
            'search' => self::search(),
            'components' => self::components(),
            'config' => self::config(),
        ];
    }

    /** @return array<string, string|null> */
    private static function packages(): array
    {
        $names = [
            'laravel/framework', 'livewire/livewire', 'laravel/fortify', 'laravel/sanctum',
            'spatie/laravel-permission', 'spatie/laravel-settings', 'dedoc/scramble', 'pestphp/pest',
        ];

        return collect($names)
            ->mapWithKeys(fn (string $p) => [$p => InstalledVersions::isInstalled($p) ? InstalledVersions::getPrettyVersion($p) : null])
            ->all() + ['php' => PHP_VERSION];
    }

    /** @return list<array{method: string, uri: string, name: ?string, middleware: list<string>}> */
    private static function routes(): array
    {
        // Rute internal framework dan paket yang bukan bagian Core.
        $skip = ['livewire', 'sanctum', 'docs', 'up', 'storage', '_'];

        return collect(Route::getRoutes()->getRoutes())
            ->reject(fn ($r) => Str::startsWith($r->uri(), $skip))
            ->map(fn ($r) => [
                'method' => collect($r->methods())->reject(fn ($m) => $m === 'HEAD')->implode('|'),
                'uri' => '/' . ltrim($r->uri(), '/'),
                'name' => $r->getName(),
                'middleware' => collect($r->gatherMiddleware())
                    ->map(fn ($m) => is_string($m) ? $m : 'Closure')->values()->all(),
            ])
            ->sortBy('uri')->values()->all();
    }

    /** @return list<array{name: string, label: string, group: string, roles: list<string>}> */
    private static function permissions(): array
    {
        $holders = rescue(
            fn () => Role::with('permissions:id,name')->orderByDesc('level')->get()
                ->mapWithKeys(fn ($role) => [$role->name => $role->permissions->pluck('name')->all()])->all(),
            [],
            false,
        );

        return collect(Ability::cases())->map(fn (Ability $a) => [
            'name' => $a->value,
            'label' => $a->label(),
            'group' => $a->group(),
            'roles' => collect($holders)->filter(fn (array $perms) => in_array($a->value, $perms, true))->keys()->all(),
        ])->all();
    }

    /** @return list<array{name: string, level: int, system: bool, permissions: int, users: int}> */
    private static function roles(): array
    {
        return rescue(
            fn () => Role::withCount(['permissions', 'users'])->orderByDesc('level')->get()
                ->map(fn ($r) => [
                    'name' => $r->name,
                    'level' => (int) $r->level,
                    'system' => (bool) $r->is_system,
                    'permissions' => (int) $r->permissions_count,
                    'users' => (int) $r->users_count,
                ])->all(),
            [],
            false,
        );
    }

    /** @return array{scopes: list<array<string, mixed>>, endpoints: list<array<string, mixed>>} */
    private static function api(): array
    {
        return [
            'scopes' => collect(ApiScope::cases())->map(fn (ApiScope $s) => [
                'name' => $s->value,
                'label' => $s->label(),
                'requires' => $s->requires()->value,
                'writes' => $s->writes(),
            ])->all(),
            'endpoints' => collect(self::routes())
                ->filter(fn (array $r) => str_starts_with($r['uri'], '/api/'))->values()->all(),
        ];
    }

    /** @return list<array{class: string, label: string, attributes: list<string>, limit: int, sort: int}> */
    private static function search(): array
    {
        return rescue(
            fn () => collect(config('admin.search', []))->map(function (string $class) {
                $source = app($class);

                return [
                    'class' => class_basename($class),
                    'label' => $source->label(),
                    'attributes' => $source->attributes(),
                    'limit' => $source->limit(),
                    'sort' => $source->sort(),
                ];
            })->all(),
            [],
            false,
        );
    }

    /**
     * Komponen Blade anonim beserta props-nya. Props dibaca dari deklarasi props di tiap berkas
     * dengan regex: terbaik-upaya, jadi periksa berkasnya bila ragu.
     *
     * @return list<array{tag: string, props: list<string>}>
     */
    private static function components(): array
    {
        $root = resource_path('views/components');

        if (! is_dir($root)) {
            return [];
        }

        return collect(File::allFiles($root))
            ->filter(fn ($f) => str_ends_with($f->getFilename(), '.blade.php'))
            ->map(function ($file) use ($root) {
                $name = Str::of($file->getPathname())
                    ->after($root . DIRECTORY_SEPARATOR)
                    ->replace([DIRECTORY_SEPARATOR, '.blade.php'], ['.', ''])
                    ->toString();

                $props = [];

                if (preg_match('/@props\(\s*\[(.*?)\]\s*\)/s', $file->getContents(), $m)) {
                    $body = preg_replace('~//[^\n]*~', '', $m[1]);
                    // Buang nilai bawaan agar yang tersisa hanya nama props.
                    $body = preg_replace('/=>\s*(?:\'[^\']*\'|"[^"]*"|\[[^\]]*\]|[^,\n\]]+)/', '', $body);
                    preg_match_all('/\'([A-Za-z0-9_]+)\'/', $body, $keys);
                    $props = $keys[1];
                }

                return ['tag' => 'x-' . $name, 'props' => $props];
            })
            ->sortBy('tag')->values()->all();
    }

    /** Hanya nilai yang tidak rahasia. @return array<string, mixed> */
    private static function config(): array
    {
        return [
            'app.env' => config('app.env'),
            'app.timezone' => config('app.timezone'),
            'session.driver' => config('session.driver'),
            'queue.default' => config('queue.default'),
            'mail.default' => config('mail.default'),
            'fortify.username' => config('fortify.username'),
            'fortify.home' => config('fortify.home'),
            'sanctum.expiration' => config('sanctum.expiration'),
            'admin.showcase' => (bool) config('admin.showcase'),
            'admin.api.writes' => (bool) config('admin.api.writes'),
            'admin.search' => array_map('class_basename', (array) config('admin.search', [])),
            'admin.account.deletable' => (bool) config('admin.account.deletable'),
        ];
    }
}
